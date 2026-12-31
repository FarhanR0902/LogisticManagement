<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\CocoklogiController;

/*
|--------------------------------------------------------------------------
| CONTROLLER
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\Sales\SalesGabunganController;
use App\Http\Controllers\Sales\BookingContainerController;
use App\Http\Controllers\Spv\SpvPlannerGabunganController;
use App\Http\Controllers\Spv\SpvMonitoringGabunganController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\Spv\TarifPengirimanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\LogistikController;
use App\Http\Controllers\Planner\PlannerController;
// use App\Http\Controllers\Kota\KotaController;
use App\Http\Controllers\Monitoring\MonitoringController;
use App\Http\Controllers\Manager\ManagerController;
use App\Http\Controllers\Manager\GabunganController;
use App\Http\Controllers\KotaController;
use App\Http\Controllers\PasuruanController;
use App\Http\Controllers\Kota\KotaImportController;
use App\Http\Controllers\Spv\SpvPlannerController;
use App\Http\Controllers\Spv\SpvMonitoringController;
use App\Http\Controllers\Developer\DeveloperController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\Cmd\CmdController;
use App\Http\Controllers\Spv\TujuanFilterController;
use App\Http\Controllers\Sales\SalesController;
use App\Http\Controllers\LogistikPrincipleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SummaryController;


/*
|--------------------------------------------------------------------------
| ROOT
|--------------------------------------------------------------------------
*/

Route::get('/', fn() => redirect('/login'));

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/login');
})->name('logout');
Route::get('/csrf-refresh', function () {
    return response()->json(['token' => csrf_token()]);
})->middleware('auth')->name('csrf.refresh');
/*
|--------------------------------------------------------------------------
| EMAIL VERIFICATION
|--------------------------------------------------------------------------
*/

// Halaman "cek email kamu"
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

// Link yang diklik dari email
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill(); // otomatis tandai email_verified_at
    return redirect('/login')->with('success', 'Email berhasil diverifikasi, silakan login.');
})->middleware(['auth', 'signed'])->name('verification.verify');

