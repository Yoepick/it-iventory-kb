<?php

namespace App\Http\Controllers\Master;

use App\Exports\KaryawanExport;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Karyawan;
use App\Models\Position;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $filters = array_merge(
            $request->only(['search', 'department_id', 'status']),
            ['per_page' => $perPage]
        );

        $employees = Karyawan::query()
            ->with(['department', 'position'])
            ->filter($filters)
            ->orderBy('nik')
            ->paginate($perPage)
            ->withQueryString();

        $departments = Department::query()
            ->with(['positions' => fn ($q) => $q->where('is_active', true)->orderBy('level_order')->orderBy('name')])
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $summary = [
            'total' => Karyawan::count(),
            'aktif' => Karyawan::where('status', 'aktif')->count(),
            'nonaktif' => Karyawan::where('status', 'nonaktif')->count(),
            'login_aktif' => Karyawan::where('is_login_enabled', true)->where('status', 'aktif')->count(),
        ];

        return view('master.employees.index', compact(
            'employees',
            'departments',
            'filters',
            'summary',
            'allowedPerPage'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', 'unique:karyawan,nik'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'position_id' => [
                'nullable',
                'integer',
                Rule::exists('positions', 'id')->where(
                    fn ($query) => $query->when(
                        $request->filled('department_id'),
                        fn ($q) => $q->where('department_id', (int) $request->input('department_id'))
                    )
                ),
            ],
            'no_hp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'unique:karyawan,username'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'is_login_enabled' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $org = $this->resolveOrgAssignment(
            isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            isset($validated['position_id']) ? (int) $validated['position_id'] : null
        );

        $validated['nik'] = strtoupper(trim($validated['nik']));
        $validated['username'] = strtolower(trim($validated['username']));
        $validated['is_login_enabled'] = $request->boolean('is_login_enabled', true);
        $validated['password'] = Carbon::parse($validated['tanggal_lahir'])->format('dmY');
        $validated = array_merge($validated, $org);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $this->uploadPhotoToPublic($request->file('foto'), $validated['nik']);
        }
        $roleId = $request->input('role_id');
        if (empty($roleId)) {
            $positionLevel = ! empty($validated['position_id'])
                ? \App\Models\Position::where('id', $validated['position_id'])->value('level')
                : null;

            $resolvedRole = \App\Models\Role::resolveForAssignment(
                $validated['department_id'] ?? null,
                $validated['position_id'] ?? null,
                $positionLevel
            );

            $roleId = $resolvedRole?->id;
        }
        Karyawan::create($validated);

        return redirect()
            ->route('master.employees.index')
            ->with('success', 'Data karyawan ditambahkan. Password default login: format DDMMYYYY tanggal lahir.');
    }

    public function update(Request $request, Karyawan $karyawan): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('karyawan', 'nik')->ignore($karyawan->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'position_id' => [
                'nullable',
                'integer',
                Rule::exists('positions', 'id')->where(
                    fn ($query) => $query->when(
                        $request->filled('department_id'),
                        fn ($q) => $q->where('department_id', (int) $request->input('department_id'))
                    )
                ),
            ],
            'no_hp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'username' => ['required', 'string', 'max:60', Rule::unique('karyawan', 'username')->ignore($karyawan->id)],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'is_login_enabled' => ['nullable', 'boolean'],
            'reset_password' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $org = $this->resolveOrgAssignment(
            isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            isset($validated['position_id']) ? (int) $validated['position_id'] : null
        );

        $validated['nik'] = strtoupper(trim($validated['nik']));
        $validated['username'] = strtolower(trim($validated['username']));
        $validated['is_login_enabled'] = $request->boolean('is_login_enabled');
        $validated = array_merge($validated, $org);
        $roleId = $request->input('role_id');
        if (empty($roleId)) {
            $positionLevel = ! empty($validated['position_id'])
                ? \App\Models\Position::where('id', $validated['position_id'])->value('level')
                : null;

            $resolvedRole = \App\Models\Role::resolveForAssignment(
                $validated['department_id'] ?? null,
                $validated['position_id'] ?? null,
                $positionLevel
            );

            $roleId = $resolvedRole?->id;
        }
        $passwordWasReset = false;
        if ($request->boolean('reset_password')) {
            $validated['password'] = Carbon::parse($validated['tanggal_lahir'])->format('dmY');
            $passwordWasReset = true;
        }

        if ($request->hasFile('foto')) {
            $this->deletePhotoFromPublic($karyawan->foto);
            $validated['foto'] = $this->uploadPhotoToPublic($request->file('foto'), $validated['nik']);
        }

        unset($validated['reset_password']);
        $karyawan->update($validated);

        $message = $passwordWasReset
            ? 'Data karyawan diperbarui dan password direset ke tanggal lahir (DDMMYYYY).'
            : 'Data karyawan berhasil diperbarui.';

        return redirect()
            ->route('master.employees.index')
            ->with('success', $message);
    }

    public function resetPassword(Karyawan $karyawan): RedirectResponse
    {
        if (! $karyawan->tanggal_lahir) {
            return redirect()
                ->route('master.employees.index')
                ->with('error', "Tanggal lahir {$karyawan->nama} belum diisi sehingga password default tidak dapat dibuat.");
        }

        $defaultPassword = Carbon::parse($karyawan->tanggal_lahir)->format('dmY');

        $karyawan->update([
            'password' => $defaultPassword,
        ]);

        return redirect()
            ->route('master.employees.index')
            ->with('success', "Password {$karyawan->nama} berhasil direset kembali menjadi tanggal lahir ({$defaultPassword}).");
    }

    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $this->deletePhotoFromPublic($karyawan->foto);
        $karyawan->delete();

        return redirect()
            ->route('master.employees.index')
            ->with('success', 'Data karyawan berhasil dihapus.');
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'department_id', 'status']);
        $filename = 'master-karyawan-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new KaryawanExport($filters), $filename);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $request->only(['search', 'department_id', 'status']);

        $employees = Karyawan::query()
            ->with(['department', 'position'])
            ->filter($filters)
            ->orderBy('nik')
            ->get();

        $filename = 'master-karyawan-' . now()->format('Ymd-His') . '.pdf';

        $pdf = Pdf::loadView('master.employees.pdf', [
            'employees' => $employees,
            'filters' => $filters,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream($filename);
    }

    /** @return array{department_id: ?int, position_id: ?int, departemen: ?string, jabatan: ?string} */
    private function resolveOrgAssignment(?int $departmentId, ?int $positionId): array
    {
        $dept = $departmentId ? Department::find($departmentId) : null;
        $pos = null;

        if ($positionId) {
            $pos = Position::where('id', $positionId)
                ->when($dept, fn ($q) => $q->where('department_id', $dept->id))
                ->first();
        }

        return [
            'department_id' => $dept?->id,
            'position_id' => $pos?->id,
            'departemen' => $dept?->name,
            'jabatan' => $pos?->name,
        ];
    }

    private function uploadPhotoToPublic(UploadedFile $file, string $nik): string
    {
        $targetDir = public_path('uploads/karyawan');
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $safeNik = Str::slug($nik, '-');
        $filename = $safeNik . '-' . time() . '-' . Str::random(5) . '.' . $extension;

        $file->move($targetDir, $filename);

        return 'uploads/karyawan/' . $filename;
    }

    private function deletePhotoFromPublic(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $cleanPath = ltrim($relativePath, '/');
        if (! str_starts_with($cleanPath, 'uploads/karyawan/')) {
            return;
        }

        $fullPath = public_path($cleanPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}