<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Top KPI summary strip.
 *
 * TODO: Back `$this->kpis` with cached Eloquent aggregates for the active team.
 */
new class extends Component
{
    /** @return array<int, array{label: string, value: string, delta: string, note: string, tone: string, icon: string}> */
    #[Computed]
    public function kpis(): array
    {
        return app(VanguardDashboardData::class)->kpis();
    }
};
?>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($this->kpis as $kpi)
        @php $isArmy = $kpi['tone'] === 'army'; @endphp
        <div wire:key="kpi-{{ $kpi['label'] }}" class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs transition dark:border-slate-800 dark:bg-slate-900 {{ $isArmy ? 'hover:border-army-600/40' : 'hover:border-crimson-700/40' }}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $kpi['label'] }}</span>
                <div class="flex size-8 items-center justify-center rounded-xl {{ $isArmy ? 'bg-army-50 text-army-600 dark:bg-army-900/40 dark:text-army-400' : 'bg-crimson-50 text-crimson-800 dark:bg-crimson-950/60 dark:text-crimson-400' }}">
                    <x-vanguard.icon name="{{ $kpi['icon'] }}" />
                </div>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $kpi['value'] }}</h2>
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $isArmy ? 'bg-army-50 text-army-600 dark:bg-army-900/40 dark:text-army-400' : 'bg-crimson-50 text-crimson-800 dark:bg-crimson-950/60 dark:text-crimson-400' }}">{{ $kpi['delta'] }}</span>
            </div>
            <p class="mt-1.5 text-[11px] text-slate-400">{{ $kpi['note'] }}</p>
        </div>
    @endforeach
</div>