// Tombol "kirim ulang email verifikasi"
Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('message', 'Link verifikasi baru sudah dikirim!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

/*
|--------------------------------------------------------------------------
| LOGISTIK
|--------------------------------------------------------------------------
*/
Route::get('/logistik/export', [LogistikController::class, 'export'])
    ->name('logistik.export');
Route::get('/dashboard', [LogistikController::class, 'dashboard']);
Route::get('/logistik', [LogistikController::class, 'index']);
Route::get('/logistik/trend', [LogistikController::class, 'trendBulanan'])->name('logistik.trend');
Route::get('/logistik/kpi', [LogistikController::class, 'kpiCards'])->name('logistik.kpi');
Route::get('/datalogistik', [LogistikController::class, 'dataLogistik']);
Route::get('/datalogistik', [LogistikController::class, 'dataLogistik'])->name('logistik.page');

// SESUDAH — terima POST juga (GET tetap boleh dipertahankan buat kompatibilitas)
Route::match(['get', 'post'], '/datalogistik/ajax', [LogistikController::class, 'dataLogistikAjax'])
    ->name('logistik.ajax');

Route::post('/logistik/store', [LogistikController::class, 'store']);
Route::post('/logistik/update/{id}', [LogistikController::class, 'update']);
Route::get('/logistik/delete/{id}', [LogistikController::class, 'delete']);
Route::post('/logistik/import', [LogistikController::class, 'import']);

Route::get('/export', [LogistikController::class, 'export']);
Route::get('/chart/status', [LogistikController::class, 'chartStatus']);


Route::get('/storage',        [StorageController::class, 'index'])->name('storage.index');
Route::get('/storage/data',   [StorageController::class, 'data'])->name('storage.data');
Route::get('/storage/export', [StorageController::class, 'export']);

Route::delete('/storage/delete-all', [StorageController::class, 'deleteAll']);
Route::get('/storage/export-gabungan', [StorageController::class, 'exportGabungan'])->name('storage.export.gabungan');
Route::get('/storage/export-gabungan-cepat', [StorageController::class, 'exportGabunganCepat'])->name('storage.export.gabungan.cepat');

/*
|--------------------------------------------------------------------------
| PLANNER (FIXED + CLEAN PREFIX)
|--------------------------------------------------------------------------
*/
Route::get('/_s', fn() => config('session.lifetime') . ' / ' . config('session.driver') . ' / ' . var_export(config('session.secure'), true) . ' / ' . var_export(config('session.domain'), true));
Route::prefix('planner')->group(function () {

    Route::post('/planner/data-ajax', [App\Http\Controllers\Planner\PlannerController::class, 'dataAjax'])
        ->name('planner.data.ajax');
    Route::get('/import-dates', [PlannerController::class, 'importDates'])->name('planner.importDates');
    Route::get('/planner/alerts', [App\Http\Controllers\Planner\PlannerController::class, 'alerts'])
        ->name('planner.alerts');
Route::get('/planner/daily-alert', [PlannerController::class, 'dailyAlert'])->name('planner.dailyAlert');
Route::get('/planner/daily-alert/export', [PlannerController::class, 'exportDailyAlert'])->name('planner.dailyAlert.export');
// Route::post('/planner/daily-alert/import', [PlannerController::class, 'importDailyAlert'])->name('planner.dailyAlert.import');
// Route::get('/planner/input-awal', [PlannerController::class, 'inputAwal'])->name('planner.inputAwal');
// Route::get('/planner/input-awal/data', [PlannerController::class, 'inputAwalData'])->name('planner.inputAwal.data');
// Route::post('/planner/input-awal/{id}', [PlannerController::class, 'simpanInputAwal'])->name('planner.inputAwal.simpan');
    Route::post('/planner/delete-bulk', [PlannerController::class, 'deleteBulk'])->name('planner.delete.bulk');
    // taruh sebelum route planner lain
    Route::get('/planner/pilih-periode', [PlannerController::class, 'pilihPeriode'])->name('planner.periode');
    Route::get('/planner/export-report', [PlannerController::class, 'exportPlannerReport'])
        ->name('planner.export.report');
    Route::get('/planner/export-cepat', [PlannerController::class, 'exportCepat'])->name('planner.export.cepat');

    Route::get('/planner/in-transit', [PlannerController::class, 'inTransit'])
        ->name('planner.intransit');

    Route::get('/planner/in-gudang', [PlannerController::class, 'inGudang'])->name('planner.ingudang');

    Route::get('/dashboard', [PlannerController::class, 'dashboard'])
        ->name('planner.dashboard');
    Route::post('/planner/store', [PlannerController::class, 'store'])
        ->name('planner.store');

    Route::get('/sla-ontime', [PlannerController::class, 'slaOntime'])
        ->name('planner.sla.ontime');

    Route::get('/sla-delay', [PlannerController::class, 'slaDelay'])
        ->name('planner.sla.delay');

    Route::get('/armada', [PlannerController::class, 'armada'])
        ->name('armada');
    Route::get('/armada-delay', [PlannerController::class, 'armadaDelay'])
        ->name('armada.delay');
    Route::get('/planner/belum-armada', [PlannerController::class, 'belumArmada'])
        ->name('planner.belum_armada');
        Route::get('/planner/analisa-loading', [PlannerController::class, 'analisaLoading'])
    ->name('planner.analisaLoading');

    Route::get('/planner/export', [PlannerController::class, 'exportPlannerReport'])
        ->name('planner.export');

    // Route::get('/data', [PlannerController::class, 'index'])
    //     ->name('index');
    Route::get('/data', [PlannerController::class, 'dataLogistik'])
        ->name('planner.data');
    Route::put('/update/{id}', [PlannerController::class, 'update'])
        ->name('planner.update');
    Route::get('/planner/delete/{id}', [PlannerController::class, 'delete'])
        ->name('planner.delete');


    Route::post(
        '/planner/update-gudang23',
        [PlannerController::class, 'updateGudang23']
    )->name('planner.updateGudang23');

    Route::post('/autosave-row/{id}', [PlannerController::class, 'autosaveRow']);
});


Route::middleware('auth')->controller(PlannerController::class)->group(function () {
    Route::get('/input-awal', 'inputAwal')->name('planner.inputAwal');
    Route::get('/input-awal/data', 'inputAwalData')->name('planner.inputAwal.data');
    Route::post('/input-awal/simpan/{id}', 'simpanInputAwal')->name('planner.inputAwal.simpan');
    Route::post('/daily-alert/import', 'importDailyAlert')->name('planner.dailyAlert.import');
});
/*
|--------------------------------------------------------------------------
| MONITORING
|--------------------------------------------------------------------------
*/



// Route::get(
//     '/planner/data-logistik',
//     [PlannerController::class, 'dataLogistik']
// )->name('planner.datalogistik');

// Route::get(
//     '/monitoring/data-logistik',
//     [MonitoringController::class, 'dataLogistik']
// )->name('monitoring.datalogistik');

// // Route::middleware(['auth'])->group(function () {
// //     Route::put('/monitoring/update/{id}', ...)->name('monitoring.update');
// //     // tambahkan di sini juga
// // });

// Route::get('/monitoring/data-ajax', [MonitoringController::class, 'dataAjax'])->name('monitoring.datalogistik.ajax');
// Route::get('/monitoring/alerts', [MonitoringController::class, 'alerts'])->name('monitoring.alerts');
// Route::put('/monitoring/update/{id}', [MonitoringController::class, 'updateMonitoring'])->name('monitoring.update');
// Route::get('/monitoring/in-transit', [MonitoringController::class, 'inTransit'])
//     ->name('monitoring.intransit');
// Route::get(
//     '/monitoring/export',
//     [MonitoringController::class, 'export']
// )->name('monitoring.export');
// Route::put('/monitoring/update/{id}', [MonitoringController::class, 'updateMonitoring']);
// Route::put('/monitoring/update/{id}', [MonitoringController::class, 'updateMonitoring'])
//     ->name('monitoring.update');
// Route::prefix('monitoring')->group(function () {
//     Route::post('/monitoring/update-transport-laut', [MonitoringController::class, 'updateTransportLaut']);
//     Route::post(
//         '/update-transport-laut',
//         [MonitoringController::class, 'updateTransportLaut']
//     )->name('monitoring.update-transport-laut');

//     Route::get('/dashboard', [MonitoringController::class, 'dashboard'])
//         ->name('monitoring.dashboard');


//     // ================= SLA =================

Route::get(
    '/planner/data-logistik',
    [PlannerController::class, 'dataLogistik']
)->name('planner.datalogistik');
Route::get(
    '/monitoring/data-logistik',
    [MonitoringController::class, 'dataLogistik']
)->name('monitoring.datalogistik');
Route::get('/monitoring/periode', [MonitoringController::class, 'pilihPeriode'])
    ->name('monitoring.periode');
Route::post('/monitoring/hitung-ulang-sla', [MonitoringController::class, 'hitungUlangSla'])
    ->name('monitoring.hitungUlangSla');
Route::get('/monitoring/column-values', [MonitoringController::class, 'columnValues'])
    ->name('monitoring.columnValues');

Route::post('/monitoring/fill-pic', [MonitoringController::class, 'fillPic'])->name('monitoring.fill.pic');
Route::post('/monitoring/fill-pic', [MonitoringController::class, 'fillPic'])->name('monitoring.fill.pic');
Route::get('/monitoring/intransit/export', [MonitoringController::class, 'exportInTransit'])
    ->name('monitoring.intransit.export');

Route::get('/monitoring/data-ajax', [MonitoringController::class, 'dataAjax'])->name('monitoring.datalogistik.ajax');
Route::get('/monitoring/alerts', [MonitoringController::class, 'alerts'])->name('monitoring.alerts');
Route::get('/monitoring/shipment-dates', [MonitoringController::class, 'shipmentDates'])
    ->name('monitoring.shipmentDates');
Route::get('/monitoring/shipment-list', [MonitoringController::class, 'shipmentList'])
    ->name('monitoring.shipmentList');
Route::put('/monitoring/update/{id}', [MonitoringController::class, 'updateMonitoring'])->name('monitoring.update');
Route::post('/monitoring/update-batch', [MonitoringController::class, 'updateMonitoringBatch'])->name('monitoring.update.batch');

Route::get('/monitoring/export-report', [MonitoringController::class, 'exportReport'])
    ->name('monitoring.exportReport');
Route::get('/monitoring/in-transit', [MonitoringController::class, 'inTransit'])
    ->name('monitoring.intransit');

Route::get(
    '/monitoring/export',
    [MonitoringController::class, 'export']
)->name('monitoring.export');

Route::prefix('monitoring')->group(function () {
    Route::post('/update-transport-laut', [MonitoringController::class, 'updateTransportLaut'])
        ->name('monitoring.update-transport-laut');

    Route::get('/dashboard', [MonitoringController::class, 'dashboard'])
        ->name('monitoring.dashboard');
        Route::get('/alert-detail', [MonitoringController::class, 'alertDetail'])
    ->name('monitoring.alertDetail');
    Route::get('/alert-detail/export', [MonitoringController::class, 'alertDetailExport'])
    ->name('monitoring.alertDetail.export');

    // ================= SLA ==========
    // ... lanjutan route SLA kamu di bawah
    Route::get('/sla-ontime', [MonitoringController::class, 'slaOntime'])
        ->name('monitoring.sla.ontime');

    Route::get('/sla-delay', [MonitoringController::class, 'slaDelay'])
        ->name('monitoring.sla.delay');

    // ================= BONGKAR =================
    Route::get('/bongkar/ontime', [MonitoringController::class, 'bongkarOnTime'])
        ->name('monitoring.bongkar.ontime');

    Route::get('/bongkar/delay', [MonitoringController::class, 'bongkarDelay'])
        ->name('monitoring.bongkar.delay');

    // ================= AREA SUMMARY =================
    Route::get('/monitoring/summary-area', [MonitoringController::class, 'summaryArea'])
        ->name('monitoring.summary.area');

    Route::get('/monitoring/summary-area/detail', [MonitoringController::class, 'summaryAreaDetail'])
        ->name('monitoring.summary.area.detail');
});
Route::prefix('manager/gabungan')->group(function () {
    Route::get('/alert/{tipe}', [GabunganController::class, 'alertList'])->name('manager.gabungan.alert');
    Route::get('/', [GabunganController::class, 'dashboard'])->name('gabungan.dashboard');
    Route::get('/manager/gabungan/data', [GabunganController::class, 'dataGabungan'])->name('manager.gabungan.data');
    Route::post('/manager/gabungan/data/ajax', [GabunganController::class, 'dataGabunganAjax'])->name('manager.gabungan.data.ajax');
    Route::get('/data/detail', [GabunganController::class, 'detail'])->name('manager.gabungan.data.detail');
    Route::get('/in-transit', [GabunganController::class, 'inTransit'])->name('manager.gabungan.intransit');
    Route::get('/list/{kpi}', [GabunganController::class, 'list'])->name('manager.gabungan.list');
    Route::get('gabungan/alert/{tipe}/export', [GabunganController::class, 'alertExport'])
        ->name('manager.gabungan.alert.export');
    Route::get('/export', [GabunganController::class, 'export'])
        ->name('manager.gabungan.export');
    Route::get('/export-laporan', [GabunganController::class, 'exportLaporan'])
        ->name('manager.gabungan.export.laporan');
});
Route::prefix('manager')->group(function () {
    Route::get('/kpi/planner',    [KpiController::class, 'planner'])->name('manager.kpi.planner');
    Route::get('/kpi/monitoring', [KpiController::class, 'monitoring'])->name('manager.kpi.monitoring');
    Route::get('/dashboard', [ManagerController::class, 'dashboard'])
        ->name('manager.dashboard');

    Route::get('/manager/pasuruan/detail', [ManagerController::class, 'dataLogistikDetailPasuruan'])
        ->name('manager.pasuruan.detail');
    Route::get('/sla-delay', [ManagerController::class, 'slaDelay'])
        ->name('manager.sla-delay');

    Route::get('/manager/pasuruan/in-transit', [App\Http\Controllers\Manager\ManagerController::class, 'inTransitPasuruan'])
        ->name('manager.pasuruan.intransit');
    Route::get('/pasuruan/gudang/ontime', [ManagerController::class, 'gudangOntimePasuruan'])->name('manager.pasuruan.gudang.ontime');
    Route::get('/pasuruan/gudang/delay',  [ManagerController::class, 'gudangDelayPasuruan'])->name('manager.pasuruan.gudang.delay');
    Route::get('/pasuruan/tujuan/ontime', [ManagerController::class, 'tujuanOntimePasuruan'])->name('manager.pasuruan.tujuan.ontime');
    Route::get('/pasuruan/tujuan/delay',  [ManagerController::class, 'tujuanDelayPasuruan'])->name('manager.pasuruan.tujuan.delay');
    Route::get('/pasuruan/bongkar/ontime', [ManagerController::class, 'bongkarOntimePasuruan'])->name('manager.pasuruan.bongkar.ontime');
    Route::get('/pasuruan/bongkar/delay',  [ManagerController::class, 'bongkarDelayPasuruan'])->name('manager.pasuruan.bongkar.delay');

    Route::match(['get', 'post'], '/manager/data-pasuruan/ajax', [
        \App\Http\Controllers\Manager\ManagerController::class,
        'dataLogistikPasuruanAjax'
    ])->name('manager.pasuruan.ajax');

    // ================= GUDANG =================
    Route::get('/gudang/ontime', [ManagerController::class, 'gudangOnTime'])
        ->name('manager.gudang.ontime');

    Route::get('/gudang/delay', [ManagerController::class, 'gudangDelay'])
        ->name('manager.gudang.delay');
    Route::get('/manager/in-transit', [ManagerController::class, 'inTransit'])
        ->name('manager.intransit');

    // ================= CUSTOMER (TUJUAN) =================
    Route::get('/customer/ontime', [ManagerController::class, 'tujuanOnTime'])
        ->name('manager.customer.ontime');

    Route::get('/customer/delay', [ManagerController::class, 'tujuanDelay'])
        ->name('manager.customer.delay');

    // ================= BONGKAR =================
    Route::get('/bongkar/ontime', [ManagerController::class, 'bongkarOnTime'])
        ->name('manager.bongkar.ontime');

    Route::get('/bongkar/delay', [ManagerController::class, 'bongkarDelay'])
        ->name('manager.bongkar.delay');

    // ================= SUMMARY =================
    Route::get('/summary-total', [ManagerController::class, 'summaryTotal'])
        ->name('manager.summary.total');

    Route::get('/summary-area', [ManagerController::class, 'summaryArea'])
        ->name('manager.summary.area');

    Route::get('/dashboard-pasuruan', [ManagerController::class, 'dashboardPasuruan'])
        ->name('manager.dashboard.pasuruan');

    Route::get('/manager/data-logistik-pasuruan', [ManagerController::class, 'dataLogistikPasuruan'])
        ->name('manager.data.pasuruan');
});

Route::get('/pasuruan/gudang/ontime', [PasuruanController::class, 'gudangOntimePasuruan'])
    ->name('pasuruan.gudang.ontime');

Route::get('/pasuruan/in-transit', [PasuruanController::class, 'inTransit'])
    ->name('pasuruan.intransit');

Route::post('/pasuruan/update-qty-pgi', [PasuruanController::class, 'updateQtyPgi'])
    ->name('pasuruan.updateQtyPgi');

Route::get('/pasuruan/gudang/delay', [PasuruanController::class, 'gudangDelayPasuruan'])
    ->name('pasuruan.gudang.delay');

Route::get('/pasuruan/tujuan/ontime', [PasuruanController::class, 'tujuanOntimePasuruan'])
    ->name('pasuruan.tujuan.ontime');
Route::post('/pasuruan/data-ajax', [\App\Http\Controllers\PasuruanController::class, 'dataLogistikAjax'])
    ->name('pasuruan.dataAjax');
    Route::get('/pasuruan/ringkasan-unit-customer', [\App\Http\Controllers\PasuruanController::class, 'ringkasanUnitCustomer'])
    ->name('pasuruan.ringkasan');
Route::get('/datalogistik', [LogistikController::class, 'dataLogistik'])->name('logistik.page');
Route::get('/ringkasan-unit-customer', [LogistikController::class, 'ringkasanUnitCustomer'])
    ->name('ringkasan.unitCustomer');
Route::get('/logistik/detail', [LogistikController::class, 'dataLogistikDetail'])->name('logistik.detail');
Route::match(['get', 'post'], '/datalogistik/ajax', [LogistikController::class, 'dataLogistikAjax'])->name('logistik.ajax');
Route::get('/pasuruan/data-logistik', [PasuruanController::class, 'dataLogistik'])->name('pasuruan.dataLogistik');
Route::match(['get', 'post'], '/pasuruan/data-logistik/ajax', [PasuruanController::class, 'dataLogistikAjaxPasuruan'])->name('pasuruan.dataLogistikAjax');

Route::get('/pasuruan/tujuan/delay', [PasuruanController::class, 'tujuanDelayPasuruan'])
    ->name('pasuruan.tujuan.delay');
Route::get('/pasuruan/data-logistik/detail', [PasuruanController::class, 'dataLogistikDetailPasuruan'])
    ->name('pasuruan.detail');

Route::get('/pasuruan/bongkar/ontime', [PasuruanController::class, 'bongkarOntimePasuruan'])
    ->name('pasuruan.bongkar.ontime');

Route::get('/pasuruan/bongkar/delay', [PasuruanController::class, 'bongkarDelayPasuruan'])
    ->name('pasuruan.bongkar.delay');

/*
|--------------------------------------------------------------------------
| USER
|--------------------------------------------------------------------------
*/

Route::get('/logistik/edit/{id}', [LogistikController::class, 'edit']);
Route::post('/logistik/update/{id}', [LogistikController::class, 'update']);
Route::delete('/logistik/delete/{id}', [LogistikController::class, 'destroy']);

Route::post('/logistik/archive-all', [LogistikController::class, 'archiveAll']);
Route::post('/logistik/archive-all', [LogistikController::class, 'archiveAll']);
Route::post('/logistik/archive-periode', [LogistikController::class, 'archiveByPeriode'])
    ->name('logistik.archivePeriode');
Route::get('/storage', [StorageController::class, 'index']);

Route::post(
    '/logistik/delete-all',
    [LogistikController::class, 'deleteAll']
);


Route::prefix('sales')->name('sales.')->group(function () {

    // ===== DASHBOARD GABUNGAN =====
    Route::get('/gabungan', [SalesGabunganController::class, 'dashboard'])->name('gabungan.dashboard');
    Route::get('/gabungan/in-transit', [SalesGabunganController::class, 'inTransit'])->name('gabungan.intransit');
    Route::get('/gabungan/list/{kpi}', [SalesGabunganController::class, 'list'])->name('gabungan.list');

    // ===== DATA GABUNGAN (dipakai kartu "Total Shipment") =====
    Route::get('/data-gabungan', [SalesController::class, 'dataGabungan'])->name('data.gabungan');
    Route::post('/data-gabungan/ajax', [SalesController::class, 'dataGabunganAjax'])->name('data.gabungan.ajax');
    Route::get('/data-gabungan/detail', [SalesGabunganController::class, 'detail'])->name('data.gabungan.detail');
    Route::middleware(['auth', 'role:sales,developer'])->group(function () {
        Route::get('/data-logistik',        [SalesController::class, 'dataLogistik'])->name('logistik');
        Route::post('/data-logistik/ajax',  [SalesController::class, 'dataLogistikAjax'])->name('logistik.ajax');
        Route::get('/data-logistik/detail', [SalesController::class, 'dataLogistikDetail'])->name('logistik.detail');
        Route::get('/data-logistik/export', [SalesController::class, 'dataLogistikExport'])->name('logistik.export');
    });
    // ... sisanya tetap

        // ===== BOOKING CONTAINER =====
    Route::middleware(['auth', 'role:sales,manager,developer'])
        ->prefix('booking')->name('booking.')
        ->controller(BookingContainerController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{id}', 'update')->name('update');
            Route::delete('/{id}', 'destroy')->name('destroy');
            Route::post('/{id}/acc', 'acc')->name('acc');
        });
    // ===== SUMMARY =====
    Route::get('/summary-area', [SalesController::class, 'summaryArea'])->name('summary.area');
    Route::get('/summary-area/{area}', [SalesController::class, 'summaryAreaDetail'])->name('summary.area.detail');
    Route::get('/pasuruan/summary-area', [SalesController::class, 'summaryAreaPasuruan'])->name('pasuruan.summary.area');

    // ===== SLA =====
    Route::get('/sla-delay', [SalesController::class, 'slaDelay'])->name('sla-delay');

    // ===== PASURUAN: dashboard, data, detail =====
    Route::get('/dashboard-pasuruan', [SalesController::class, 'dashboardPasuruan'])->name('dashboard.pasuruan');
    Route::get('/data-logistik-pasuruan', [SalesController::class, 'dataLogistikPasuruan'])->name('data.pasuruan');
    Route::get('/data-logistik-pasuruan/detail', [SalesController::class, 'dataLogistikDetailPasuruan'])->name('data.pasuruan.detail');
    Route::post('/data-logistik-pasuruan/ajax', [SalesController::class, 'dataLogistikPasuruanAjax'])->name('data.pasuruan.ajax');
    Route::get('/pasuruan/data-ajax', [PasuruanController::class, 'dataAjaxPasuruan'])->name('pasuruan.dataAjax');

    // ===== GUDANG =====
    Route::get('/gudang/ontime', [SalesController::class, 'gudangOntime'])->name('gudang.ontime');
    Route::get('/gudang/delay', [SalesController::class, 'gudangDelay'])->name('gudang.delay');

    // ===== CUSTOMER =====
    Route::get('/customer/ontime', [SalesController::class, 'tujuanOntime'])->name('customer.ontime');
    Route::get('/customer/delay', [SalesController::class, 'tujuanDelay'])->name('customer.delay');

    // ===== BONGKAR =====
    Route::get('/bongkar/ontime', [SalesController::class, 'bongkarOntime'])->name('bongkar.ontime');
    Route::get('/bongkar/delay', [SalesController::class, 'bongkarDelay'])->name('bongkar.delay');

    // ===== PASURUAN KPI =====
    Route::get('/pasuruan/gudang/ontime', [SalesController::class, 'gudangOntimePasuruan'])->name('pasuruan.gudang.ontime');
    Route::get('/pasuruan/gudang/delay', [SalesController::class, 'gudangDelayPasuruan'])->name('pasuruan.gudang.delay');
    Route::get('/pasuruan/tujuan/ontime', [SalesController::class, 'tujuanOntimePasuruan'])->name('pasuruan.tujuan.ontime');
    Route::get('/pasuruan/tujuan/delay', [SalesController::class, 'tujuanDelayPasuruan'])->name('pasuruan.tujuan.delay');
    Route::get('/pasuruan/bongkar/ontime', [SalesController::class, 'bongkarOntimePasuruan'])->name('pasuruan.bongkar.ontime');
    Route::get('/pasuruan/bongkar/delay', [SalesController::class, 'bongkarDelayPasuruan'])->name('pasuruan.bongkar.delay');
});

