@extends('layouts.app')

@section('title', $title ?? 'Master Data')
@section('page_title', $title ?? 'Master Data')
@section('page_subtitle', 'Siap untuk migrasi tabel, form CRUD, serta ekspor PDF & Excel')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-6">
    <h2 class="text-base font-semibold text-slate-900">{{ $title ?? 'Master Data' }}</h2>
    <p class="mt-1 text-sm text-slate-600">
        Halaman ini sudah terhubung dengan layout utama dan sidebar dinamis. Langkah berikutnya kita buat migrasi database, model, controller CRUD, serta tombol ekspor PDF & Excel untuk modul ini.
    </p>
</div>
@endsection