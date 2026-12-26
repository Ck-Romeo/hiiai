<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Grouped bar chart: monthly revenue vs tactical expenditure vs reserve.
 *
 * Chart geometry is computed server-side into inline SVG, so no JavaScript chart
 * library is required. TODO: Source `$this->chart` from monthly ledger aggregates.
 */
new class extends Component
{
    /** @return array{labels: array<int, string>, series: array<int, array{label: string, color: string, values: array<int, int>}>} */
    #[Computed]
    public function chart(): array
    {
        return app(VanguardDashboardData::class)->barChart();
    }
};
?>

@php
    $bar = $this->chart;
    $barMax = max(array_map(fn (array $series): int => max($series['values']), $bar['series']));
    $barW = 520; $barH = 220; $padL = 44; $padR = 8; $padT = 10; $padB = 28;
    $plotW = $barW - $padL - $padR;
    $plotH = $barH - $padT - $padB;
    $groupW = $plotW / count($bar['labels']);
    $slotW = $groupW / count($bar['series']);
@endphp

<div class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Revenue vs. Tactical Expenditure</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Segmented monthly comparison across sectors</p>
        </div>
        <div class="flex items-center gap-3 text-xs font-medium">
            @foreach ($bar['series'] as $series)
                <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <span class="size-2.5 rounded-xs" style="background-color: {{ $series['color'] }}"></span>{{ $series['label'] }}
                </span>
            @endforeach
        </div>
    </div>
    <div class="relative h-64 w-full">
        <svg viewBox="0 0 {{ $barW }} {{ $barH }}" class="h-full w-full" role="img" aria-label="Grouped bar chart of revenue, expenditure and reserve">
            @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                @php $y = $padT + $plotH * (1 - $tick); @endphp
                <line x1="{{ $padL }}" y1="{{ $y }}" x2="{{ $barW - $padR }}" y2="{{ $y }}" class="stroke-slate-200 dark:stroke-slate-800" stroke-width="1" />
                <text x="{{ $padL - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-slate-400 text-[10px]">${{ round($barMax * $tick) }}k</text>
            @endforeach
            @foreach ($bar['labels'] as $i => $label)
                @foreach ($bar['series'] as $s => $series)
                    @php
                        $value = $series['values'][$i];
                        $height = ($value / $barMax) * $plotH;
                        $width = $slotW * 0.66;
                        $x = $padL + $i * $groupW + $s * $slotW + ($slotW - $width) / 2;
                        $y = $padT + $plotH - $height;
                    @endphp
                    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $width }}" height="{{ $height }}" rx="4" fill="{{ $series['color'] }}">
                        <title>{{ $label }} — {{ $series['label'] }}: ${{ $value }}k</title>
                    </rect>
                @endforeach
                <text x="{{ $padL + $i * $groupW + $groupW / 2 }}" y="{{ $barH - 6 }}" text-anchor="middle" class="fill-slate-400 text-[10px]">{{ $label }}</text>
            @endforeach
        </svg>
    </div>
</div>
