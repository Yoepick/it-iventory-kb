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
use App\Http\Controllers\Master\RawMaterialController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\SemiFinishedGoodController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Master\UnitCurrencyController;
use App\Http\Controllers\Master\WarehouseController;
use App\Http\Controllers\Transaction\ApprovalCenterController;
use App\Http\Controllers\Transaction\SalesOrderController;
use Illuminate\Support\Facades\Route;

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

        // Master Data Lainnya (Placeholder siap dikembangkan)
        Route::prefix('supplier')->name('suppliers.')->group(function () {
            Route::get('/', [SupplierController::class, 'index'])->name('index');
            Route::post('/', [SupplierController::class, 'store'])->name('store');
            Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
            Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [SupplierController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [SupplierController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('bahan-baku')->name('raw-materials.')->group(function () {
            Route::get('/', [RawMaterialController::class, 'index'])->name('index');
            Route::post('/', [RawMaterialController::class, 'store'])->name('store');
            Route::put('/{rawMaterial}', [RawMaterialController::class, 'update'])->name('update');
            Route::delete('/{rawMaterial}', [RawMaterialController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [RawMaterialController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [RawMaterialController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('barang-setengah-jadi')->name('semi-finished.')->group(function () {
            Route::get('/', [SemiFinishedGoodController::class, 'index'])->name('index');
            Route::post('/', [SemiFinishedGoodController::class, 'store'])->name('store');
            Route::put('/{semiFinished}', [SemiFinishedGoodController::class, 'update'])->name('update');
            Route::delete('/{semiFinished}', [SemiFinishedGoodController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [SemiFinishedGoodController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [SemiFinishedGoodController::class, 'exportPdf'])->name('export.pdf');
        });
       Route::prefix('barang-jadi')->name('finished-goods.')->group(function () {
            Route::get('/', [FinishedGoodController::class, 'index'])->name('index');
            Route::post('/', [FinishedGoodController::class, 'store'])->name('store');
            Route::put('/{finishedGood}', [FinishedGoodController::class, 'update'])->name('update');
            Route::delete('/{finishedGood}', [FinishedGoodController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [FinishedGoodController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [FinishedGoodController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('gudang-zona')->name('warehouses.')->group(function () {
            Route::get('/', [WarehouseController::class, 'index'])->name('index');
            Route::post('/', [WarehouseController::class, 'store'])->name('store');
            Route::put('/{warehouse}', [WarehouseController::class, 'update'])->name('update');
            Route::delete('/{warehouse}', [WarehouseController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [WarehouseController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [WarehouseController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('satuan-mata-uang')->name('units-currencies.')->group(function () {
            Route::get('/', [UnitCurrencyController::class, 'index'])->name('index');

            // CRUD & Ekspor Satuan (Units)
            Route::post('/satuan', [UnitCurrencyController::class, 'storeUnit'])->name('units.store');
            Route::put('/satuan/{unit}', [UnitCurrencyController::class, 'updateUnit'])->name('units.update');
            Route::delete('/satuan/{unit}', [UnitCurrencyController::class, 'destroyUnit'])->name('units.destroy');
            Route::get('/satuan/export/excel', [UnitCurrencyController::class, 'exportUnitsExcel'])->name('units.export.excel');
            Route::get('/satuan/export/pdf', [UnitCurrencyController::class, 'exportUnitsPdf'])->name('units.export.pdf');

            // CRUD & Ekspor Mata Uang (Currencies)
            Route::post('/mata-uang', [UnitCurrencyController::class, 'storeCurrency'])->name('currencies.store');
            Route::put('/mata-uang/{currency}', [UnitCurrencyController::class, 'updateCurrency'])->name('currencies.update');
            Route::delete('/mata-uang/{currency}', [UnitCurrencyController::class, 'destroyCurrency'])->name('currencies.destroy');
            Route::get('/mata-uang/export/excel', [UnitCurrencyController::class, 'exportCurrenciesExcel'])->name('currencies.export.excel');
            Route::get('/mata-uang/export/pdf', [UnitCurrencyController::class, 'exportCurrenciesPdf'])->name('currencies.export.pdf');
        });
        Route::prefix('hs-code-bc')->name('customs-codes.')->group(function () {
            Route::get('/', [CustomsCodeController::class, 'index'])->name('index');
            Route::post('/', [CustomsCodeController::class, 'store'])->name('store');
            Route::put('/{customsCode}', [CustomsCodeController::class, 'update'])->name('update');
            Route::delete('/{customsCode}', [CustomsCodeController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [CustomsCodeController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [CustomsCodeController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('bom')->name('bom.')->group(function () {
            Route::get('/', [BomController::class, 'index'])->name('index');
            Route::post('/', [BomController::class, 'store'])->name('store');
            Route::put('/{bom}', [BomController::class, 'update'])->name('update');
            Route::delete('/{bom}', [BomController::class, 'destroy'])->name('destroy');
            Route::get('/export/excel', [BomController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [BomController::class, 'exportPdf'])->name('export.pdf');
        });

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
        Route::prefix('role-akses')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::post('/', [RoleController::class, 'store'])->name('store');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
            Route::post('/{role}/sync-mappings', [RoleController::class, 'syncMappings'])->name('sync-mappings');
            Route::delete('/{role}/detach-employee/{karyawan}', [RoleController::class, 'detachEmployee'])->name('detach-employee');
            Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
        });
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
            Route::get('/notifications/feed', [SalesOrderController::class, 'notificationsFeed'])->name('notifications.feed');
            Route::post('/notifications/read', [SalesOrderController::class, 'markNotificationsRead'])->name('notifications.read');
            Route::get('/{salesOrder}/po-attachment', [SalesOrderController::class, 'viewPoAttachment'])->name('po-attachment');
            Route::get('/{salesOrder}/cetak-pdf', [SalesOrderController::class, 'cetakPdf'])->name('cetak.pdf');
            Route::get('/export/pdf', [SalesOrderController::class, 'exportPdf'])->name('export.pdf');
        });

        Route::prefix('approval')->name('approval.')->group(function () {
            Route::get('/', [ApprovalCenterController::class, 'index'])->name('index');
            Route::post('/bulk', [ApprovalCenterController::class, 'bulkAction'])->name('bulk');
            Route::post('/bulk-action', [ApprovalCenterController::class, 'bulkAction'])->name('bulk-action');
            Route::post('/{salesOrder}/approve-l1', [ApprovalCenterController::class, 'approveLevel1'])->name('approve-l1');
            Route::post('/{salesOrder}/approve-l2', [ApprovalCenterController::class, 'approveLevel2'])->name('approve-l2');
            Route::post('/{salesOrder}/reject', [ApprovalCenterController::class, 'reject'])->name('reject');
            Route::post('/{salesOrder}/lock', [ApprovalCenterController::class, 'lock'])->name('lock');
            Route::get('/notifications/feed', [SalesOrderController::class, 'notificationsFeed'])->name('notifications.feed');
            Route::post('/notifications/read', [SalesOrderController::class, 'markNotificationsRead'])->name('notifications.read');
        });
        Route::view('/purchase-order', 'master.placeholder', ['title' => 'Purchase Order (PO)'])->name('po.index');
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