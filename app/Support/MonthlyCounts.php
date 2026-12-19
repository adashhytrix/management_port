<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class MonthlyCounts
{
    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    public function for(Builder $query, ?string $timezone = null): array
    {
        $storageTimezone = config('app.timezone');
        $firstMonth = CarbonImmutable::now($timezone ?? $storageTimezone)->startOfMonth()->subMonths(5);
        $labels = [];
        $expressions = [];
        $bindings = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $firstMonth->addMonths($i);
            $labels[] = $month->format('M Y');
            $expressions[] = "COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS month_{$i}";
            $bindings[] = $month->setTimezone($storageTimezone)->toDateTimeString();
            $bindings[] = $month->addMonth()->setTimezone($storageTimezone)->toDateTimeString();
        }

        $row = (clone $query)->toBase()->selectRaw(implode(', ', $expressions), $bindings)->first();
        $values = [];
        for ($i = 0; $i < 6; $i++) {
            $values[] = (int) $row->{"month_{$i}"};
        }

        return ['labels' => $labels, 'values' => $values];
    }
}
