<?php

use App\Data\HiiAiConversationData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * AI Research right sidebar: documents and files sent or generated from AI replies.
 *
 * Documents come from `agent_conversation_messages.attachments` for the active
 * conversation and refresh whenever a stream completes or a conversation is saved.
 */
new class extends Component
{
    #[Reactive]
    public ?string $conversationId = null;

    public string $filter = 'ALL';

    /** @var array<int, array{id: string, name: string, extension: string, origin: string, mime: string, size: string, time: string, disk: string, path: string}> */
    public array $documents = [];

    public function mount(?string $conversationId = null): void
    {
        $this->conversationId = $conversationId;
        $this->refreshDocuments();
    }

    #[On('ai-research:documents-updated')]
    #[On('conversation-saved')]
    public function refreshDocuments(): void
    {
        $this->documents = $this->conversationId
            ? app(HiiAiConversationData::class)->documents($this->conversationId)
            : [];
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
    }

    /** @return array<int, array<string, mixed>> */
    #[Computed]
    public function filteredDocuments(): array
    {
        if ($this->filter === 'ALL') {
            return $this->documents;
        }

        return array_values(array_filter(
            $this->documents,
            fn (array $document): bool => $document['origin'] === $this->filter,
        ));
    }

    public function downloadDocument(string $documentId): ?StreamedResponse
    {
        $document = collect($this->documents)->firstWhere('id', $documentId);

        if (! is_array($document)) {
            return null;
        }

        $content = app(HiiAiConversationData::class)->documentContent($document);

        if ($content === null) {
            return null;
        }

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $document['name'], ['Content-Type' => $document['mime']]);
    }
};
?>

<aside class="flex h-full w-full flex-col border-l border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    {{-- Header --}}
    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-100 px-4 dark:border-slate-800">
        <div class="flex items-center gap-2">
            <div class="flex size-7 items-center justify-center rounded-lg bg-army-600/10 text-army-700 dark:bg-army-500/15 dark:text-army-400">
                <x-vanguard.icon name="file-text" />
            </div>
            <div>
                <h2 class="text-xs leading-tight font-bold text-slate-900 dark:text-white">Documents & Files</h2>
                <span class="text-[10px] font-medium text-slate-400">{{ count($this->documents) }} items in this interaction</span>
            </div>
        </div>
        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-army-700 dark:bg-slate-800 dark:text-army-400">VAULT</span>
    </div>

    {{-- Origin filter --}}
    <div class="flex shrink-0 items-center gap-1 border-b border-slate-100 p-3 dark:border-slate-800">
        @foreach (['ALL' => 'All', 'Sent' => 'Sent', 'Generated' => 'Generated'] as $value => $label)
            <button type="button" wire:click="setFilter('{{ $value }}')"
                    class="flex-1 rounded-lg px-2 py-1.5 text-[11px] transition {{ $filter === $value ? 'bg-army-600 font-semibold text-white shadow-2xs' : 'font-medium text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">{{ $label }}</button>
        @endforeach
    </div>

    {{-- File list --}}
    <div class="vanguard-scroll flex-1 space-y-2.5 overflow-y-auto p-3.5">
        @forelse ($this->filteredDocuments as $document)
            <div wire:key="document-{{ $document['id'] }}"
                 class="group flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 transition hover:border-army-600/30 hover:bg-army-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:bg-slate-800">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg text-[10px] font-bold {{ $document['origin'] === 'Generated' ? 'bg-crimson-100 text-crimson-800 dark:bg-crimson-950 dark:text-crimson-300' : 'bg-army-100 text-army-800 dark:bg-army-900/60 dark:text-army-300' }}">
                    {{ $document['extension'] }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100" title="{{ $document['name'] }}">{{ $document['name'] }}</p>
                    <p class="mt-0.5 flex items-center gap-1.5 text-[10px] text-slate-400">
                        <span class="font-semibold {{ $document['origin'] === 'Generated' ? 'text-crimson-700 dark:text-crimson-400' : 'text-army-700 dark:text-army-400' }}">{{ $document['origin'] }}</span>
                        <span>•</span><span>{{ $document['size'] }}</span>
                        <span>•</span><span>{{ $document['time'] }}</span>
                    </p>
                </div>
                <button type="button" wire:click="downloadDocument('{{ $document['id'] }}')"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white hover:text-army-700 dark:hover:bg-slate-700 dark:hover:text-army-400"
                        title="Download {{ $document['name'] }}" aria-label="Download document">
                    <x-vanguard.icon name="download" class="size-3.5" />
                </button>
            </div>
        @empty
            <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center dark:border-slate-700">
                <div class="mb-2 flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                    <x-vanguard.icon name="file-text" />
                </div>
                <p class="text-xs font-semibold text-slate-600 dark:text-slate-300">No documents yet</p>
                <p class="mt-1 text-[11px] leading-relaxed text-slate-400">Attach files to a prompt or run HiiAI to generate a downloadable brief.</p>
            </div>
        @endforelse
    </div>

    {{-- Footer note --}}
    <div class="shrink-0 border-t border-slate-100 px-4 py-2.5 text-[10px] text-slate-400 dark:border-slate-800">
        Encrypted institutional storage • Sent &amp; AI-generated files
    </div>
</aside>
