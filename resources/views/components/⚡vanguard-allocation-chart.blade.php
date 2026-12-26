<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Doughnut / pie chart: division resource allocation with custom legend.
 *
 * TODO: Aggregate allocation percentages from the budget table.
 */
new class extends Component
{
    /** @return array<int, array{label: string, percent: int, color: string}> */
    #[Computed]
    public function segments(): array
    {
        return app(VanguardDashboardData::class)->allocation();
    }
};
?>

@php
    $radius = 70;
    $circumference = 2 * M_PI * $radius;
    $dashOffset = 0;
@endphp

<div class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
    <div class="mb-4 flex items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Division Resource Allocation</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Segmented budget distribution</p>
        </div>
        <span class="rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ count($this->segments) }} Segments</span>
    </div>
    <div class="relative flex h-52 w-full items-center justify-center">
        <svg viewBox="0 0 200 200" class="h-52 w-52" role="img" aria-label="Doughnut chart of division resource allocation">
            <circle cx="100" cy="100" r="{{ $radius }}" fill="none" class="stroke-slate-100 dark:stroke-slate-800" stroke-width="26" />
            @foreach ($this->segments as $segment)
                @php $dash = ($segment['percent'] / 100) * $circumference; @endphp
                <circle cx="100" cy="100" r="{{ $radius }}" fill="none" stroke="{{ $segment['color'] }}" stroke-width="26"
                        stroke-dasharray="{{ max(0, $dash - 3) }} {{ $circumference - $dash + 3 }}"
                        stroke-dashoffset="{{ -$dashOffset }}" transform="rotate(-90 100 100)">
                    <title>{{ $segment['label'] }}: {{ $segment['percent'] }}%</title>
                </circle>
                @php $dashOffset += $dash; @endphp
            @endforeach
            <text x="100" y="96" text-anchor="middle" class="fill-slate-900 text-[22px] font-bold dark:fill-white">100%</text>
            <text x="100" y="114" text-anchor="middle" class="fill-slate-400 text-[10px]">Allocated</text>
        </svg>
    </div>
    {{-- Custom segment legend --}}
    <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
        @foreach ($this->segments as $segment)
            <div class="flex items-center justify-between">
                <span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                    <span class="size-2 rounded-full" style="background-color: {{ $segment['color'] }}"></span>{{ $segment['label'] }}
                </span>
                <span class="font-bold text-slate-800 dark:text-slate-100">{{ $segment['percent'] }}%</span>
            </div>
        @endforeach
    </div>
</div>
