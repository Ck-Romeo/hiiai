<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Fixed, collapsible left sidebar.
 *
 * Communication contract:
 * - `$collapsed` is `#[Modelable]`, bound with `wire:model="sidebarCollapsed"` on
 *   the parent so show/hide updates stay in sync both ways.
 * - `$activeMenu` is `#[Reactive]` so parent navigation changes highlight the item.
 * - `vanguard:menu-selected` informs the parent to update the main header title.
 */
new class extends Component
{
    #[Modelable]
    public bool $collapsed = false;
    public array $conversations = [];

    #[Reactive]
    public string $activeMenu = 'Command Overview';

    public function mount(): void
    {
       
        $this->agentConversations();

        
    }
    /** @return array<int, array{label: string, items: array<int, array<string, mixed>>}> */
    #[Computed]
    public function menuGroups(): array
    {
        return app(VanguardDashboardData::class)->menuGroups();
    }

    public function toggleSidebar(): void
    {
        $this->collapsed = ! $this->collapsed;
    }

    public function selectMenu(string $key): void
    {
        // Reactive props are owned by the parent; notify it to update activeMenu.
        // TODO: Route to a dedicated Livewire page/component per menu key.
        $this->dispatch('vanguard:menu-selected', key: $key);
    }

    /** @return array<int, string> */
    #[On('conversation-saved')]
    public function agentConversations(?string $conversationId=null): void
    {
        if($conversationId){
            $this->activeConversation = $conversationId;
        }
       $this->conversations = DB::table('agent_conversations')
            ->latest('updated_at')
            ->limit(20)
            ->get()
            ->map(
                fn($converation) =>[
                    'id'=>$converation->id,
                    'title'=>Str::limit($converation->title ?: 'New Conversation',34),
                ])->all(); 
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
        <a href="{{ route('dashboard') }}" 
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-xs transition font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    <span>Dashboard</span>
                    <x-vanguard.icon name="arrow-up-right" class="size-3.5 text-slate-400 transition group-hover:text-army-600" />
                </a>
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
                <button type="button" wire:click="selectMenu('{{ $item['key'] }}')" wire:key="menu-{{ $item['key'] }}"
                        title="{{ $item['label'] }}"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-xs transition {{ $collapsed ? 'justify-center px-0' : '' }} {{ $isActive ? 'bg-army-600 font-semibold text-white shadow-xs' : 'font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <x-vanguard.icon name="{{ $item['icon'] }}" class="size-4 shrink-0 {{ $iconTone }}" />
                    @unless ($collapsed)
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if (isset($item['badge']))
                            <span class="ml-auto rounded-md px-1.5 py-0.5 text-[10px] font-bold {{ ($item['tone'] ?? '') === 'crimson' ? 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300' : 'bg-army-100 text-army-700 dark:bg-army-900/60 dark:text-army-300' }}">{{ $item['badge'] }}</span>
                        @endif
                    @endunless
                </button>
            @endforeach
        @endforeach

        {{-- Quick prompt suggestions --}}
        <div class="space-y-1.5">
            <p class="px-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">Chat History</p>
            @foreach ($this->conversations as $prompt)
                <a href="{{ route('c.dashboard', ['conversationId' => $prompt['id']]) }}" wire:key="prompt-{{ $loop->index }}"
                        class="group flex w-full items-center justify-between rounded-xl border border-slate-200/80 bg-white px-3 py-2 text-left text-slate-600 transition hover:border-army-600/30 hover:bg-army-50 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-300 dark:hover:bg-slate-800">
                    <span>{{ $prompt['title'] }}</span>
                    <x-vanguard.icon name="arrow-up-right" class="size-3.5 text-slate-400 transition group-hover:text-army-600" />
                </a>
            @endforeach
        </div>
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
