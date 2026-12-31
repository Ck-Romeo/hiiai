<?php

use App\Data\HiiAiDashboardData;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dedicated Livewire 4 full page for every sidebar menu other than AI Research.
 *
 * Each menu is registered with its own named route and defaults the `$menu` key,
 * so navigating any sidebar item mounts this page with the matching tabular
 * middle column while retaining the standard navbar / sidebar / copilot shell.
 */
new #[Layout('layouts::vanguard')] #[Title('HiiAI | Command Dashboard')] class extends Component
{
    public string $menu = 'Command Overview';
    public string $search = '';
    public bool $sidebarCollapsed = false;
    public bool $darkMode = false;
    public ?string $mobilePanel = null;
    public ?string $conversationId = null;
    public ?string $toast = null;
    public int $toastId = 0;

    public function mount(?string $menu = null, ?string $conversationId = null): void
    {
        $this->menu = $menu ?? 'Command Overview';
        $this->conversationId = $conversationId;
        $this->darkMode = (bool) session('vanguard_dark_mode', false);
    }

    #[On('vanguard:theme-toggled')]
    public function syncTheme(bool $dark): void
    {
        $this->darkMode = $dark;
    }

    #[On('vanguard:mobile-panel')]
    public function toggleMobilePanel(string $panel): void
    {
        $this->mobilePanel = $this->mobilePanel === $panel ? null : $panel;
    }

    public function closeMobilePanel(): void
    {
        $this->mobilePanel = null;
    }

    #[On('vanguard:inspect-operation')]
    public function inspectOperation(string $id, string $sector): void
    {
        $this->dispatch('vanguard:run-prompt', prompt: "Run tactical diagnostic on {$id} ({$sector})");
        $this->mobilePanel = 'right';
    }

    #[On('vanguard:toast')]
    public function showToast(string $message): void
    {
        $this->toast = $message;
        $this->toastId++;
    }

    public function dismissToast(): void
    {
        $this->toast = null;
    }

    /** Stream the active menu's tabular ledger as CSV. */
    public function exportBrief(): StreamedResponse
    {
        $table = app(HiiAiDashboardData::class)->menuTable($this->menu);

        return response()->streamDownload(function () use ($table): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [...$table['columns'], 'Status']);

            foreach ($table['rows'] as $row) {
                fputcsv($handle, [...$row['cells'], $row['status']]);
            }

            fclose($handle);
        }, 'hiiai-'.Str::slug($this->menu).'-brief.csv', ['Content-Type' => 'text/csv']);
    }
};
?>

<div class="flex h-screen w-screen flex-col overflow-hidden">
    {{-- 1. Shared top navbar --}}
    <livewire:vanguard-navbar wire:model.live.debounce.250ms="search" />

    {{-- Standard 3-column command shell --}}
    <div class="relative flex min-h-0 flex-1 overflow-hidden">
        <div wire:click="closeMobilePanel"
             class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-xs {{ $mobilePanel ? 'block' : 'hidden' }} lg:hidden"></div>

        {{-- 2. Left sidebar with all menus and DB-backed AI Interactions --}}
        <div class="fixed inset-y-0 left-0 z-40 flex h-full shrink-0 transition-all duration-200 lg:static lg:translate-x-0 {{ $sidebarCollapsed ? 'w-[72px]' : 'w-64' }} {{ $mobilePanel === 'left' ? 'translate-x-0' : '-translate-x-full' }}">
            <livewire:vanguard-sidebar wire:model="sidebarCollapsed" :active-menu="$menu" />
        </div>

        {{-- 3. Middle column: only tabular content --}}
        <main class="vanguard-scroll h-full min-w-0 flex-1 space-y-6 overflow-y-auto bg-slate-50/70 p-4 dark:bg-slate-950 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-md border border-army-600/20 bg-army-600/15 px-2 py-0.5 text-[10px] font-bold tracking-wider text-army-700 uppercase dark:bg-army-500/20 dark:text-army-300">Live Telemetry</span>
                        <span class="text-xs text-slate-400">• Updated just now</span>
                    </div>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">{{ $menu }}</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        <x-vanguard.icon name="calendar" class="text-army-600 dark:text-army-400" />
                        <span>Q4 2026 • Oct – Dec</span>
                    </div>
                    <button type="button" wire:click="exportBrief" class="flex items-center gap-2 rounded-xl bg-army-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-army-700">
                        <x-vanguard.icon name="download" /> <span>Export Brief</span>
                    </button>
                </div>
            </div>

            <livewire:vanguard-menu-table :menu="$menu" :search="$search" />
        </main>

        {{-- 4. Right copilot sidebar --}}
        <div class="fixed inset-y-0 right-0 z-40 flex h-full w-80 shrink-0 transition-transform duration-200 xl:static xl:w-88 {{ $mobilePanel === 'right' ? 'translate-x-0' : 'translate-x-full xl:translate-x-0' }}">
            <livewire:vanguard-copilot :conversation-id="$conversationId" />
        </div>
    </div>

    {{-- Toast notification --}}
    @if ($toast)
        <div wire:key="toast-{{ $toastId }}" x-data="{ show: true }" x-init="setTimeout(() => show = false, 2800)" x-show="show" x-transition
             class="pointer-events-none fixed bottom-5 left-1/2 z-50 flex -translate-x-1/2 flex-col gap-2">
            <div class="flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-900 px-4 py-2.5 text-xs font-medium text-white shadow-xl dark:bg-slate-800">
                <span class="size-2 rounded-full bg-army-500"></span><span>{{ $toast }}</span>
            </div>
        </div>
    @endif
</div>
