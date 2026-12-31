<?php

use App\Data\HiiAiConversationData;
use App\Data\HiiAiDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Dedicated AI Research left sidebar.
 *
 * Mirrors the command shell's app name header and System Readiness footer,
 * replaces the fixed menu list with a single collapsible "App Menu", and loads
 * "AI Interactions" directly from `agent_conversations`.
 */
new class extends Component
{
    #[Modelable]
    public bool $collapsed = false;

    #[Reactive]
    public ?string $activeConversationId = null;

    public bool $appMenuOpen = false;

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

    public function toggleAppMenu(): void
    {
        if ($this->collapsed) {
            $this->collapsed = false;
            $this->appMenuOpen = true;

            return;
        }

        $this->appMenuOpen = ! $this->appMenuOpen;
    }

    #[On('conversation-saved')]
    #[On('ai-research:documents-updated')]
    public function refreshConversations(): void
    {
        $this->conversations = app(HiiAiConversationData::class)->conversations();
    }
};
?>

<aside class="vanguard-scroll flex h-full w-full flex-col border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    {{-- App name at top + show/hide menu button on its right (unchanged from command shell) --}}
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

    <nav class="vanguard-scroll flex-1 space-y-2 overflow-y-auto px-3 py-4">
        {{-- Single collapsible App Menu containing all main menus --}}
        <div class="overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-800/40">
            <button type="button" wire:click="toggleAppMenu"
                    class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-left text-[10px] font-bold tracking-widest text-slate-500 uppercase transition hover:text-army-700 dark:text-slate-400 dark:hover:text-army-400"
                    aria-label="Toggle App Menu">
                <span class="flex items-center gap-2">
                    <x-vanguard.icon name="layout-dashboard" class="size-3.5 text-army-600 dark:text-army-400" />
                    @unless ($collapsed)
                        <span>App Menu</span>
                    @endunless
                </span>
                <x-vanguard.icon name="{{ $appMenuOpen && ! $collapsed ? 'chevron-up' : 'chevron-down' }}" class="size-3.5" />
            </button>

            @if ($appMenuOpen)
                <div class="space-y-1 border-t border-slate-200/80 px-1.5 pt-1.5 pb-2 dark:border-slate-800">
                    @foreach ($this->menuGroups as $group)
                        @foreach ($group['items'] as $item)
                            <a href="{{ route(app(HiiAiDashboardData::class)->routeForMenu($item['key'])) }}" wire:navigate wire:key="app-menu-{{ $item['key'] }}"
                               title="{{ $item['label'] }}"
                               class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium transition hover:bg-army-50 hover:text-army-700 dark:text-slate-300 dark:hover:bg-slate-700 {{ $collapsed ? 'justify-center' : '' }} {{ $item['key'] === 'AI Research' ? 'bg-army-600/10 font-semibold text-army-700 dark:bg-army-500/15 dark:text-army-300' : 'text-slate-600 dark:text-slate-300' }}">
                                <x-vanguard.icon name="{{ $item['icon'] }}" class="size-4 shrink-0 {{ ($item['tone'] ?? '') === 'crimson' ? 'text-crimson-700 dark:text-crimson-400' : 'text-army-600 dark:text-army-400' }}" />
                                @unless ($collapsed)
                                    <span class="truncate">{{ $item['label'] }}</span>
                                @endunless
                            </a>
                        @endforeach
                    @endforeach
                </div>
            @endif
        </div>

        {{-- AI Interactions chat history straight from the database --}}
        @unless ($collapsed)
            <div class="space-y-1.5 pt-2">
                <div class="flex items-center justify-between px-1">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">AI Interactions</p>
                    <a href="{{ route('ai-research') }}" wire:navigate class="flex items-center gap-1 text-[10px] font-semibold text-army-600 hover:underline dark:text-army-400">
                        <x-vanguard.icon name="plus" class="size-3" /> New
                    </a>
                </div>

                @forelse ($conversations as $conversation)
                    @php $isActive = $activeConversationId === $conversation['id']; @endphp
                    <a href="{{ route('ai-research.conversation', ['conversationId' => $conversation['id']]) }}" wire:navigate wire:key="ai-interaction-{{ $conversation['id'] }}"
                       class="group flex w-full items-start justify-between gap-2 rounded-xl border px-3 py-2 text-left transition {{ $isActive ? 'border-army-600/40 bg-army-50 dark:border-army-500/40 dark:bg-army-900/20' : 'border-slate-200/80 bg-white hover:border-army-600/30 hover:bg-army-50/60 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800' }}">
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-medium {{ $isActive ? 'text-army-800 dark:text-army-300' : 'text-slate-700 dark:text-slate-200' }}">{{ $conversation['title'] }}</span>
                            <span class="text-[10px] text-slate-400">{{ $conversation['time'] }}</span>
                        </span>
                        <x-vanguard.icon name="arrow-up-right" class="mt-0.5 size-3.5 shrink-0 text-slate-400 transition group-hover:text-army-600" />
                    </a>
                @empty
                    <p class="px-1 text-[11px] text-slate-400">No saved AI interactions yet.</p>
                @endforelse
            </div>
        @endunless
    </nav>

    {{-- Compact system readiness footer (unchanged from command shell) --}}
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