Route::get('/monitoring-input', [\App\Http\Controllers\MonitoringInputController::class, 'index'])
    ->middleware(['auth', 'role:manager,spvplanner,spvmonitoring,developer'])
    ->name('monitoring.input');

Route::middleware(['auth'])->prefix('spvplanner')->group(function () {
    // ===== DASHBOARD GABUNGAN (Jakarta + Pasuruan) =====
    Route::get('/gabungan', [SpvPlannerGabunganController::class, 'dashboard'])
        ->name('spvplanner.gabungan.dashboard');
    Route::get('/gabungan/in-transit', [SpvPlannerGabunganController::class, 'inTransit'])
        ->name('spvplanner.gabungan.intransit');
    Route::get('/gabungan/list/{kpi}', [SpvPlannerGabunganController::class, 'list'])
        ->name('spvplanner.gabungan.list');

    Route::get('/kpi/planner',    [KpiController::class, 'planner'])->name('spvplanner.kpi.planner');
    Route::get('/kpi/monitoring', [KpiController::class, 'monitoring'])->name('spvplanner.kpi.monitoring');
    Route::post('/spvplanner/data-ajax', [App\Http\Controllers\Spv\SpvPlannerController::class, 'dataAjax'])
        ->name('spvplanner.data.ajax');
    Route::get('/spvplanner/full-data-logistik/detail', [SpvPlannerController::class, 'fullDataDetail'])
        ->name('spvplanner.full.detail');
    Route::get('/belum-tiba-gudang', [SpvPlannerController::class, 'belumTibaGudang'])
        ->name('spvplanner.belum.tiba.gudang');
    Route::get('/spvplanner/pasuruan/in-transit', [App\Http\Controllers\Spv\SpvPlannerController::class, 'inTransitPasuruan'])
        ->name('spvplanner.pasuruan.intransit');
    Route::match(['get', 'post'], '/logistik/full-data/ajax', [SpvPlannerController::class, 'fullDataLogistikAjax'])
        ->name('full.data.logistik.ajax');
    Route::post('/logistik/import-qty-pgi', [SpvPlannerController::class, 'importQtyPgi'])
        ->name('logistik.importQtyPgi');
    Route::post('/spvplanner/cek-perubahan', [SpvPlannerController::class, 'cekPerubahan'])
        ->name('spvplanner.cek-perubahan');
    Route::get('/data-logistik-pasuruan', [SpvPlannerController::class, 'dataLogistikPasuruan'])
        ->name('spvplanner.data.pasuruan');
    Route::post('/spvplanner/tarif/import', [App\Http\Controllers\Spv\TarifPengirimanController::class, 'import'])
        ->name('spvplanner.tarif.import');

    Route::delete('/spvplanner/tarif/bulk-destroy', [App\Http\Controllers\Spv\TarifPengirimanController::class, 'bulkDestroy'])
        ->name('spvplanner.tarif.bulk-destroy');

    Route::delete('/spvplanner/tarif/destroy-all', [App\Http\Controllers\Spv\TarifPengirimanController::class, 'destroyAll'])
        ->name('spvplanner.tarif.destroy-all');

    Route::post('/spvplanner/tarif/bulk-update', [App\Http\Controllers\Spv\TarifPengirimanController::class, 'bulkUpdate'])
        ->name('spvplanner.tarif.bulk-update');
    Route::get(
        '/spvplanner/data-logistik-pasuruan/export-full',
        [SpvPlannerController::class, 'exportPasuruanFull']
    )->name('spvplanner.pasuruan.export.full');

    Route::get(
        '/spvplanner/data-logistik-pasuruan/export-report',
        [SpvPlannerController::class, 'exportPasuruanReport']
    )->name('spvplanner.pasuruan.export.report');
    // route baru untuk AJAX DataTables
    Route::post('/data-logistik-pasuruan/ajax', [SpvPlannerController::class, 'dataLogistikPasuruanAjax'])
        ->name('spvplanner.data.pasuruan.ajax');
    Route::get('/spvplanner/alerts', [App\Http\Controllers\Spv\SpvPlannerController::class, 'alerts'])
        ->name('spvplanner.alerts');
    Route::post('/autosave-row/{id}', [App\Http\Controllers\Spv\SpvPlannerController::class, 'autosaveRow'])
        ->name('spvplanner.autosave-row'); // ✅ BENAR — tanpa prefix manual

    Route::post('/spvplanner/tujuan-filter/bulk-destroy', [TujuanFilterController::class, 'bulkDestroy'])
        ->name('spvplanner.tujuan.bulk-destroy');

    Route::post('/tujuan/bulk-update', [TujuanFilterController::class, 'bulkUpdate'])
        ->name('spvplanner.tujuan.bulk-update');

    Route::delete('/spvplanner/tujuan-filter/destroy-all', [TujuanFilterController::class, 'destroyAll'])
        ->name('spvplanner.tujuan.destroy-all');

    Route::post('/spvplanner/data-planner/delete-filtered', [SpvPlannerController::class, 'deleteFiltered'])
        ->name('spvplanner.deleteFiltered');
    Route::post('/lock-urutan', [SpvPlannerController::class, 'toggleLockUrutan'])
        ->name('spvplanner.lockUrutan');

    Route::post('/spvplanner/data-pasuruan/delete-filtered', [SpvPlannerController::class, 'deleteFilteredPasuruan'])
        ->name('spvplanner.pasuruan.deleteFiltered');

    Route::get('/dashboard', [SpvPlannerController::class, 'dashboard'])
        ->name('spvplanner.dashboard');

    Route::get('/dashboard-full', [SpvPlannerController::class, 'dashboardFull'])
        ->name('spvplanner.dashboard.full');
    Route::get('tujuan-filter', [TujuanFilterController::class, 'index'])->name('tujuan.index');
    Route::get('tujuan-filter', [TujuanFilterController::class, 'index'])->name('spvplanner.tujuan.index');
    Route::get('tujuan-filter/create', [TujuanFilterController::class, 'create'])->name('spvplanner.tujuan.create');
    Route::post('tujuan-filter', [TujuanFilterController::class, 'store'])->name('spvplanner.tujuan.store');
    Route::get('tujuan-filter/{id}/edit', [TujuanFilterController::class, 'edit'])->name('spvplanner.tujuan.edit');
    Route::put('tujuan-filter/{id}', [TujuanFilterController::class, 'update'])->name('spvplanner.tujuan.update');
    Route::delete('tujuan-filter/{id}', [TujuanFilterController::class, 'destroy'])->name('spvplanner.tujuan.destroy');
    Route::post('tujuan-filter/import', [TujuanFilterController::class, 'import'])->name('spvplanner.tujuan.import');


    Route::get('/spvplanner/dashboard', [SpvPlannerController::class, 'dashboard'])
        ->name('spvplanner.dashboard');

    // Dashboard Pasuruan
    Route::get('/spvplanner/dashboard-pasuruan', [SpvPlannerController::class, 'dashboardPasuruan'])
        ->name('spvplanner.dashboard.pasuruan');

    Route::post('/import-pasuruan', [SpvPlannerController::class, 'importPasuruan'])
        ->name('spvplanner.import.pasuruan');

    Route::get('/export-pasuruan', [SpvPlannerController::class, 'exportPasuruan'])
        ->name('spvplanner.export.pasuruan');

    // Data Logistik Jakarta
    Route::get('/spvplanner/data-logistik', [SpvPlannerController::class, 'dataLogistik'])
        ->name('spvplanner.data');

    // Data Logistik Pasuruan
    Route::get('/spvplanner/data-logistik-pasuruan', [SpvPlannerController::class, 'dataLogistikPasuruan'])
        ->name('spvplanner.data.pasuruan');

    Route::post('/spvplanner/store', [SpvPlannerController::class, 'store'])
        ->name('spvplanner.store');
    Route::put('spvplanner/update/{id}', [SpvPlannerController::class, 'update'])
        ->name('spvplanner.update');
    Route::get('/datalogistik', [SpvPlannerController::class, 'dataLogistik'])
        ->name('spvplanner.datalogistik');

    Route::get('/sla-ontime', [SpvPlannerController::class, 'slaOntime'])
        ->name('spvplanner.sla.ontime');

    Route::get('/sla-delay', [SpvPlannerController::class, 'slaDelay'])
        ->name('spvplanner.sla.delay');

    Route::get('/summary-area', [SpvPlannerController::class, 'summaryArea'])
        ->name('spvplanner.summary.area');

    Route::get('/armada', [SpvPlannerController::class, 'armada'])
        ->name('spvplanner.armada');

    Route::get('/belum-armada', [SpvPlannerController::class, 'belumArmada'])
        ->name('spvplanner.belum.armada');
    Route::delete('/delete/{id}', [SpvPlannerController::class, 'delete'])
        ->name('spvplanner.delete');
    Route::get(
        '/full-data-logistik',
        [SpvPlannerController::class, 'fullDataLogistik']
    )->name('full.data.logistik');
    Route::get('/full-data-logistik', [SpvPlannerController::class, 'fullDataLogistik'])
        ->name('full.data.logistik');
    Route::post(
        '/spvplanner/update-gudang23',
        [PlannerController::class, 'updateGudang23']
    )->name('spvplanner.updateGudang23');
    Route::get('/spvplanner/import-dates', [PlannerController::class, 'importDates'])
        ->name('spvplanner.importDates');
    Route::post('/archive', [SpvPlannerController::class, 'archive'])
        ->name('spvplanner.archive');
    Route::get(
        '/data-logistik-pasuruan',
        [SpvPlannerController::class, 'dataLogistikPasuruan']
    )->name('data.pasuruan');
    Route::get('/tarif-pengiriman', [TarifPengirimanController::class, 'index'])
        ->name('spvplanner.tarif.index');

    Route::post('/tarif-pengiriman', [TarifPengirimanController::class, 'store'])
        ->name('spvplanner.tarif.store');

    Route::get('/tarif-pengiriman/create', [TarifPengirimanController::class, 'create'])
        ->name('spvplanner.tarif.create');

    Route::get('/tarif-pengiriman/{id}/edit', [TarifPengirimanController::class, 'edit'])
        ->name('spvplanner.tarif.edit');

    Route::put('/tarif-pengiriman/{id}', [TarifPengirimanController::class, 'update'])
        ->name('spvplanner.tarif.update');

    Route::delete('/tarif-pengiriman/{id}', [TarifPengirimanController::class, 'destroy'])
        ->name('spvplanner.tarif.destroy');
});
Route::middleware(['auth'])
    ->prefix('spvmonitoring')
    ->name('spvmonitoring.')
    ->group(function () {
        // ===== DASHBOARD GABUNGAN (Jakarta + Pasuruan) =====
        Route::get('/gabungan', [SpvMonitoringGabunganController::class, 'dashboard'])
            ->name('gabungan.dashboard');
        Route::get('/gabungan/in-transit', [SpvMonitoringGabunganController::class, 'inTransit'])
            ->name('gabungan.intransit');
        Route::get('/gabungan/list/{kpi}', [SpvMonitoringGabunganController::class, 'list'])
            ->name('gabungan.list');

        Route::get('/kpi/planner',    [KpiController::class, 'planner'])->name('kpi.planner');
        Route::get('/kpi/monitoring', [KpiController::class, 'monitoring'])->name('kpi.monitoring');
        Route::put(
            '/spvmonitoring/update/{id}',
            [SpvMonitoringController::class, 'update']
        )->name('spvmonitoring.update');
        Route::get('/dashboard', [SpvMonitoringController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/monitoring/shipment-list', [MonitoringController::class, 'shipmentList'])
            ->name('monitoring.shipmentList');

        Route::get('/monitoring/export-report', [MonitoringController::class, 'exportReport'])
            ->name('monitoring.exportReport');
        Route::get('in-transit-pasuruan', [SpvMonitoringController::class, 'inTransitPasuruan'])
            ->name('intransit.pasuruan');
        Route::get('/belum-tiba-gudang', [SpvMonitoringController::class, 'belumTibaGudang'])
            ->name('belum.tiba.gudang');
        Route::put('/monitoring/update/{id}', [SpvMonitoringController::class, 'updateMonitoring'])
            ->name('monitoring.update');



        Route::get('/datalogistik', [MonitoringController::class, 'dataLogistik'])
            ->name('datalogistik');

        Route::get('tujuan-filter', [TujuanFilterController::class, 'index'])->name('tujuan.index');
        Route::get('tujuan-filter/create', [TujuanFilterController::class, 'create'])->name('tujuan.create');
        Route::post('tujuan-filter', [TujuanFilterController::class, 'store'])->name('tujuan.store');
        Route::get('tujuan-filter/{id}/edit', [TujuanFilterController::class, 'edit'])->name('tujuan.edit');
        Route::put('tujuan-filter/{id}', [TujuanFilterController::class, 'update'])->name('tujuan.update');
        Route::delete('tujuan-filter/{id}', [TujuanFilterController::class, 'destroy'])->name('tujuan.destroy');
        Route::post('tujuan-filter/import', [TujuanFilterController::class, 'import'])->name('tujuan.import');


        Route::get('/sla-ontime', [SpvMonitoringController::class, 'slaOntime'])
            ->name('sla.ontime');

        Route::get('/sla-delay', [SpvMonitoringController::class, 'slaDelay'])
            ->name('sla.delay');

        Route::get('/bongkar-ontime', [SpvMonitoringController::class, 'bongkarOntime'])
            ->name('bongkar.ontime');

        Route::get('/bongkar-delay', [SpvMonitoringController::class, 'bongkarDelay'])
            ->name('bongkar.delay');

        Route::get('/summary-area', [SpvMonitoringController::class, 'summaryArea'])
            ->name('summary.area');

        Route::post('/pasuruan/ajax', [SpvMonitoringController::class, 'dataLogistikPasuruanAjax'])
            ->name('pasuruan.ajax');
        Route::get('/pasuruan/detail', [SpvMonitoringController::class, 'dataLogistikDetailPasuruan'])
            ->name('pasuruan.detail');
        Route::get(
            '/full-data-logistik',
            [SpvMonitoringController::class, 'fullDataLogistik']
        )->name('full.data.logistik');
    });

Route::prefix('developer')->group(function () {

    Route::get('/dashboard', [DeveloperController::class, 'dashboard'])
        ->name('developer.dashboard');

    Route::get('/planner', [DeveloperController::class, 'dataLogistik'])
        ->name('developer.planner');

    Route::get('/monitoring', fn() => redirect()->route('monitoring.dashboard'))
        ->name('developer.monitoring');

    Route::get('/manager', fn() => redirect()->route('manager.dashboard'))
        ->name('developer.manager');

    Route::get('/spvplanner', fn() => redirect()->route('spvplanner.dashboard'))
        ->name('developer.spvplanner');

    Route::get('/spvmonitoring', fn() => redirect()->route('spvmonitoring.dashboard'))
        ->name('developer.spvmonitoring');

    Route::get('/sales', fn() => redirect()->route('sales.dashboard'))
        ->name('developer.sales');
});

Route::middleware('throttle:5,1')->group(function () {
    Route::get('/forgot-password',  [PasswordResetController::class, 'forgotForm'])->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'verify'])->name('password.verify');
    Route::get('/reset-password',   [PasswordResetController::class, 'resetForm'])->name('password.reset.form');
    Route::post('/reset-password',  [PasswordResetController::class, 'reset'])->name('password.reset.update');
});
Route::get(
    '/users',
    [UserController::class, 'index']
)->name('users.index');
Route::get('/register', [UserController::class, 'register'])
    ->name('register');

