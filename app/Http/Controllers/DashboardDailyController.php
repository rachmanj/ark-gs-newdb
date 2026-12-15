<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\DashboardAggregationCache;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DashboardDailyController extends Controller
{
    public function index()
    {
        $dashboardLoadError = null;

        try {
            $payload = Cache::remember(
                DashboardAggregationCache::KEY_DAILY,
                3600,
                function () {
                    return $this->buildDailyDashboardPayload();
                }
            );
        } catch (Throwable $e) {
            Log::channel('dashboard')->error('Daily dashboard aggregation failed', [
                'exception' => $e,
            ]);
            $dashboardLoadError = 'Daily dashboard data could not be loaded. Please try again later or contact support.';
            $payload = $this->emptyDailyDashboardPayload();
        }

        return view('dashboard.daily.index', array_merge($payload, [
            'dashboardLoadError' => $dashboardLoadError,
        ]));
    }

    public function getDailyData()
    {
        return Cache::remember(
            DashboardAggregationCache::KEY_DAILY,
            3600,
            function () {
                return $this->buildDailyDashboardPayload();
            }
        );
    }

    private function buildDailyDashboardPayload(): array
    {
        $showCapex = DB::table('powithetas')->where('budget_type', 'CPX')->exists()
            || Budget::where('budget_type_id', 8)->whereYear('date', now()->year)->exists();

        $capex_daily = app(CapexController::class)->capex_daily();
        $reguler_daily = app(CapexController::class)->reguler_daily();
        $grpo_daily = app(GrpoIndexController::class)->index();
        $npi_daily = app(NpiController::class)->index();

        $dailyProduction = null;
        try {
            $dailyProductionController = new DailyProductionController();
            $dailyProductionResponse = $dailyProductionController->dashboardData(new Request());
            $dailyProduction = json_decode($dailyProductionResponse->getContent(), true);
        } catch (Throwable $e) {
            Log::channel('dashboard')->warning('Daily production dashboard data skipped', [
                'exception' => $e,
            ]);
        }

        return [
            'report_date' => Carbon::now()->format('d-M-Y'),
            'show_capex' => $showCapex,
            'capex_daily' => $capex_daily,
            'reguler_daily' => $reguler_daily,
            'grpo_daily' => $grpo_daily,
            'npi_daily' => $npi_daily,
            'daily_production' => $dailyProduction,
        ];
    }

    private function emptyDailyDashboardPayload(): array
    {
        return [
            'report_date' => Carbon::now()->format('d-M-Y'),
            'show_capex' => false,
            'capex_daily' => [
                'capex' => [],
                'budget_total' => 0,
                'sent_total' => 0,
                'percentage' => 0,
            ],
            'reguler_daily' => [
                'reguler' => [],
                'budget_total' => 0,
                'sent_total' => 0,
                'percentage' => 0,
            ],
            'grpo_daily' => [
                'grpo_daily' => [],
                'total_grpo_amount' => 0,
                'total_po_sent_amount' => 0,
                'total_percentage' => 0,
            ],
            'npi_daily' => [
                'npi' => [],
                'total_incoming_qty' => 0,
                'total_outgoing_qty' => 0,
                'total_percentage' => 0,
            ],
            'daily_production' => null,
        ];
    }
}