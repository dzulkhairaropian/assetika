<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final readonly class AcquisitionTimeline
{
    public Collection $years;

    public string $selectedYear;

    public array $chart;

    public function __construct(iterable $assets, int $requestedYear, callable $cost)
    {
        $spend = [];
        foreach ($assets as $asset) {
            $date = $asset->purchase_date;
            if (! $date) {
                continue;
            }
            $spend[$date->year] ??= array_fill(0, 12, 0.0);
            $spend[$date->year][$date->month - 1] += $cost($asset);
        }

        if (! $spend) {
            $spend[now()->year] = array_fill(0, 12, 0.0);
        }

        $this->years = collect(array_keys($spend))->sortDesc()->values();
        $year = isset($spend[$requestedYear]) ? $requestedYear : $this->years->first();
        $this->selectedYear = (string) $year;
        $this->chart = [
            'labels' => array_map(fn ($month) => Carbon::create($year, $month, 1)->format('M'), range(1, 12)),
            'data' => $spend[$year],
        ];
    }
}
