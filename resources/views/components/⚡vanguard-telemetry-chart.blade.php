<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/**
 * Multi-line telemetry chart with 7D / 30D timeframe switch.
 *
 * `$timeframe` is `#[Modelable]` and bound via `wire:model="lineTimeframe"` on
 * the parent, keeping the parent snapshot in sync with the chart controls.
 */
new class extends Component
{
    #[Modelable]
    public string $timeframe = '7D';

    /** @return array{labels: array<int, string>, readiness: array<int, float>, risk: array<int, int>} */
    #[Computed]
    public function telemetry(): array
    {
        return app(VanguardDashboardData::class)->telemetry($this->timeframe);
    }

    public function setTimeframe(string $timeframe): void
    {
        if (! in_array($timeframe, ['7D', '30D'], true)) {
            return;
        }

        $this->timeframe = $timeframe;
    }
};
?>

@php
    $telemetry = $this->telemetry;
    $lw = 640; $lh = 200; $lPadL = 38; $lPadR = 12; $lPadT = 14; $lPadB = 26;
    $lPlotW = $lw - $lPadL - $lPadR;
    $lPlotH = $lh - $lPadT - $lPadB;
    $pointCount = count($telemetry['labels']);
    $xStep = $pointCount > 1 ? $lPlotW / ($pointCount - 1) : 0;
    $yFor = fn (float $value): float => $lPadT + $lPlotH - ($value / 100) * $lPlotH;
    $points = fn (array $values): string => collect($values)
        ->map(fn ($value, $index): string => ($lPadL + $index * $xStep).','.$yFor((float) $value))
        ->implode(' ');
    $baseline = $lPadT + $lPlotH;
@endphp

<div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs dark:border-slate-800 dark:bg-slate-900">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Telemetry Efficiency & Risk Index</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Real-time operational readiness vs. anomaly detection</p>
        </div>
        <div class="flex items-center gap-2">
            @foreach (['7D', '30D'] as $option)
                <button type="button" wire:click="setTimeframe('{{ $option }}')"
                        class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ $timeframe === $option ? 'bg-army-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">{{ $option }}</button>
            @endforeach
        </div>
    </div>
    <div class="relative h-56 w-full">
        <svg viewBox="0 0 {{ $lw }} {{ $lh }}" class="h-full w-full" role="img" aria-label="Line chart of readiness and risk index">
            <defs>
                <linearGradient id="readinessFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#556B2F" stop-opacity="0.22" />
                    <stop offset="100%" stop-color="#556B2F" stop-opacity="0" />
                </linearGradient>
            </defs>
            @foreach ([0, 25, 50, 75, 100] as $tick)
                @php $y = $yFor($tick); @endphp
                <line x1="{{ $lPadL }}" y1="{{ $y }}" x2="{{ $lw - $lPadR }}" y2="{{ $y }}" class="stroke-slate-200 dark:stroke-slate-800" stroke-width="1" />
                <text x="{{ $lPadL - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-slate-400 text-[10px]">{{ $tick }}</text>
            @endforeach
            <polygon points="{{ $lPadL }},{{ $baseline }} {{ $points($telemetry['readiness']) }} {{ $lPadL + ($pointCount - 1) * $xStep }},{{ $baseline }}" fill="url(#readinessFill)" />
            <polyline points="{{ $points($telemetry['readiness']) }}" fill="none" stroke="#556B2F" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            <polyline points="{{ $points($telemetry['risk']) }}" fill="none" stroke="#991B1B" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round" stroke-linejoin="round" />
            @foreach ($telemetry['readiness'] as $i => $value)
                <circle cx="{{ $lPadL + $i * $xStep }}" cy="{{ $yFor((float) $value) }}" r="3.5" fill="#556B2F">
                    <title>{{ $telemetry['labels'][$i] }} — Readiness: {{ $value }}%</title>
                </circle>
            @endforeach
            @foreach ($telemetry['risk'] as $i => $value)
                <circle cx="{{ $lPadL + $i * $xStep }}" cy="{{ $yFor((float) $value) }}" r="3" fill="#991B1B">
                    <title>{{ $telemetry['labels'][$i] }} — Risk: {{ $value }}</title>
                </circle>
            @endforeach
            @foreach ($telemetry['labels'] as $i => $label)
                <text x="{{ $lPadL + $i * $xStep }}" y="{{ $lh - 6 }}" text-anchor="middle" class="fill-slate-400 text-[10px]">{{ $label }}</text>
            @endforeach
        </svg>
    </div>
    <div class="mt-2 flex items-center justify-end gap-4 text-[11px] font-medium text-slate-600 dark:text-slate-300">
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-army-600"></span>Readiness Index</span>
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-crimson-700"></span>Risk Anomaly Score</span>
    </div>
</div>
