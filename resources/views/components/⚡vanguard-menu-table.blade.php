<?php

use App\Data\HiiAiDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Tabular middle-column content for a single sidebar menu page.
 *
 * TODO: Replace `HiiAiDashboardData::menuTable()` sample rows with a paginated
 *       Eloquent query scoped to the current team and operator clearance.
 *
 * Communication contract:
 * - `$search` is `#[Reactive]` so the navbar global search filters rows live.
 * - `vanguard:run-prompt` forwards contextual directives from Inspect to the copilot.
 */
new class extends Component
{
    #[Reactive]
    public string $search = '';

    public string $menu = 'Command Overview';

    /** @return array{title: string, description: string, columns: array<int, string>, rows: array<int, array{cells: array<int, string>, status: string, tone: string}>} */
    #[Computed]
    public function table(): array
    {
        return app(HiiAiDashboardData::class)->menuTable($this->menu);
    }

    /** @return array<int, array{cells: array<int, string>, status: string, tone: string}> */
    #[Computed]
    public function filteredRows(): array
    {
        $needle = strtolower(trim($this->search));

        if ($needle === '') {
            return $this->table['rows'];
        }

        return array_values(array_filter(
            $this->table['rows'],
            fn (array $row): bool => collect([...$row['cells'], $row['status']])
                ->contains(fn (string $cell): bool => str_contains(strtolower($cell), $needle)),
        ));
    }

    public function inspectRow(int $index): void
    {
        $row = $this->filteredRows[$index] ?? null;

        if (! is_array($row)) {
            return;
        }

        $reference = $row['cells'][0] ?? '';
        $this->dispatch('vanguard:run-prompt', prompt: "Run tactical diagnostic on {$reference} ({$this->menu})");
    }
};
?>

<div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $this->table['title'] }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $this->table['description'] }}</p>
        </div>
        <span class="self-start rounded-lg bg-army-600/10 px-2.5 py-1 text-[11px] font-semibold text-army-700 dark:bg-army-500/15 dark:text-army-400 sm:self-auto">
            {{ count($this->filteredRows) }} Records
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-bold tracking-wider text-slate-500 uppercase dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                    @foreach ($this->table['columns'] as $column)
                        <th class="px-4 py-3 {{ $loop->first ? 'pl-5' : '' }} {{ $loop->last ? 'pr-5' : '' }}">{{ $column }}</th>
                    @endforeach
                    <th class="px-4 py-3">Status</th>
                    <th class="py-3 pr-5 pl-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                @forelse ($this->filteredRows as $index => $row)
                    @php
                        $statusStyles = match ($row['tone']) {
                            'army' => 'bg-army-100 text-army-800 dark:bg-army-900/60 dark:text-army-300',
                            'crimson' => 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300',
                            default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
                        };
                        $dotStyles = match ($row['tone']) {
                            'army' => 'bg-army-600',
                            'crimson' => 'bg-crimson-700',
                            default => 'bg-slate-400',
                        };
                    @endphp
                    <tr wire:key="menu-row-{{ $index }}" class="transition hover:bg-slate-50/90 dark:hover:bg-slate-800/40">
                        @foreach ($row['cells'] as $cellIndex => $cell)
                            <td class="px-4 py-3.5 {{ $cellIndex === 0 ? 'pl-5 font-mono font-semibold text-slate-800 dark:text-slate-200' : 'text-slate-600 dark:text-slate-300' }}">{{ $cell }}</td>
                        @endforeach
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusStyles }}">
                                <span class="size-1.5 rounded-full {{ $dotStyles }}"></span>{{ $row['status'] }}
                            </span>
                        </td>
                        <td class="py-3.5 pr-5 pl-4 text-right">
                            <button type="button" wire:click="inspectRow({{ $index }})"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold text-army-700 transition hover:bg-army-50 dark:text-army-400 dark:hover:bg-slate-800">Inspect</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($this->table['columns']) + 2 }}" class="py-8 text-center text-slate-400">No matching records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
