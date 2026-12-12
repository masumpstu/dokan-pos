<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/** Date range from ?period=today|week|month|year|all or ?from=&to= */
class Period
{
    public const LABELS = ['today' => 'আজ', 'yesterday' => 'গতকাল', 'week' => 'এই সপ্তাহ', 'month' => 'এই মাস', 'last_month' => 'গত মাস', 'year' => 'এই বছর', 'all' => 'সব সময়'];

    public static function range(Request $request, string $default = 'month'): array
    {
        if ($request->filled('from') || $request->filled('to')) {
            $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : Carbon::create(2000);
            $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

            return [$from, $to];
        }

        return static::of($request->input('period', $default));
    }

    public static function of(string $p): array
    {
        $now = now();

        return match ($p) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(Carbon::SATURDAY), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'all' => [Carbon::create(2000), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };
    }
}