Route::post('/register', [UserController::class, 'registerStore'])
    ->name('register.store');


Route::middleware(['auth', 'role:manager,spvplanner,spvmonitoring,developer'])->group(function () {

    Route::get(
        '/users',
        [UserController::class, 'index']
    )->name('users.index');

    Route::get(
        '/users/create',
        [UserController::class, 'create']
    )->name('users.create');

    Route::post(
        '/users',
        [UserController::class, 'store']
    )->name('users.store');

    Route::get(
        '/users/{id}/edit',
        [UserController::class, 'edit']
    )->name('users.edit');

    Route::put(
        '/users/{id}',
        [UserController::class, 'update']
    )->name('users.update');

    Route::delete(
        '/users/{id}',
        [UserController::class, 'destroy']
    )->name('users.destroy');
});
Route::get(
    '/spvplanner/full-dashboard',
    [SpvPlannerController::class, 'fullDashboard']
)->name('spvplanner.full.dashboard');
Route::get('/spvplanner/data-pasuruan/detail', [SpvPlannerController::class, 'dataLogistikDetailPasuruan'])
    ->name('spvplanner.data.pasuruan.detail');

Route::get('/spvplanner/in-transit', [SpvPlannerController::class, 'inTransit'])
    ->name('spvplanner.intransit');


