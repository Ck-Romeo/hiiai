<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Table View II — compact regional unit readiness matrix with capacity bars.
 *
 * TODO: Query unit readiness snapshots keyed by the current team.
 */
new class extends Component
{
    /** @return array<int, array{name: string, color: string, personnel: int, supply: int, risk: string, riskTone: string, efficiency: string}> */
    #[Computed]
    public function units(): array
    {
        return app(VanguardDashboardData::class)->readinessMatrix();
    }
};
?>

<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex items-center justify-between border-b border-slate-200 p-5 dark:border-slate-800">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Table View II — Regional Unit Readiness Matrix</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Compact comparative KPI matrix with capacity telemetry</p>
        </div>
        <span class="text-xs font-semibold text-army-600 dark:text-army-400">{{ count($this->units) }} Divisions Tracked</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-slate-200 text-[11px] font-semibold text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    <th class="py-3 pr-4 pl-5">Division Unit</th>
                    <th class="px-4 py-3">Personnel</th>
                    <th class="px-4 py-3">Supply Integrity</th>
                    <th class="px-4 py-3">Risk Exposure</th>
                    <th class="py-3 pr-5 pl-4 text-right">Efficiency Score</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs dark:divide-slate-800/70">
                @foreach ($this->units as $unit)
                    @php
                        $riskStyles = match ($unit['riskTone']) {
                            'army' => 'bg-army-100 text-army-800 dark:bg-army-900/50 dark:text-army-300',
                            'crimson' => 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300',
                            default => 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
                        };
                        $barColor = $unit['riskTone'] === 'crimson' ? 'bg-crimson-800' : 'bg-army-600';
                        $efficiencyColor = $unit['riskTone'] === 'crimson' ? 'text-crimson-800 dark:text-crimson-400' : 'text-army-700 dark:text-army-400';
                    @endphp
                    <tr wire:key="unit-{{ $unit['name'] }}" class="odd:bg-slate-50/50 transition hover:bg-army-50/40 dark:odd:bg-slate-800/20 dark:hover:bg-slate-800/50">
                        <td class="py-3.5 pr-4 pl-5 font-semibold text-slate-800 dark:text-slate-100">
                            <span class="flex items-center gap-2.5">
                                <span class="size-2.5 rounded-xs" style="background-color: {{ $unit['color'] }}"></span>{{ $unit['name'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $unit['personnel'] }} Active</td>
                        <td class="w-48 px-4 py-3.5">
                            <div class="flex items-center gap-2">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $unit['supply'] }}%"></div>
                                </div>
                                <span class="text-[11px] font-semibold">{{ $unit['supply'] }}%</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5"><span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $riskStyles }}">{{ $unit['risk'] }}</span></td>
                        <td class="py-3.5 pr-5 pl-4 text-right font-bold {{ $efficiencyColor }}">{{ $unit['efficiency'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
