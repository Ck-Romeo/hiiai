<?php

use App\Data\HiiAiConversationData;
use App\Data\HiiAiDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Fixed, collapsible left sidebar for the command shell.
 *
 * Communication contract:
 * - `$collapsed` is `#[Modelable]`, bound with `wire:model="sidebarCollapsed"`.
 * - `$activeMenu` is `#[Reactive]` so navigation highlights the active page.
 * - AI Interactions are read directly from `agent_conversations` and link to
 *   their saved conversation so operators can continue a previous session.
 */
new class extends Component
{
    #[Modelable]
    public bool $collapsed = false;

    #[Reactive]
    public string $activeMenu = 'Command Overview';

    /** @var array<int, array{id: string, title: string, time: string}> */
    public array $conversations = [];

    public function mount(): void
    {
        $this->conversations = app(HiiAiConversationData::class)->conversations();
    }

    /** @return array<int, array{label: string, items: array<int, array<string, mixed>>}> */
    #[Computed]
    public function menuGroups(): array
    {
        return app(HiiAiDashboardData::class)->menuGroups();
    }

    public function toggleSidebar(): void
    {
        $this->collapsed = ! $this->collapsed;
    }

    #[On('conversation-saved')]
    public function refreshConversations(?string $conversationId = null): void
    {
        $this->conversations = app(HiiAiConversationData::class)->conversations();
    }
};
?>

<aside class="vanguard-scroll flex h-full w-full flex-col border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    {{-- App name at top + show/hide menu button on its right --}}
    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-100 px-4 dark:border-slate-800/80 {{ $collapsed ? 'justify-center px-2' : '' }}">
        @unless ($collapsed)
            <div class="flex min-w-0 items-center gap-2.5 overflow-hidden">
                <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-army-600 to-army-800 text-white shadow-sm">
                    <x-vanguard.icon name="shield-check" />
                </div>
                <div class="truncate">
                    <span class="block leading-none text-sm font-bold tracking-tight text-slate-900 dark:text-white">HiiAI</span>
                    <span class="text-[10px] font-semibold tracking-widest text-crimson-800 uppercase dark:text-crimson-400">Command OS</span>
                </div>
            </div>
        @endunless

        <button type="button" wire:click="toggleSidebar" class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-army-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white" title="Show or Hide Menu" aria-label="Collapse sidebar">
            <x-vanguard.icon name="{{ $collapsed ? 'panel-left-open' : 'panel-left-close' }}" />
        </button>
    </div>

    {{-- Menu title below the app name --}}
    @unless ($collapsed)
        <div class="shrink-0 px-4 pt-4 pb-2">
            <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase dark:text-slate-500">Menus</p>
        </div>
    @endunless

    {{-- Scrollable menu list below the menu title --}}
    <nav class="vanguard-scroll flex-1 space-y-1 overflow-y-auto px-3 pb-4">
        @foreach ($this->menuGroups as $groupIndex => $group)
            @if ($groupIndex > 0 && ! $collapsed)
                <div class="px-2 pt-3 pb-1">
                    <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase dark:text-slate-500">{{ $group['label'] }}</p>
                </div>
            @endif

            @foreach ($group['items'] as $item)
                @php
                    $isActive = $activeMenu === $item['key'];
                    $iconTone = $isActive
                        ? 'text-white'
                        : (($item['tone'] ?? '') === 'crimson' ? 'text-crimson-700 dark:text-crimson-400' : 'text-army-600 dark:text-army-400');
                @endphp
                <a href="{{ route(app(HiiAiDashboardData::class)->routeForMenu($item['key'])) }}" wire:navigate wire:key="menu-{{ $item['key'] }}"
                   title="{{ $item['label'] }}"
                   class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-xs transition {{ $collapsed ? 'justify-center px-0' : '' }} {{ $isActive ? 'bg-army-600 font-semibold text-white shadow-xs' : 'font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <x-vanguard.icon name="{{ $item['icon'] }}" class="size-4 shrink-0 {{ $iconTone }}" />
                    @unless ($collapsed)
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if (isset($item['badge']))
                            <span class="ml-auto rounded-md px-1.5 py-0.5 text-[10px] font-bold {{ ($item['tone'] ?? '') === 'crimson' ? 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300' : 'bg-army-100 text-army-700 dark:bg-army-900/60 dark:text-army-300' }}">{{ $item['badge'] }}</span>
                        @endif
                    @endunless
                </a>
            @endforeach
        @endforeach

        {{-- AI Interactions loaded directly from agent_conversations --}}
        @unless ($collapsed)
            <div class="space-y-1.5 pt-4">
                <p class="px-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">AI Interactions</p>
                @forelse ($conversations as $conversation)
                    <a href="{{ route('ai-research.conversation', ['conversationId' => $conversation['id']]) }}" wire:navigate wire:key="conversation-{{ $conversation['id'] }}"
                       class="group flex w-full items-center justify-between rounded-xl border border-slate-200/80 bg-white px-3 py-2 text-left text-xs text-slate-600 transition hover:border-army-600/30 hover:bg-army-50 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-300 dark:hover:bg-slate-800">
                        <span class="truncate">{{ $conversation['title'] }}</span>
                        <x-vanguard.icon name="arrow-up-right" class="size-3.5 shrink-0 text-slate-400 transition group-hover:text-army-600" />
                    </a>
                @empty
                    <p class="px-1 text-[11px] text-slate-400">No saved AI interactions yet.</p>
                @endforelse
            </div>
        @endunless
    </nav>

    {{-- Compact system readiness footer --}}
    @unless ($collapsed)
        <div class="m-3 shrink-0 rounded-xl border border-slate-200/70 bg-slate-100/90 p-3 dark:border-slate-700/60 dark:bg-slate-800/70">
            <div class="mb-1 flex items-center justify-between text-[11px] font-semibold">
                <span class="text-slate-600 dark:text-slate-300">System Readiness</span>
                <span class="text-army-600 dark:text-army-400">98.4%</span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                <div class="h-full rounded-full bg-gradient-to-r from-army-600 to-crimson-800" style="width: 98.4%"></div>
            </div>
        </div>
    @endunless
</aside>