Route::get(
    '/spvmonitoring/full-dashboard',
    [SpvMonitoringController::class, 'fullDashboard']
)->name('spvmonitoring.full.dashboard');

Route::get('/spvmonitoring/in-transit', [SpvMonitoringController::class, 'inTransit'])
    ->name('spvmonitoring.intransit');

Route::get(
    '/full-data-logistik',
    [SpvMonitoringController::class, 'fullDataLogistik']
)->name('full.data.logistik');

Route::get(
    '/full-data-logistik',
    [SpvPlannerController::class, 'fullDataLogistik']
)->name('spvplanner.full.data.logistik');


Route::get('/storage/export', [StorageController::class, 'export']);

Route::delete(
    '/storage/delete-all',
    [StorageController::class, 'deleteAll']
);

Route::put('/spvmonitoring/update/{id}', [SpvMonitoringController::class, 'update'])
    ->name('spvmonitoring.update');

Route::get('/spvmonitoring/dashboard-pasuruan', [SpvMonitoringController::class, 'dashboardPasuruan'])
    ->name('spvmonitoring.dashboard.pasuruan');

Route::get('/spvmonitoring/data-logistik-pasuruan', [SpvMonitoringController::class, 'dataLogistikPasuruan'])
    ->name('spvmonitoring.data.pasuruan');


