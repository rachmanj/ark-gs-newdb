<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardAggregationCache
{
    public const KEY_YEARLY_THIS_YEAR = 'dashboard_yearly_this_year';

    public const KEY_DAILY = 'dashboard_daily_aggregates';

    public static function monthlyKey(string $date): string
    {
        $normalized = self::normalizeMonthKey($date);

        return 'dashboard_monthly_'.$normalized;
    }

    public static function yearlyHistoryKey($year): string
    {
        return 'dashboard_yearly_history_'.(int) $year;
    }

    public static function normalizeMonthKey(string $date): string
    {
        if (preg_match('/^\d{4}-\d{2}$/', $date)) {
            return $date;
        }

        return Carbon::parse($date)->format('Y-m');
    }

    public static function ttlForYear(int $year): int
    {
        return $year < (int) now()->year ? 60 * 60 * 24 * 7 : 3600;
    }

    public static function ttlForMonth(int $year, int $month): int
    {
        $now = now();
        if ($year < (int) $now->year || ($year === (int) $now->year && $month < (int) $now->month)) {
            return 60 * 60 * 24 * 7;
        }

        return 3600;
    }

    public static function forgetDaily(): void
    {
        Cache::forget(self::KEY_DAILY);
    }

    public static function forgetYearlyLive(): void
    {
        Cache::forget(self::KEY_YEARLY_THIS_YEAR);
    }

    public static function forgetMonthly(string $date): void
    {
        Cache::forget(self::monthlyKey($date));
    }

    public static function forgetYearlyHistory($year): void
    {
        Cache::forget(self::yearlyHistoryKey($year));
    }

    public static function forgetDashboardData(): void
    {
        self::forgetDaily();
        self::forgetYearlyLive();
        self::forgetMonthly(now()->format('Y-m'));
    }
}