<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\BomController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\CustomsCodeController;
use App\Http\Controllers\Master\DepartmentController;
use App\Http\Controllers\Master\FinishedGoodController;
use App\Http\Controllers\Master\KaryawanController;
use App\Http\Controllers\Master\NonProductionItemController;
use App\Http\Controllers\Master\ProductionLineController;
use App\Http\Controllers\Master\RawMaterialController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\SemiFinishedGoodController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitCurrencyController;
use App\Http\Controllers\Master\WarehouseController;
use App\Http\Controllers\Transaction\ApprovalCenterController;
use App\Http\Controllers\Transaction\PurchaseRequisitionController;
use App\Http\Controllers\Transaction\SalesOrderController;
use App\Http\Controllers\Transaction\WorkOrderController;
use App\Models\ApprovalNotification;
use App\Models\PurchaseRequisition;
use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Rute Autentikasi (Guest)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

/*
|--------------------------------------------------------------------------
| Rute Terproteksi (Auth)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    /*
    |----------------------------------------------------------------------
    | Master Data
    |----------------------------------------------------------------------
    */
    Route::prefix('master')->name('master.')->group(function () {
        // Master Pelanggan (CRUD + Export PDF & Excel)
        Route::prefix('pelanggan')->name('customers.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::post('/', [CustomerController::class, 'store'])->name('store');
            Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [CustomerController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [CustomerController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Karyawan (CRUD + Reset Password Tanggal Lahir + Export PDF & Excel)
        Route::prefix('karyawan')->name('employees.')->group(function () {
            Route::get('/', [KaryawanController::class, 'index'])->name('index');
            Route::post('/', [KaryawanController::class, 'store'])->name('store');
            Route::put('/{karyawan}', [KaryawanController::class, 'update'])->name('update');
            Route::post('/{karyawan}/reset-password', [KaryawanController::class, 'resetPassword'])->name('reset-password');
            Route::delete('/{karyawan}', [KaryawanController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [KaryawanController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [KaryawanController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Supplier
        Route::prefix('supplier')->name('suppliers.')->group(function () {
            Route::get('/', [SupplierController::class, 'index'])->name('index');
            Route::post('/', [SupplierController::class, 'store'])->name('store');
            Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
            Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [SupplierController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [SupplierController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Bahan Baku
        Route::prefix('bahan-baku')->name('raw-materials.')->group(function () {
            Route::get('/', [RawMaterialController::class, 'index'])->name('index');
            Route::post('/', [RawMaterialController::class, 'store'])->name('store');
            Route::put('/{rawMaterial}', [RawMaterialController::class, 'update'])->name('update');
            Route::delete('/{rawMaterial}', [RawMaterialController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [RawMaterialController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [RawMaterialController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Barang Setengah Jadi
        Route::prefix('barang-setengah-jadi')->name('semi-finished.')->group(function () {
            Route::get('/', [SemiFinishedGoodController::class, 'index'])->name('index');
            Route::post('/', [SemiFinishedGoodController::class, 'store'])->name('store');
            Route::put('/{semiFinished}', [SemiFinishedGoodController::class, 'update'])->name('update');
            Route::delete('/{semiFinished}', [SemiFinishedGoodController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [SemiFinishedGoodController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [SemiFinishedGoodController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Barang Jadi
        Route::prefix('barang-jadi')->name('finished-goods.')->group(function () {
            Route::get('/', [FinishedGoodController::class, 'index'])->name('index');
            Route::post('/', [FinishedGoodController::class, 'store'])->name('store');
            Route::put('/{finishedGood}', [FinishedGoodController::class, 'update'])->name('update');
            Route::delete('/{finishedGood}', [FinishedGoodController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [FinishedGoodController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [FinishedGoodController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Gudang & Zona
        Route::prefix('gudang-zona')->name('warehouses.')->group(function () {
            Route::get('/', [WarehouseController::class, 'index'])->name('index');
            Route::post('/', [WarehouseController::class, 'store'])->name('store');
            Route::put('/{warehouse}', [WarehouseController::class, 'update'])->name('update');
            Route::delete('/{warehouse}', [WarehouseController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [WarehouseController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [WarehouseController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Satuan & Mata Uang
        Route::prefix('satuan-mata-uang')->name('units-currencies.')->group(function () {
            Route::get('/', [UnitCurrencyController::class, 'index'])->name('index');

            Route::post('/satuan', [UnitCurrencyController::class, 'storeUnit'])->name('units.store');
            Route::put('/satuan/{unit}', [UnitCurrencyController::class, 'updateUnit'])->name('units.update');
            Route::delete('/satuan/{unit}', [UnitCurrencyController::class, 'destroyUnit'])->name('units.destroy');
            Route::get('/satuan/export/excel', [UnitCurrencyController::class, 'exportUnitsExcel'])->name('units.export.excel');
            Route::get('/satuan/export/pdf', [UnitCurrencyController::class, 'exportUnitsPdf'])->name('units.export.pdf');

            Route::post('/mata-uang', [UnitCurrencyController::class, 'storeCurrency'])->name('currencies.store');
            Route::put('/mata-uang/{currency}', [UnitCurrencyController::class, 'updateCurrency'])->name('currencies.update');
            Route::delete('/mata-uang/{currency}', [UnitCurrencyController::class, 'destroyCurrency'])->name('currencies.destroy');
            Route::get('/mata-uang/export/excel', [UnitCurrencyController::class, 'exportCurrenciesExcel'])->name('currencies.export.excel');
            Route::get('/mata-uang/export/pdf', [UnitCurrencyController::class, 'exportCurrenciesPdf'])->name('currencies.export.pdf');
        });

        // Master HS Code & Jenis BC
        Route::prefix('hs-code-bc')->name('customs-codes.')->group(function () {
            Route::get('/', [CustomsCodeController::class, 'index'])->name('index');
            Route::post('/', [CustomsCodeController::class, 'store'])->name('store');
            Route::put('/{customsCode}', [CustomsCodeController::class, 'update'])->name('update');
            Route::delete('/{customsCode}', [CustomsCodeController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [CustomsCodeController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [CustomsCodeController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Lini Produksi
        Route::prefix('production-lines')->name('production-lines.')->group(function () {
            Route::get('/', [ProductionLineController::class, 'index'])->name('index');
            Route::post('/', [ProductionLineController::class, 'store'])->name('store');
            Route::put('/{productionLine}', [ProductionLineController::class, 'update'])->name('update');
            Route::delete('/{productionLine}', [ProductionLineController::class, 'destroy'])->name('destroy');
        });

        // Master BOM
        Route::prefix('bom')->name('bom.')->group(function () {
            Route::get('/', [BomController::class, 'index'])->name('index');
            Route::post('/', [BomController::class, 'store'])->name('store');
            Route::put('/{bom}', [BomController::class, 'update'])->name('update');
            Route::delete('/{bom}', [BomController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [BomController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [BomController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Departemen & Jabatan
        Route::prefix('departemen')->name('departments.')->group(function () {
            Route::get('/', [DepartmentController::class, 'index'])->name('index');
            Route::post('/', [DepartmentController::class, 'store'])->name('store');
            Route::put('/{department}', [DepartmentController::class, 'update'])->name('update');
            Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy');

            Route::post('/{department}/jabatan', [DepartmentController::class, 'storePosition'])->name('positions.store');
            Route::put('/{department}/jabatan/{position}', [DepartmentController::class, 'updatePosition'])->name('positions.update');
            Route::delete('/{department}/jabatan/{position}', [DepartmentController::class, 'destroyPosition'])->name('positions.destroy');

            Route::get('/export/excel', [DepartmentController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [DepartmentController::class, 'exportPdf'])->name('export.pdf');
        });

        // Master Role & Akses
        Route::prefix('role-akses')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::post('/{role}/sync-mappings', [RoleController::class, 'syncMappings'])->name('sync-mappings');
            Route::delete('/{role}/detach-employee/{karyawan}', [RoleController::class, 'detachEmployee'])->name('detach-employee');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        });

        // Master Barang Non-Produksi
        Route::prefix('non-production-items')->name('non-production-items.')->group(function () {
            Route::get('/', [NonProductionItemController::class, 'index'])->name('index');
            Route::post('/', [NonProductionItemController::class, 'store'])->name('store');
            Route::put('/{nonProductionItem}', [NonProductionItemController::class, 'update'])->name('update');
            Route::delete('/{nonProductionItem}', [NonProductionItemController::class, 'destroy'])->name('destroy');
        });
    });

    /*
    |----------------------------------------------------------------------
    | SO, PO & Dokumen BC
    |----------------------------------------------------------------------
    */
    Route::prefix('transaksi')->name('transaksi.')->group(function () {
        Route::prefix('sales-order')->name('sales-orders.')->group(function () {
            Route::get('/', [SalesOrderController::class, 'index'])->name('index');
            Route::get('/next-number', [SalesOrderController::class, 'nextNumber'])->name('next-number');
            Route::post('/', [SalesOrderController::class, 'store'])->name('store');
            Route::put('/{salesOrder}', [SalesOrderController::class, 'update'])->name('update');
            Route::post('/{salesOrder}/submit-approval', [SalesOrderController::class, 'submitApproval'])->name('submit-approval');
            Route::post('/{salesOrder}/approve-l1', [SalesOrderController::class, 'approveLevel1'])->name('approve-l1');
            Route::post('/{salesOrder}/approve-l2', [SalesOrderController::class, 'approveLevel2'])->name('approve-l2');
            Route::post('/{salesOrder}/reject-to-draft', [SalesOrderController::class, 'rejectToDraft'])->name('reject-to-draft');
            Route::post('/{salesOrder}/lock', [SalesOrderController::class, 'lock'])->name('lock');
            Route::post('/{salesOrder}/unlock', [SalesOrderController::class, 'unlock'])->name('unlock');
            Route::delete('/{salesOrder}', [SalesOrderController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [SalesOrderController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [SalesOrderController::class, 'exportPdf'])->name('export.pdf');
            Route::get('/{salesOrder}/po-attachment', [SalesOrderController::class, 'viewPoAttachment'])->name('po-attachment');
            Route::get('/{salesOrder}/cetak-pdf', [SalesOrderController::class, 'cetakPdf'])->name('cetak.pdf');

            // Feed & Read Notifikasi Lonceng Pojok Kanan Atas & Sidebar (SO + PR Produksi & Non-Produksi)
            Route::get('/notifications/feed', function (Request $request) {$afterId = max(0, (int) $request->input('after_id', 0));$pendingSoCount = Schema::hasTable('sales_orders')
                    ? SalesOrder::where('status', 'pending_approval')->count()
                    : 0;

                $pendingProdPrCount = 0;
                $pendingNonProdPrCount = 0;

                if (Schema::hasTable('purchase_requisitions')) {
                    $pendingProdPrCount = PurchaseRequisition::where('status', 'pending_approval')
                        ->where('pr_type', 'production')
                        ->count();

                    $pendingNonProdPrCount = PurchaseRequisition::where('status', 'pending_approval')
                        ->where('pr_type', 'non_production')
                        ->count();
                }

                $pendingPrCount = $pendingProdPrCount +$pendingNonProdPrCount;

                if (! Schema::hasTable('approval_notifications')) {
                    return response()->json([
                        'unread_count' => 0,
                        'pending_so_count' => $pendingSoCount,
                        'pending_pr_count' => $pendingPrCount,
                        'pending_prod_pr_count' => $pendingProdPrCount,
                        'pending_non_prod_pr_count' => $pendingNonProdPrCount,
                        'last_id' => $afterId,
                        'notifications' => [],
                        'new_notifications' => [],
                    ]);
                }

                $prTypeMap = Schema::hasTable('purchase_requisitions')
                    ? PurchaseRequisition::query()->pluck('pr_type', 'pr_number')
                    : collect();

                $mapRow = static function (ApprovalNotification $n) use ($prTypeMap): array {
                    $moduleKey = (string) ($n->module_key ?? 'sales_orders');
                    $refCode = (string) ($n->reference_code ?? '');
                    $prType =$moduleKey === 'purchase_requisitions'
                        ? (string) ($prTypeMap[$refCode] ?? 'non_production')
                        : null;

                    $isNonProdPr = $moduleKey === 'purchase_requisitions' &&$prType === 'non_production';
                    $prTypeLabel =$moduleKey === 'purchase_requisitions'
                        ? ($isNonProdPr ? 'Non-Produksi' : 'Produksi')
                        : null;

                    $url =$moduleKey === 'purchase_requisitions'
                        ? route('transaksi.approval.index', ['doc' => 'pr'])
                        : route('transaksi.approval.index', ['doc' => 'so']);

                    return [
                        'id' => (int) $n->id,
                        'module_key' => $moduleKey,
                        'pr_type' => $prType,
                        'pr_type_label' => $prTypeLabel,
                        'is_non_production_pr' => $isNonProdPr,
                        'reference_code' => $refCode,
                        'event_type' => (string) ($n->event_type ?? ''),
                        'title' => (string) ($n->title ?? ''),
                        'message' => (string) ($n->message ?? ''),
                        'actor_name' => (string) ($n->actor_name ?? 'Sistem'),
                        'is_read' => (bool) $n->is_read,
                        'url' => $url,
                        'time_label' => $n->created_at ? Carbon::parse($n->created_at)->format('d/m H:i') : '',
                    ];
                };

                $unreadCount = ApprovalNotification::where('is_read', false)->count();
                $latestRows = ApprovalNotification::orderByDesc('id')->limit(12)->get();$lastId = (int) ($latestRows->first()?->id ?? $afterId);

                $newRows =$afterId > 0
                    ? ApprovalNotification::where('id', '>', $afterId)->orderBy('id')->get()
                    : collect();

                return response()->json([
                    'unread_count' => $unreadCount,
                    'pending_so_count' => $pendingSoCount,
                    'pending_pr_count' => $pendingPrCount,
                    'pending_prod_pr_count' => $pendingProdPrCount,
                    'pending_non_prod_pr_count' => $pendingNonProdPrCount,
                    'last_id' => max($afterId,$lastId),
                    'notifications' => $latestRows->map($mapRow)->values(),
                    'new_notifications' => $newRows->map($mapRow)->values(),
                ]);
            })->name('notifications.feed');

            Route::post('/notifications/read', function (Request $request) {
                if (! Schema::hasTable('approval_notifications')) {
                    return response()->json(['unread_count' => 0]);
                }

                $ids = collect($request->input('ids', []))
                    ->filter(fn ($v) => is_numeric($v))
                    ->map(fn ($v) => (int)$v)
                    ->values();

                $update = ['is_read' => true];
                if (Schema::hasColumn('approval_notifications', 'read_at')) {
                    $update['read_at'] = now();
                }

                if ($ids->isNotEmpty()) {
                    ApprovalNotification::whereIn('id', $ids->all())->update($update);
                } else {
                    ApprovalNotification::where('is_read', false)->update($update);
                }

                return response()->json([
                    'unread_count' => ApprovalNotification::where('is_read', false)->count(),
                ]);
            })->name('notifications.read');
        });

        Route::prefix('approval')->name('approval.')->group(function () {
            Route::get('/', [ApprovalCenterController::class, 'index'])->name('index');
            Route::post('/{salesOrder}/approve-l1', [ApprovalCenterController::class, 'approveLevel1'])->name('approve-l1');
            Route::post('/{salesOrder}/approve-l2', [ApprovalCenterController::class, 'approveLevel2'])->name('approve-l2');
            Route::post('/{salesOrder}/reject', [ApprovalCenterController::class, 'reject'])->name('reject');
            Route::post('/{salesOrder}/lock', [ApprovalCenterController::class, 'lock'])->name('lock');
            Route::post('/{salesOrder}/unlock', [ApprovalCenterController::class, 'unlock'])->name('unlock');
            Route::post('/bulk-action', [ApprovalCenterController::class, 'bulkAction'])->name('bulk-action');
            Route::post('/purchase-requisitions/{purchaseRequisition}/approve', [ApprovalCenterController::class, 'approvePr'])->name('pr.approve');
            Route::post('/purchase-requisitions/{purchaseRequisition}/reject', [ApprovalCenterController::class, 'rejectPr'])->name('pr.reject');
        });

        Route::prefix('work-orders')->name('work-orders.')->group(function () {
            Route::get('/', [WorkOrderController::class, 'index'])->name('index');
            Route::get('/next-number', [WorkOrderController::class, 'nextNumber'])->name('next-number');
            Route::post('/', [WorkOrderController::class, 'store'])->name('store');
            Route::put('/{workOrder}', [WorkOrderController::class, 'update'])->name('update');
            Route::post('/{workOrder}/release', [WorkOrderController::class, 'release'])->name('release');
            Route::post('/{workOrder}/progress', [WorkOrderController::class, 'updateProgress'])->name('progress');
            Route::post('/{workOrder}/cancel', [WorkOrderController::class, 'cancel'])->name('cancel');
            Route::get('/{workOrder}/cetak-pdf', [WorkOrderController::class, 'cetakPdf'])->name('cetak.pdf');
            Route::post('/bom', [WorkOrderController::class, 'storeBom'])->name('bom.store');
        });

        Route::prefix('purchase-requisitions')->name('purchase-requisitions.')->group(function () {
            Route::get('/', [PurchaseRequisitionController::class, 'index'])->name('index');
            Route::get('/explode-so/{salesOrder}', [PurchaseRequisitionController::class, 'explodeLockedSo'])->name('explode-so');
            Route::post('/', [PurchaseRequisitionController::class, 'store'])->name('store');
            Route::post('/{purchaseRequisition}/submit', [PurchaseRequisitionController::class, 'submit'])->name('submit');
            Route::post('/{purchaseRequisition}/approve', [ApprovalCenterController::class, 'approvePr'])->name('approve');
            Route::post('/{purchaseRequisition}/reject', [ApprovalCenterController::class, 'rejectPr'])->name('reject');
            Route::post('/notifications/{notificationId}/read', [PurchaseRequisitionController::class, 'markNotificationRead'])->name('notifications.read');
            Route::post('/notifications/read-all', [PurchaseRequisitionController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
        });

        Route::view('/penerimaan', 'master.placeholder', ['title' => 'Penerimaan (GRN)'])->name('grn.index');
        Route::view('/pengeluaran', 'master.placeholder', ['title' => 'Pengeluaran (DO)'])->name('do.index');
    });

    /*
    |----------------------------------------------------------------------
    | Produksi & Gudang
    |----------------------------------------------------------------------
    */
    Route::prefix('produksi')->name('produksi.')->group(function () {
        Route::view('/produksi-sfg', 'master.placeholder', ['title' => 'Produksi Setengah Jadi'])->name('sfg.index');
        Route::view('/produksi-fg', 'master.placeholder', ['title' => 'Produksi Barang Jadi'])->name('fg.index');
        Route::view('/stock-opname', 'master.placeholder', ['title' => 'Stock Opname & Scrap'])->name('opname.index');
    });

    /*
    |----------------------------------------------------------------------
    | Laporan & Audit
    |----------------------------------------------------------------------
    */
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::view('/stock-ledger', 'master.placeholder', ['title' => 'Stock Ledger'])->name('ledger.index');
        Route::view('/laporan-tpb', 'master.placeholder', ['title' => 'Laporan Kawasan Berikat'])->name('tpb.index');
    });
});