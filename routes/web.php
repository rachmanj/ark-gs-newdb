<?php

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BudgetTypeController;
use App\Http\Controllers\DashboardDailyController;
use App\Http\Controllers\DashboardMonthlyController;
use App\Http\Controllers\DashboardOtherController;
use App\Http\Controllers\DashboardYearlyController;
use App\Http\Controllers\ExportCenterController;
use App\Http\Controllers\GrpoController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\IncomingController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MigiController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PowithetaController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\SummaryController;
use App\Http\Controllers\POController;
use App\Http\Controllers\DailyProductionController;
use App\Http\Controllers\PoExclusionController;
use App\Http\Controllers\ProductionPlanController;
use App\Http\Controllers\PowithetaScheduleController;
use App\Http\Controllers\InventorySummaryController;
use App\Models\StagingModuleSyncHistory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/api/powitheta-sync-status', function () {
    $payload = Cache::get('powitheta_scheduled_sync_in_progress');

    // Stale-flag guard: a scheduled POWITHETA sync normally finishes in ~2
    // minutes. If the flag is older than 10 minutes the process died mid-run
    // (Cache::forget in the command's finally never executed) — stop reporting
    // it as "running" and clear the stale flag.
    $stale = is_array($payload) && isset($payload['started_at'])
        && (time() - strtotime($payload['started_at'])) > 600;
    if ($stale) {
        Cache::forget('powitheta_scheduled_sync_in_progress');
        $payload = null;
    }

    return response()->json([
        'in_progress' => ! $stale && Cache::has('powitheta_scheduled_sync_in_progress'),
        'started_at' => is_array($payload) ? ($payload['started_at'] ?? null) : null,
    ]);
})->name('api.powitheta-sync-status');

Route::get('/api/staging-modules-sync-status', function () {
    $payload = Cache::get('staging_modules_scheduled_sync_in_progress');

    // Stale-flag guard (same as powitheta endpoint): staging syncs finish in
    // a few minutes; flags older than 10 minutes are leftovers from a run that
    // died mid-way — never report them as "running".
    $stale = is_array($payload) && isset($payload['started_at'])
        && (time() - strtotime($payload['started_at'])) > 600;
    if ($stale) {
        Cache::forget('staging_modules_scheduled_sync_in_progress');
        $payload = null;
    }

    $lastRunId = StagingModuleSyncHistory::query()->orderByDesc('started_at')->value('run_id');
    $lastRows = $lastRunId
        ? StagingModuleSyncHistory::query()->where('run_id', $lastRunId)->orderBy('module')->get()
        : collect();

    return response()->json([
        'in_progress' => ! $stale && Cache::has('staging_modules_scheduled_sync_in_progress'),
        'started_at' => is_array($payload) ? ($payload['started_at'] ?? null) : null,
        'sap_date_start' => is_array($payload) ? ($payload['sap_date_start'] ?? null) : null,
        'sap_date_end' => is_array($payload) ? ($payload['sap_date_end'] ?? null) : null,
        'last_run_modules' => $lastRows->map(function (StagingModuleSyncHistory $r) {
            return [
                'module' => $r->module,
                'status' => $r->status,
                'message' => $r->message,
                'imported_count' => $r->imported_count,
                'skipped_duplicate_count' => $r->skipped_duplicate_count,
                'started_at' => $r->started_at?->toIso8601String(),
                'finished_at' => $r->finished_at?->toIso8601String(),
            ];
        })->values(),
    ]);
})->name('api.staging-modules-sync-status');