Route::prefix('cmd')->name('cmd.')->group(function () {

    Route::get('/dashboard', [CmdController::class, 'dashboard'])
        ->name('dashboard');



    // ================= GUDANG =================
    Route::get('/gudang/ontime', [CmdController::class, 'gudangOntime'])
        ->name('gudang.ontime');

    Route::get('/gudang/delay', [CmdController::class, 'gudangDelay'])
        ->name('gudang.delay');

    // ================= CUSTOMER =================
    Route::get('/customer/ontime', [CmdController::class, 'tujuanOntime'])
        ->name('customer.ontime');

    Route::get('/customer/delay', [CmdController::class, 'tujuanDelay'])
        ->name('customer.delay');

    // ================= BONGKAR =================
    Route::get('/bongkar/ontime', [CmdController::class, 'bongkarOntime'])
        ->name('bongkar.ontime');

    Route::get('/bongkar/delay', [CmdController::class, 'bongkarDelay'])
        ->name('bongkar.delay');

    // ================= SUMMARY =================
    Route::get('/summary/area', [CmdController::class, 'summaryArea'])
        ->name('summary.area');

    Route::get('/summary/total', [CmdController::class, 'summaryTotal'])
        ->name('summary.total');
});




Route::prefix('sales')
    ->as('sales.')
    ->group(function () {

        // DASHBOARD
        Route::get('/dashboard', [SalesController::class, 'dashboard'])
            ->name('dashboard');

        Route::get('in-transit', [SalesController::class, 'inTransit'])
            ->name('intransit');

        Route::get('/sla-delay', [SalesController::class, 'slaDelay'])
            ->name('sla-delay');
        Route::get('/belum-armada', [SalesController::class, 'belumArmada'])
            ->name('belum.armada');

        Route::get('in-transit-pasuruan', [SalesController::class, 'inTransitPasuruan'])
            ->name('intransit.pasuruan');

        // GUDANG
        Route::get('/gudang/ontime', [SalesController::class, 'gudangOntime'])
            ->name('gudang.ontime');

        Route::get('/gudang/delay', [SalesController::class, 'gudangDelay'])
            ->name('gudang.delay');

        // CUSTOMER
        Route::get(
            '/customer/ontime',
            [SalesController::class, 'tujuanOntime']
        )
            ->name('customer.ontime');

        Route::get(
            '/customer/delay',
            [SalesController::class, 'tujuanDelay']
        )
            ->name('customer.delay');

        // BONGKAR
        Route::get('/bongkar/ontime', [SalesController::class, 'bongkarOntime'])
            ->name('bongkar.ontime');

        Route::get('/bongkar/delay', [SalesController::class, 'bongkarDelay'])
            ->name('bongkar.delay');

        // SUMMARY
        Route::get('/summary/area', [SalesController::class, 'summaryArea'])
            ->name('summary.area');

        Route::get('/summary/total', [SalesController::class, 'summaryTotal'])
            ->name('summary.total');
    });

