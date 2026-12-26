<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Table View I — active deployment & transaction ledger.
 *
 * Communication contract:
 * - `$search` is `#[Reactive]`, passed as `:search="$search"` from the parent so
 *   global navbar searches filter this table in real time.
 * - `vanguard:inspect-operation` asks the parent shell to open the copilot and
 *   forward a contextual diagnostic directive.
 */
new class extends Component
{
    #[Reactive]
    public string $search = '';

    public string $filter = 'ALL';

    /** @return array<int, array{id: string, sector: string, lead: string, type: string, amount: string, status: string}> */
    #[Computed]
    public function operations(): array
    {
        $needle = strtolower(trim($this->search));

        return array_values(array_filter(
            app(VanguardDashboardData::class)->operations(),
            function (array $row) use ($needle): bool {
                $matchesStatus = $this->filter === 'ALL' || $row['status'] === $this->filter;
                $matchesSearch = $needle === '' || collect($row)
                    ->except('status')
                    ->contains(fn ($value): bool => str_contains(strtolower((string) $value), $needle));

                return $matchesStatus && $matchesSearch;
            },
        ));
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
    }

    public function inspectOperation(string $operationId, string $sector): void
    {
        $this->dispatch('vanguard:inspect-operation', id: $operationId, sector: $sector);
    }
};
?>

<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Table View I — Active Deployment & Transaction Ledger</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Detailed status log with lead commanders and priority flags</p>
        </div>
        <div class="flex items-center gap-1.5 self-start rounded-xl bg-slate-100 p-1 dark:bg-slate-800 sm:self-auto">
            @foreach (['ALL' => 'All', 'Active' => 'Active', 'Critical' => 'Critical', 'Completed' => 'Completed'] as $value => $label)
                <button type="button" wire:click="setFilter('{{ $value }}')"
                        class="rounded-lg px-3 py-1 text-xs transition {{ $filter === $value ? 'bg-white font-semibold text-slate-900 shadow-2xs dark:bg-slate-700 dark:text-white' : 'font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                    <th class="py-3 pr-4 pl-5">Operation ID</th>
                    <th class="px-4 py-3">Sector / Lead</th>
                    <th class="px-4 py-3">Classification</th>
                    <th class="px-4 py-3">Allocation</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="py-3 pr-5 pl-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                @forelse ($this->operations as $operation)
                    @php
                        $statusStyles = match ($operation['status']) {
                            'Active' => 'bg-army-100 text-army-800 dark:bg-army-900/60 dark:text-army-300',
                            'Critical' => 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                        };
                        $dotStyles = match ($operation['status']) {
                            'Active' => 'bg-army-600',
                            'Critical' => 'bg-crimson-700 animate-pulse',
                            default => 'bg-slate-400',
                        };
                    @endphp
                    <tr wire:key="operation-{{ $operation['id'] }}" class="transition hover:bg-slate-50/90 dark:hover:bg-slate-800/40">
                        <td class="py-3.5 pr-4 pl-5 font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $operation['id'] }}</td>
                        <td class="px-4 py-3.5">
                            <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $operation['sector'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $operation['lead'] }}</p>
                        </td>
                        <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300">{{ $operation['type'] }}</td>
                        <td class="px-4 py-3.5 font-semibold text-slate-800 dark:text-slate-200">{{ $operation['amount'] }}</td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusStyles }}">
                                <span class="size-1.5 rounded-full {{ $dotStyles }}"></span>{{ $operation['status'] }}
                            </span>
                        </td>
                        <td class="py-3.5 pr-5 pl-4 text-right">
                            <button type="button" wire:click="inspectOperation('{{ $operation['id'] }}', '{{ $operation['sector'] }}')"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold text-army-700 transition hover:bg-army-50 dark:text-army-400 dark:hover:bg-slate-800">Inspect</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">No matching operational records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