Route::get('/home', function () {
    return redirect()->route('dashboard.daily.index');
})->middleware('auth')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('authenticate');

    Route::get('/register', [RegisterController::class, 'index'])->name('register.index');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    // Redirect root to dashboard daily
    Route::get('/', function () {
        return redirect()->route('dashboard.daily.index');
    });

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('data', [UserController::class, 'data'])->name('data');
        Route::get('change-password/{id}', [UserController::class, 'change_password'])->name('change_password');
        Route::put('password-update/{id}', [UserController::class, 'password_update'])->name('password_update');
    });
    Route::resource('users', UserController::class);

    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/create', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{id}', [RoleController::class, 'update'])->name('update');
    });

    Route::prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->name('index');
        Route::post('/', [PermissionController::class, 'store'])->name('store');
    });

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/daily', [DashboardDailyController::class, 'index'])->name('daily.index');

        Route::get('/monthly', [DashboardMonthlyController::class, 'index'])->name('monthly.index');
        Route::post('/monthly', [DashboardMonthlyController::class, 'display'])->name('monthly.display');

        Route::get('/yearly', [DashboardYearlyController::class, 'index'])->name('yearly.index');
        Route::post('/yearly', [DashboardYearlyController::class, 'display'])->name('yearly.display');
        Route::post('/yearly/export', [DashboardYearlyController::class, 'export'])->name('yearly.export');
        Route::get('/yearly/test', [DashboardYearlyController::class, 'test'])->name('yearly.test');

        Route::get('/other', [DashboardOtherController::class, 'index'])->name('other.index');
        Route::get('/other-grpo', [DashboardOtherController::class, 'grpo'])->name('other.grpo');
        Route::get('/other-test', [DashboardOtherController::class, 'test'])->name('other.test');

        Route::get('/summary-by-unit', [SummaryController::class, 'index'])->name('summary-by-unit');
        Route::get('/search-po', [POController::class, 'search_po'])->name('search.po');
        Route::post('/search-po', [POController::class, 'search_po_results'])->name('search.po.results');
        Route::get('/search-po/{id}', [POController::class, 'show'])->name('search.po.show');

        // Item price history routes
        Route::get('/item-price-history', [POController::class, 'item_price_history'])->name('item.price.history');
        Route::post('/item-price-history', [POController::class, 'item_price_history_results'])->name('item.price.history.results');
        
        // PO Sent details routes
        Route::get('/po-sent-details', [POController::class, 'po_sent_details_page'])->name('po.sent.details.page');
        Route::get('/po-sent-details-data', [POController::class, 'po_sent_details'])->name('po.sent.details');
    });

    Route::get('/inventory-summary', [InventorySummaryController::class, 'index'])->name('inventory-summary.index');

    Route::prefix('powitheta')->name('powitheta.')->group(function () {
        Route::get('/convert-to-po', [PowithetaController::class, 'convert_to_po'])->name('convert_to_po');
        Route::get('/export_this_month', [PowithetaController::class, 'export_this_month'])->name('export_this_month');
        Route::get('/export_this_year', [PowithetaController::class, 'export_this_year'])->name('export_this_year');
        Route::get('/export_summary', [PowithetaController::class, 'export_summary'])->name('export_summary');
        Route::get('/data', [PowithetaController::class, 'data'])->name('data');
        Route::get('/data/this_year', [PowithetaController::class, 'data_this_year'])->name('data.this_year');
        Route::get('/', [PowithetaController::class, 'index'])->name('index');
        Route::post('/truncate', [PowithetaController::class, 'truncate'])->name('truncate');
        Route::get('/this_year', [PowithetaController::class, 'index_this_year'])->name('index_this_year');
        Route::get('/{id}', [PowithetaController::class, 'show'])->name('show');
        Route::post('/import_excel', [PowithetaController::class, 'import_excel'])->name('import_excel');
        Route::post('/import_oldDB', [PowithetaController::class, 'import_oldDB'])->name('import_oldDB');
        Route::post('/sync_from_sap', [PowithetaController::class, 'sync_from_sap'])->name('sync_from_sap');
        Route::get('/progress', [PowithetaController::class, 'get_progress'])->name('progress');
    });


    Route::prefix('grpo')->name('grpo.')->group(function () {
        Route::get('/export_this_month', [GrpoController::class, 'export_this_month'])->name('export_this_month');
        Route::get('/export_this_year', [GrpoController::class, 'export_this_year'])->name('export_this_year');
        Route::get('/data', [GrpoController::class, 'data'])->name('data');
        Route::get('/data/this_year', [GrpoController::class, 'data_this_year'])->name('data.this_year');
        Route::get('/', [GrpoController::class, 'index'])->name('index');
        Route::post('/truncate', [GrpoController::class, 'truncate'])->name('truncate');
        Route::get('/this_year', [GrpoController::class, 'index_this_year'])->name('index_this_year');
        Route::get('/{id}', [GrpoController::class, 'show'])->name('show');
        Route::post('/import_excel', [GrpoController::class, 'import_excel'])->name('import_excel');
        Route::post('/sync_from_sap', [GrpoController::class, 'sync_from_sap'])->name('sync_from_sap');
    });

    Route::prefix('migi')->name('migi.')->group(function () {
        Route::get('/export_this_month', [MigiController::class, 'export_this_month'])->name('export_this_month');
        Route::get('/export_this_year', [MigiController::class, 'export_this_year'])->name('export_this_year');
        Route::get('/data', [MigiController::class, 'data'])->name('data');
        Route::get('/data/this_year', [MigiController::class, 'data_this_year'])->name('data.this_year');
        Route::get('/', [MigiController::class, 'index'])->name('index');
        Route::post('/truncate', [MigiController::class, 'truncate'])->name('truncate');
        Route::get('/this_year', [MigiController::class, 'index_this_year'])->name('index_this_year');
        Route::get('/{id}', [MigiController::class, 'show'])->name('show');
        Route::post('/import_excel', [MigiController::class, 'import_excel'])->name('import_excel');
        Route::post('/sync_from_sap', [MigiController::class, 'sync_from_sap'])->name('sync_from_sap');
    });

    Route::prefix('incoming')->name('incoming.')->group(function () {
        Route::get('/export_this_month', [IncomingController::class, 'export_this_month'])->name('export_this_month');
        Route::get('/export_this_year', [IncomingController::class, 'export_this_year'])->name('export_this_year');
        Route::get('/data', [IncomingController::class, 'data'])->name('data');
        Route::get('/data/this_year', [IncomingController::class, 'data_this_year'])->name('data.this_year');
        Route::get('/', [IncomingController::class, 'index'])->name('index');
        Route::post('/truncate', [IncomingController::class, 'truncate'])->name('truncate');
        Route::get('/this_year', [IncomingController::class, 'index_this_year'])->name('index_this_year');
        Route::get('/{id}', [IncomingController::class, 'show'])->name('show');
        Route::post('/import_excel', [IncomingController::class, 'import_excel'])->name('import_excel');
        Route::post('/sync_from_sap', [IncomingController::class, 'sync_from_sap'])->name('sync_from_sap');
    });

    Route::prefix('daily-production')->name('daily-production.')->group(function () {
        Route::get('/data', [DailyProductionController::class, 'data'])->name('data');
        Route::get('/dashboard-data', [DailyProductionController::class, 'dashboardData'])->name('dashboard-data');
        Route::get('/', [DailyProductionController::class, 'index'])->name('index');
        Route::get('/create', [DailyProductionController::class, 'create'])->name('create');
        Route::post('/', [DailyProductionController::class, 'store'])->name('store');
        Route::post('/truncate', [DailyProductionController::class, 'truncate'])->name('truncate');
        Route::get('/import', [DailyProductionController::class, 'import'])->name('import');
        Route::post('/import-excel', [DailyProductionController::class, 'importExcel'])->name('import-excel');
        Route::get('/export-this-month', [DailyProductionController::class, 'exportThisMonth'])->name('export-this-month');
        Route::get('/export-this-year', [DailyProductionController::class, 'exportThisYear'])->name('export-this-year');
        Route::get('/download-template', [DailyProductionController::class, 'downloadTemplate'])->name('download-template');
        Route::get('/{dailyProduction}', [DailyProductionController::class, 'show'])->name('show');
        Route::get('/{dailyProduction}/edit', [DailyProductionController::class, 'edit'])->name('edit');
        Route::put('/{dailyProduction}', [DailyProductionController::class, 'update'])->name('update');
        Route::delete('/{dailyProduction}', [DailyProductionController::class, 'destroy'])->name('destroy');
    });

    Route::resource('po-exclusions', PoExclusionController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/powitheta-schedule', [PowithetaScheduleController::class, 'edit'])->name('powitheta-schedule.edit');
        Route::put('/powitheta-schedule', [PowithetaScheduleController::class, 'update'])->name('powitheta-schedule.update');
    });

    Route::get('budget/data', [BudgetController::class, 'data'])->name('budget.data');
    Route::resource('budget', BudgetController::class);
    Route::post('budget/copy', [BudgetController::class, 'copy_budget'])->name('budget.copy_budget');

    Route::get('budget_type/data', [BudgetTypeController::class, 'data'])->name('budget_type.data');
    Route::resource('budget_type', BudgetTypeController::class);

    Route::get('history/data', [HistoryController::class, 'data'])->name('history.data');
    Route::resource('history', HistoryController::class);
    Route::post('history/generate-monthly', [HistoryController::class, 'generate_monthly'])->name('history.generate_monthly');

    Route::get('/test', [TestController::class, 'index'])->name('index');

    Route::get('/unit-summary-table', [SummaryController::class, 'showSummaryTable']);

    Route::get('/summary/export', [SummaryController::class, 'exportExcel'])->name('summary.export');

    Route::get('/summary/export-pdf', [SummaryController::class, 'exportPdf'])->name('summary.export.pdf');

    Route::prefix('production-plan')->name('production-plan.')->group(function () {
        Route::get('/data', [ProductionPlanController::class, 'data'])->name('data');
        Route::get('/export', [ProductionPlanController::class, 'export'])->name('export');
        Route::get('/{id}/edit-data', [ProductionPlanController::class, 'getForEdit'])->name('edit-data');
    });
    Route::resource('production-plan', ProductionPlanController::class);

    Route::prefix('export-center')->name('export-center.')->group(function () {
        Route::get('/', [ExportCenterController::class, 'index'])->name('index');
        Route::get('/download', [ExportCenterController::class, 'download'])->name('download');
    });
});