/*
|--------------------------------------------------------------------------
| FALLBACK
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\LogistikPengiriman2Controller;

// Route::prefix('pasuruan')->group(function () {

//     // Halaman Admin
//     Route::get('/admin', [PasuruanController::class, 'admin'])
//         ->name('pasuruan.admin');
//        Route::post('/pasuruan/data-ajax-pasuruan', [PasuruanController::class, 'dataAjaxPasuruan'])
//     ->name('pasuruan.dataAjaxPasuruan');
// Route::get('/pasuruan/list-no-shipment', [PasuruanController::class, 'listNoShipmentPasuruan'])
//     ->name('pasuruan.listNoShipment');

//     // Halaman Data Logistik Pasuruan
//     Route::get('/data-logistik', [PasuruanController::class, 'dataLogistik'])
//         ->name('pasuruan.dataLogistik');

//     // CRUD
//     Route::post('/store', [PasuruanController::class, 'store'])
//         ->name('pasuruan.store');
// Route::put('/update/{id}', [PasuruanController::class, 'update'])
//     ->name('pasuruan.updateRow');
//     Route::put('/{id}', [PasuruanController::class, 'update'])
//         ->name('pasuruan.update');

//     Route::delete('/{id}', [PasuruanController::class, 'destroy'])
//         ->name('pasuruan.destroy');

//     // Autosave
//     Route::put('/autosave-row/{id}', [PasuruanController::class, 'autosaveRow'])
//         ->name('pasuruan.autosaveRow');

//     Route::get('/dashboard', [PasuruanController::class, 'dashboard'])
//         ->name('pasuruan.dashboard');

//     // IMPORT
//     Route::post('/import', [PasuruanController::class, 'import'])
//         ->name('pasuruan.import');

//     // EXPORT
//     Route::get('/export', [PasuruanController::class, 'export'])
//         ->name('pasuruan.export');

//     // ARCHIVE
//     Route::post('/archive-all', [PasuruanController::class, 'archiveAll'])
//         ->name('pasuruan.archive');

//     Route::post(
//         '/pasuruan/update-transport-laut',
//         [PasuruanController::class, 'updateTransportLaut']
//     )->name('pasuruan.updateTransportLaut');
// });
Route::prefix('pasuruan')->group(function () {

    Route::get('/admin', [PasuruanController::class, 'admin'])
        ->name('pasuruan.admin');

    Route::post('/archive-filtered', [PasuruanController::class, 'archiveFiltered'])
        ->name('pasuruan.archiveFiltered');

    Route::delete('/delete-filtered', [PasuruanController::class, 'deleteFiltered'])
        ->name('pasuruan.deleteFiltered');
    Route::get('/export-full', [PasuruanController::class, 'exportFull'])
        ->name('pasuruan.export.full');
    Route::get('/pasuruan/export-report', [PasuruanController::class, 'exportReport'])
        ->name('pasuruan.export.report');

    Route::post('/data-ajax-pasuruan', [PasuruanController::class, 'dataAjaxPasuruan'])
        ->name('pasuruan.dataAjaxPasuruan');

    Route::get('/list-no-shipment', [PasuruanController::class, 'listNoShipmentPasuruan'])
        ->name('pasuruan.listNoShipment');


    Route::get('/data-logistik', [PasuruanController::class, 'dataLogistik'])
        ->name('pasuruan.dataLogistik');

    // CRUD
    Route::post('/store', [PasuruanController::class, 'store'])
        ->name('pasuruan.store');

    Route::put('/{id}', [PasuruanController::class, 'update'])
        ->name('pasuruan.update');

    Route::delete('/{id}', [PasuruanController::class, 'destroy'])
        ->name('pasuruan.destroy');

    // Autosave
    Route::put('/autosave-row/{id}', [PasuruanController::class, 'autosaveRow'])
        ->name('pasuruan.autosaveRow');

    Route::get('/dashboard', [PasuruanController::class, 'dashboard'])
        ->name('pasuruan.dashboard');

    // Import / Export
    Route::post('/import', [PasuruanController::class, 'import'])
        ->name('pasuruan.import');

    Route::get('/export', [PasuruanController::class, 'export'])
        ->name('pasuruan.export');

    Route::post('/archive-all', [PasuruanController::class, 'archiveAll'])
        ->name('pasuruan.archive');

    Route::post('/update-transport-laut', [PasuruanController::class, 'updateTransportLaut'])
        ->name('pasuruan.updateTransportLaut');
});

// Route::prefix('kota')->name('kota.')->group(function () {

//     Route::get('/dashboard', [KotaController::class, 'dashboard'])->name('dashboard');

//     Route::get('/data-monitoring', [KotaController::class, 'dataLogistik'])->name('datalogistik');
//     Route::post('/data-monitoring/ajax', [KotaController::class, 'dataAjax'])->name('datalogistik.ajax');

//     Route::get('/alerts', [KotaController::class, 'alerts'])->name('alerts');

//     Route::put('/update/{id}', [KotaController::class, 'updateMonitoring'])->name('update');
//     Route::post('/update-transport-laut', [KotaController::class, 'updateTransportLaut'])->name('update-transport-laut');

//   Route::post('/import', [KotaController::class, 'import'])
//     ->name('import');
// });


Route::get('/debug-cek-shipment', function () {
    $data = \App\Models\LogistikPengiriman::where('no_shipment', '4200067817')
        ->get(['id', 'no_shipment', 'total_kubik', 'total_tonase', 'hasil_kubik', 'hasil_tonase', 'create_tgl']);

    return response()->json([
        'db_connection' => config('database.default'),
        'db_database'   => config('database.connections.' . config('database.default') . '.database'),
        'db_host'       => config('database.connections.' . config('database.default') . '.host'),
        'data'          => $data,
    ]);
});

Route::get('/debug-clear-cache', function () {
    $result = [];

    if (function_exists('opcache_reset')) {
        $result['opcache_reset'] = opcache_reset();
    } else {
        $result['opcache_reset'] = 'opcache function not available';
    }

    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');

    return response()->json([
        'status' => 'cleared',
        'result' => $result,
    ]);
});

// Route::get('/kota/dashboard', [KotaImportController::class, 'dashboard'])->name('kota.dashboard');
// Route::get('/kota/dashboard-data', [KotaImportController::class, 'dashboardData'])->name('kota.dashboard.data');

// Route::prefix('kota-import')->name('kota.import.')->group(function () {
//     Route::get('/', [KotaImportController::class, 'index'])->name('index');
//     Route::post('/store', [KotaImportController::class, 'import'])->name('store');
//     Route::get('/data-ajax', [KotaImportController::class, 'dataAjax'])->name('data.ajax');
//        Route::post('/update-alasan-pending', [KotaImportController::class, 'importAlasanPending'])->name('update.alasan.pending'); 
// Route::get('/kota/kpi-analysis', [KotaImportController::class, 'kpiAnalysis'])->name('kota.kpi.index');
// Route::get('/kota/kpi-analysis-data', [KotaImportController::class, 'kpiAnalysisData'])->name('kota.kpi.data');
// Route::get('/kota/dashboard', [KotaImportController::class, 'dashboard'])->name('kota.dashboard');
// Route::get('/kota/dashboard-data', [KotaImportController::class, 'dashboardData'])->name('kota.dashboard.data');
// Route::get('/kota/kpi-analysis', [KotaImportController::class, 'kpiAnalysis'])->name('kota.kpi.index');
// Route::get('/kota/kpi-analysis-data', [KotaImportController::class, 'kpiAnalysisData'])->name('kota.kpi.data');

// // Grup import, tanpa dashboard
// Route::prefix('kota-import')->name('kota.import.')->group(function () {
//     Route::get('/', [KotaImportController::class, 'index'])->name('index');
//     Route::post('/store', [KotaImportController::class, 'import'])->name('store');
//     Route::get('/data-ajax', [KotaImportController::class, 'dataAjax'])->name('data.ajax');
//     Route::post('/update-alasan-pending', [KotaImportController::class, 'importAlasanPending'])->name('update.alasan.pending');
// });
// });

Route::get('/kota/dashboard', [KotaImportController::class, 'dashboard'])->name('kota.dashboard');
Route::get('/kota/dashboard-data', [KotaImportController::class, 'dashboardData'])->name('kota.dashboard.data');
Route::get('/kota/kpi-analysis', [KotaImportController::class, 'kpiAnalysis'])->name('kota.kpi.index');
Route::get('/kota/kpi-analysis-data', [KotaImportController::class, 'kpiAnalysisData'])->name('kota.kpi.data');

Route::prefix('kota-import')->name('kota.import.')->group(function () {
    Route::get('/', [KotaImportController::class, 'index'])->name('index');
    Route::post('/store', [KotaImportController::class, 'import'])->name('store');
    Route::get('/data-ajax', [KotaImportController::class, 'dataAjax'])->name('data.ajax');
    Route::post('/update-alasan-pending', [KotaImportController::class, 'importAlasanPending'])->name('update.alasan.pending');
});
Route::middleware(['auth', 'role:principle,developer'])->prefix('principle')->name('principle.')->group(function () {
    // ===== halaman input (taruh SEBELUM route '/{id}') =====
    Route::get('/input',          [LogistikPrincipleController::class, 'inputIndex'])->name('input');
    Route::post('/input/ajax',    [LogistikPrincipleController::class, 'inputAjax'])->name('input.ajax');
    Route::get('/input/options',  [LogistikPrincipleController::class, 'inputOptions'])->name('input.options');
    Route::post('/input/save',    [LogistikPrincipleController::class, 'inputSave'])->name('input.save');
    Route::post('/input/delete',  [LogistikPrincipleController::class, 'inputDelete'])->name('input.delete');

    // ===== yang sudah ada =====
    Route::get('/',               [LogistikPrincipleController::class, 'index'])->name('index');
    Route::get('/dashboard',      [LogistikPrincipleController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/data', [LogistikPrincipleController::class, 'dashboardData'])->name('dashboard.data');
    Route::post('/ajax',          [LogistikPrincipleController::class, 'ajax'])->name('ajax');
    Route::post('/import',        [LogistikPrincipleController::class, 'import'])->name('import');
    Route::post('/',              [LogistikPrincipleController::class, 'store'])->name('store');
    Route::put('/{id}',           [LogistikPrincipleController::class, 'update'])->name('update');
    Route::get('/filter-values',  [LogistikPrincipleController::class, 'filterValues'])->name('filter.values');
    Route::delete('/{id}',        [LogistikPrincipleController::class, 'destroy'])->name('destroy');
});

Route::get('/logistik/cocoklogi/status', [CocoklogiController::class, 'status'])->name('cocoklogi.status');
Route::post('/logistik/cocoklogi/preview', [CocoklogiController::class, 'preview'])->name('cocoklogi.preview');
Route::post('/logistik/cocoklogi/hapus', [CocoklogiController::class, 'hapus'])->name('cocoklogi.hapus');
Route::get('cocoklogi/periode', [CocoklogiController::class, 'periode'])->name('cocoklogi.periode');
/*
|--------------------------------------------------------------------------
| Dipakai di logic redirect role, contoh:
|--------------------------------------------------------------------------
| 'kota' => redirect()->route('kota.dashboard'),
*/

Route::fallback(fn() => redirect('/login'));
require __DIR__.'/approve_document.php';