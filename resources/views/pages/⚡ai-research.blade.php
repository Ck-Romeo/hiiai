<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * AI Research — dedicated three-column Livewire 4 full page.
 *
 * Left: collapsible App Menu + DB-backed AI Interactions chat history.
 * Center: full-height ChatGPT-style conversation with a bottom prompt composer.
 * Right: documents and files sent or generated from AI replies.
 *
 * Parent owns shared shell state (`conversationId`, mobile drawers, sidebar width,
 * global search, toast) and children communicate via `#[Modelable]`, `#[Reactive]`
 * props and `ai-research:*` / `vanguard:*` events.
 */
new #[Layout('layouts::vanguard')] #[Title('HiiAI | AI Research')] class extends Component
{
    public string $search = '';
    public string $activeMenu = 'AI Research';
    public bool $sidebarCollapsed = false;
    public ?string $conversationId = null;
    public ?string $mobilePanel = null;

    public ?string $toast = null;
    public int $toastId = 0;

    public function mount(?string $conversationId = null): void
    {
        $this->conversationId = $conversationId;
    }

    #[On('ai-research:conversation-started')]
    public function startConversation(string $conversationId): void
    {
        $this->conversationId = $conversationId;
        $this->mobilePanel = null;
    }

    #[On('ai-research:conversation-reset')]
    public function resetConversation(): void
    {
        $this->conversationId = null;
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
};
?>

<div class="flex h-screen w-screen flex-col overflow-hidden">
    {{-- 1. Shared top navbar --}}
    <livewire:vanguard-navbar wire:model.live.debounce.250ms="search" />

    {{-- Three-column AI Research workspace --}}
    <div class="relative flex min-h-0 flex-1 overflow-hidden">
        <div wire:click="closeMobilePanel"
             class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-xs {{ $mobilePanel ? 'block' : 'hidden' }} xl:hidden"></div>

        {{-- 2. Separate left sidebar: collapsible App Menu + AI Interactions from DB --}}
        <div class="fixed inset-y-0 left-0 z-40 flex h-full shrink-0 transition-all duration-200 lg:static lg:translate-x-0 {{ $sidebarCollapsed ? 'w-[72px]' : 'w-64' }} {{ $mobilePanel === 'left' ? 'translate-x-0' : '-translate-x-full' }}">
            <livewire:ai-research-sidebar wire:model="sidebarCollapsed" :active-conversation-id="$conversationId" />
        </div>

        {{-- 3. Center column: chat history with AI + bottom prompt composer --}}
        <div class="min-w-0 flex-1 overflow-hidden">
            <livewire:ai-research-chat :conversation-id="$conversationId" wire:model="conversationId" />
        </div>

        {{-- 4. Right sidebar: documents and files sent or generated from AI replies --}}
        <div class="fixed inset-y-0 right-0 z-40 flex h-full w-80 shrink-0 transition-transform duration-200 xl:static xl:w-88 {{ $mobilePanel === 'right' ? 'translate-x-0' : 'translate-x-full xl:translate-x-0' }}">
            <livewire:vanguard-documents :conversation-id="$conversationId" />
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
