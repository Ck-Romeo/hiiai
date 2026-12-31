<?php

use App\Data\HiiAiConversationData;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * AI Research center column: ChatGPT-style conversation feed and bottom composer.
 *
 * Uploaded files are stored as SDK-compatible `stored-document` attachments and
 * sent with the SSE stream so both sent files and generated briefs appear in the
 * right documents panel.
 */
new class extends Component
{
    use WithFileUploads;

    #[Modelable]
    public ?string $conversationId = null;

    public string $hiiCommand = '';
    public string $copilotMode = 'Analytics';
    public bool $showModeMenu = false;
    public bool $isRecording = false;

    /** @var array<int, \Symfony\Component\HttpFoundation\File\UploadedFile> */
    public array $attachments = [];

    /** @var array<int, array<string, mixed>> */
    public array $pendingAttachments = [];

    /** @var array<int, array{role: string, text: string, mode: string, time: string, streaming: bool, attachments: array<int, string>}> */
    public array $chatMessages = [];

    public function mount(?string $conversationId = null): void
    {
        $this->conversationId = $conversationId;

        if ($conversationId) {
            $this->chatMessages = app(HiiAiConversationData::class)->messages($conversationId);
        }

        if ($this->chatMessages === []) {
            $this->chatMessages = [$this->welcomeMessage()];
        }
    }

    #[On('ai-research:conversation-reset')]
    public function resetConversation(): void
    {
        $this->conversationId = null;
        $this->pendingAttachments = [];
        $this->attachments = [];
        $this->chatMessages = [$this->welcomeMessage()];
    }

    public function selectCopilotMode(string $mode): void
    {
        $this->copilotMode = $mode;
        $this->showModeMenu = false;
        $this->dispatch('vanguard:toast', message: "Switched HiiAI to {$mode} mode");
    }

    public function toggleModeMenu(): void
    {
        $this->showModeMenu = ! $this->showModeMenu;
    }

    public function closeMenus(): void
    {
        $this->showModeMenu = false;
    }

    public function toggleRecording(): void
    {
        $this->isRecording = ! $this->isRecording;

        if ($this->isRecording) {
            return;
        }

        $this->hiiCommand = $this->hiiCommand !== ''
            ? $this->hiiCommand
            : 'Summarize critical priority incidents';

        $this->dispatch('vanguard:toast', message: 'Voice dictation captured');
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
    }

    public function sendCommand(): void
    {
        $this->validate([
            'hiiCommand' => ['required_without:attachments', 'nullable', 'string', 'max:2000'],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'max:10240'],
        ]);

        $text = trim($this->hiiCommand);

        if ($text === '' && $this->attachments === []) {
            return;
        }

        $conversationData = app(HiiAiConversationData::class);
        $conversationId = $conversationData->ensureConversation(
            $this->conversationId,
            auth()->user(),
            $text !== '' ? $text : 'Document Analysis',
        );
        $descriptors = $conversationData->storeUploadedAttachments($conversationId, $this->attachments);

        $this->chatMessages[] = [
            'role' => 'user',
            'text' => e($text),
            'mode' => $this->copilotMode,
            'time' => now()->format('H:i'),
            'streaming' => false,
            'attachments' => collect($descriptors)->pluck('name')->values()->all(),
        ];

        $this->chatMessages[] = [
            'role' => 'assistant',
            'text' => '',
            'mode' => $this->copilotMode,
            'time' => now()->format('H:i'),
            'streaming' => true,
            'attachments' => [],
        ];

        $this->pendingAttachments = $descriptors;
        $this->hiiCommand = '';
        $this->attachments = [];
        $this->isRecording = false;
        $this->showModeMenu = false;

        if ($conversationId !== $this->conversationId) {
            $this->dispatch('ai-research:conversation-started', conversationId: $conversationId);
        }

        $this->conversationId = $conversationId;

        $this->dispatch(
            'start-stream',
            message: $text !== '' ? $text : 'Analyze the attached documents.',
            attachments: $descriptors,
            conversationId: $conversationId,
        );
    }

    #[On('stream-complete')]
    public function onStreamComplete(string $text = ''): void
    {
        $lastIndex = array_key_last($this->chatMessages);

        if ($lastIndex !== null) {
            $this->chatMessages[$lastIndex] = [
                'role' => 'assistant',
                'text' => $text,
                'mode' => $this->copilotMode,
                'time' => now()->format('H:i'),
                'streaming' => false,
                'attachments' => [],
            ];
        }

        $this->pendingAttachments = [];
        $this->dispatch('ai-research:documents-updated');
        $this->dispatch('conversation-saved', conversationId: $this->conversationId);
    }

    #[On('stream-error')]
    public function handleStreamError(?string $error = null, bool $partial = false, string $text = ''): void
    {
        logger()->warning('HiiAI AI Research stream error', [
            'error' => $error,
            'partial' => $partial,
        ]);
    }

    /** @return array{role: string, text: string, mode: string, time: string, streaming: bool, attachments: array<int, string>} */
    private function welcomeMessage(): array
    {
        return [
            'role' => 'assistant',
            'text' => 'Welcome to AI Research. Ask questions, attach institutional documents, or continue a saved interaction from the sidebar. Every reply is archived as a downloadable brief.',
            'mode' => 'Analytics',
            'time' => now()->format('H:i'),
            'streaming' => false,
            'attachments' => [],
        ];
    }
};
?>

<div class="flex h-full w-full min-w-0 flex-col bg-slate-50/70 dark:bg-slate-950"
     x-data="chatStream" x-init="conversationId = @js($conversationId)">
    {{-- Conversation header --}}
    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-200/80 bg-white/80 px-5 dark:border-slate-800 dark:bg-slate-900/80">
        <div class="flex items-center gap-2.5">
            <div class="flex size-7 items-center justify-center rounded-lg bg-crimson-800/10 text-crimson-800 dark:bg-crimson-900/40 dark:text-crimson-400">
                <x-vanguard.icon name="sparkles" />
            </div>
            <div>
                <h1 class="text-xs leading-tight font-bold text-slate-900 dark:text-white">AI Research</h1>
                <span class="flex items-center gap-1 text-[10px] font-medium text-army-600 dark:text-army-400">
                    <span class="inline-block size-1.5 rounded-full bg-army-600"></span> HiiAI • Connected • Encrypted
                </span>
            </div>
        </div>
        <a href="{{ route('ai-research') }}" wire:navigate
           class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-army-700 transition hover:border-army-600/40 hover:bg-army-50 dark:border-slate-700 dark:bg-slate-800 dark:text-army-400">
            <x-vanguard.icon name="plus" class="size-3.5" /> New Chat
        </a>
    </div>

    {{-- Scrollable chat history with AI --}}
    <div class="vanguard-scroll flex-1 overflow-y-auto px-4 py-6 sm:px-8" id="ai-research-feed"
         x-effect="$wire.chatMessages.length; $nextTick(() => { $el.scrollTop = $el.scrollHeight })">
        <div class="mx-auto max-w-3xl space-y-5">
            @foreach ($chatMessages as $index => $message)
                @if ($message['role'] === 'user')
                    <div wire:key="research-chat-{{ $index }}" class="ml-auto max-w-[85%] rounded-2xl rounded-tr-xs bg-army-600 p-4 text-sm text-white shadow-xs">
                        <div class="mb-1 flex items-center justify-between gap-4 text-[10px] opacity-85">
                            <span class="font-bold tracking-wider uppercase">{{ $message['mode'] ?? 'You' }}</span>
                            <span>{{ $message['time'] }}</span>
                        </div>
                        <p class="leading-relaxed whitespace-pre-wrap">{{ $message['text'] }}</p>
                        @if (! empty($message['attachments']))
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($message['attachments'] as $attachmentName)
                                    <span wire:key="chat-attach-{{ $index }}-{{ $loop->index }}" class="inline-flex items-center gap-1 rounded-md bg-white/15 px-2 py-0.5 text-[10px] font-medium">
                                        <x-vanguard.icon name="file-text" class="size-3" /> {{ $attachmentName }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div wire:key="research-chat-{{ $index }}" class="max-w-[90%] rounded-2xl rounded-tl-xs border border-slate-200/80 bg-white p-4 text-sm shadow-2xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-2 flex items-center justify-between gap-4">
                            <span class="flex items-center gap-1.5 text-[11px] font-bold text-crimson-800 dark:text-crimson-400">
                                <x-vanguard.icon name="shield-check" class="size-3.5" /> HIIAI Command
                            </span>
                            <span class="text-[10px] text-slate-400">{{ $message['time'] }}</span>
                        </div>
                        <div class="leading-relaxed text-slate-700 dark:text-slate-200">
                            @if (($message['streaming'] ?? false) && $loop->last)
                                <span class="markdown-body block" x-html="renderMarkdown(streamingText)"></span>
                            @else
                                <span class="markdown-body block" x-html="renderMarkdown(@js($message['text']))"></span>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Bottom prompt composer (ChatGPT-style) --}}
    <div class="shrink-0 border-t border-slate-200/80 bg-white/90 px-4 py-3.5 dark:border-slate-800 dark:bg-slate-900/90 sm:px-8">
        <div class="mx-auto max-w-3xl">
            @if ($isRecording)
                <div class="mb-2 flex items-center justify-between rounded-xl border border-crimson-200 bg-crimson-50 px-3 py-1.5 text-[11px] dark:border-crimson-800/70 dark:bg-crimson-950/70">
                    <div class="flex items-center gap-2 font-semibold text-crimson-800 dark:text-crimson-300">
                        <span class="size-2 animate-ping rounded-full bg-crimson-700"></span>
                        <span>Listening for voice command...</span>
                    </div>
                    <button type="button" wire:click="toggleRecording" class="text-[10px] font-bold text-crimson-800 uppercase underline dark:text-crimson-300">Stop</button>
                </div>
            @endif

            @if ($attachments !== [])
                <div class="mb-2 flex flex-wrap gap-2">
                    @foreach ($attachments as $index => $file)
                        <span wire:key="pending-attachment-{{ $index }}" class="inline-flex items-center gap-1.5 rounded-lg border border-army-600/30 bg-army-50 px-2.5 py-1 text-[11px] font-medium text-army-800 dark:bg-army-900/30 dark:text-army-300">
                            <x-vanguard.icon name="file-text" class="size-3.5" />
                            <span class="max-w-40 truncate">{{ $file->getClientOriginalName() }}</span>
                            <button type="button" wire:click="removeAttachment({{ $index }})" class="text-crimson-700 hover:text-crimson-900 dark:text-crimson-400" aria-label="Remove attachment">
                                <x-vanguard.icon name="x" class="size-3" />
                            </button>
                        </span>
                    @endforeach
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs transition-all focus-within:border-army-600 focus-within:ring-2 focus-within:ring-army-600/15 dark:border-slate-700 dark:bg-slate-800 dark:focus-within:border-army-500">
                <textarea wire:model="hiiCommand" rows="3"
                          placeholder="{{ $isRecording ? 'Speak clearly... transcribing tactical audio...' : 'Ask HiiAI anything, attach documents, or issue a research directive...' }}"
                          class="w-full resize-none bg-transparent p-3.5 pb-1 text-sm leading-relaxed text-slate-800 placeholder-slate-400 focus:outline-none dark:text-slate-100"
                          @keydown.enter.prevent="if (!$event.shiftKey) { $wire.sendCommand() }"></textarea>

                <div class="flex items-center justify-between gap-2 px-2.5 pt-1 pb-2.5">
                    <div class="flex items-center gap-1.5">
                        {{-- Add files (sent documents appear in the right sidebar) --}}
                        <button type="button" wire:click="$upload('attachments', { accept: '.pdf,.doc,.docx,.txt,.md,.csv,.json,.png,.jpg', multiple: true })"
                                class="rounded-xl bg-slate-100 p-2 text-slate-600 transition hover:bg-army-50 hover:text-army-700 dark:bg-slate-700/80 dark:text-slate-300 dark:hover:bg-slate-700"
                                title="Attach documents" aria-label="Attach documents">
                            <x-vanguard.icon name="paperclip" class="size-3.5" />
                        </button>

                        <div class="relative" wire:click.outside="closeMenus">
                            <button type="button" wire:click.stop="toggleModeMenu"
                                    class="flex items-center gap-1.5 rounded-xl bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-200/80 dark:bg-slate-700/80 dark:text-slate-200">
                                <x-vanguard.icon name="sliders-horizontal" class="size-3 text-army-600 dark:text-army-400" />
                                <span>{{ $copilotMode }}</span>
                                <x-vanguard.icon name="chevron-up" class="size-3 text-slate-400" />
                            </button>

                            @if ($showModeMenu)
                                <div class="absolute bottom-full left-0 z-50 mb-2 w-44 rounded-xl border border-slate-200 bg-white py-1 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                                    @foreach (['Analytics' => ['bar-chart-3', 'text-army-600'], 'Risk Audit' => ['shield-alert', 'text-crimson-700'], 'Field Brief' => ['file-text', 'text-slate-500']] as $mode => [$icon, $color])
                                        <button type="button" wire:click="selectCopilotMode('{{ $mode }}')" wire:key="research-mode-{{ $mode }}"
                                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs text-slate-700 transition hover:bg-army-50 dark:text-slate-200 dark:hover:bg-slate-700">
                                            <x-vanguard.icon name="{{ $icon }}" class="size-3.5 {{ $color }}" /> <span>{{ $mode }} Mode</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="toggleRecording"
                                class="relative rounded-xl p-2 transition {{ $isRecording ? 'vanguard-mic-pulse bg-crimson-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-700/80 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                                title="Voice Dictation Indicator" aria-label="Toggle voice dictation">
                            <x-vanguard.icon name="mic" class="relative z-10 size-3.5" />
                            @unless ($isRecording)
                                <span class="absolute top-1 right-1 size-1.5 rounded-full bg-army-600"></span>
                            @endunless
                        </button>

                        <button type="button" wire:click="sendCommand" wire:loading.attr="disabled"
                                class="flex items-center gap-1.5 rounded-xl bg-army-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-army-700 active:scale-95 disabled:opacity-60">
                            <span wire:loading.remove wire:target="sendCommand">Send</span>
                            <span wire:loading wire:target="sendCommand">Sending...</span>
                            <x-vanguard.icon name="send" class="size-3.5" wire:loading.remove wire:target="sendCommand" />
                        </button>
                    </div>
                </div>
            </div>
            <p class="mt-1.5 text-center text-[10px] text-slate-400">HiiAI operates within authorised institutional infrastructure • Press Enter to send, Shift+Enter for a new line</p>
        </div>
    </div>
</div>
<style>
    .markdown-body h1,
    .markdown-body h2,
    .markdown-body h3 {
        font-weight: 600;
        margin: 0.7rem 0 0.5rem;
    }
    .markdown-body p {
        margin: 0.5rem 0;
    }

    .markdown-body ul,
    .markdown-body ol {
        margin: 0.5rem 0;
        padding-left: 1.25rem;
    }

    .markdown-body ul {
        list-style-type: disc;
    }
    
    .markdown-body ol {
        list-style-type: decimal;
    }

    .markdown-body strong {
        font-weight: 600;
    }

    .markdown-body code {
        background: rgb(39, 39, 42);
        padding: 0.1rem 0.3rem;
        border-radius: 0.25rem;
        font-size: 0.85rem;
    }
    
    .markdown-body pre {
        background: rgb(39, 39, 42);
        padding: 1rem;
        border-radius: 0.5rem;
        font-size: 0.85rem;
        overflow-x: auto;
        color: #fff;
    }
    .markdown-body pre code {
        background: transparent;
        padding: 1rem;
        border-radius: 0;
        margin: 0.75rem 0;
        color: #fff;
        overflow-x: auto;
    }
    
 .markdown-body table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0; 
  font-size: 0.85rem;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  overflow-x: auto;
}

/* Header Styles */
.markdown-body table thead tr {
  background-color: #6b7280;
}

.markdown-body table thead tr th {
  color: #ffffff;
  font-weight: 500;
  text-transform: uppercase;
  padding: 8px;
  text-align: left;
  border-bottom: 1px solid #e5e7eb;
  
}

.markdown-body th:last-child {
  
}

/* Body Styles */
.markdown-body tbody tr {
  background-color: #ffffff;
  transition: background-color 0.15s ease;
}

.markdown-body tbody tr:nth-child(even) {
  background-color: #f9fafb;
}

.markdown-body tbody tr:hover {
  background-color: #e5e7eb;
}

.markdown-body td {
  color: #374151;
  padding: 8px;
  border-bottom: 1px solid #e5e7eb;
  
}

.markdown-body td:last-child {
  
}

.markdown-body tbody tr:last-child td {
  
}

/* Status badges (used in the Status column) */
 .markdown-body .status {
  padding: 2px 8px;
  border-radius: 9999px;
  font-size: 12px;
  font-weight: 500;
  display: inline-block;
}
.markdown-body .active {
  background-color: #dcfce7;
  color: #166534;
}
.markdown-body .away {
  background-color: #fef3c7;
  color: #92400e;
}
.markdown-body .inactive {
  background-color: #f3f4f6;
  color: #6b7280;
}
</style>

@script

    <script>
       
// Markdown rendering
window.renderMarkdown = function (text) {
    return DOMPurify.sanitize(
        window.marked.parse(text || '')
    );
};

Alpine.data('chatStream', () => ({
    streamingText: '',
    conversationId: @js($conversationId),

    isStreaming: false,
    streamError: null,
    reader: null,

    init() {
        this.$wire.on('start-stream', ({ message }) => {
            this.startStream(message);
        });

        this.$wire.on('conversation-reset', () => {
            this.conversationId = null;
            this.streamingText = '';
            this.streamError = null;
        });
    },

    async startStream(message) {

        // Prevent simultaneous requests from this component.
        if (this.isStreaming) {
            console.warn('A response is already being generated.');
            return;
        }

        this.isStreaming = true;
        this.streamingText = '';
        this.streamError = null;

        let completed = false;
        let serverError = false;

        const dispatchComplete = () => {
            if (completed) return;

            completed = true;

            this.$wire.dispatch('stream-complete', {
                text: this.streamingText,
            });
        };

        const dispatchError = (error, partial = false) => {
            this.streamError = error;

            this.$wire.dispatch('stream-error', {
                error: error,
                partial: partial,
                text: this.streamingText,
            });
        };

        console.log('Sending conversation ID:', this.conversationId);

        try {

            const response = await fetch('{{ route('chat.stream') }}', {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream',
                    'Cache-Control': 'no-cache',
                    'X-CSRF-TOKEN': document
                        .querySelector('meta[name="csrf-token"]')
                        .content,
                },

                body: JSON.stringify({
                    message: message,
                    conversation_id: this.conversationId,
                }),
            });

            // Check HTTP errors before reading the stream.
            if (!response.ok) {
                throw new Error(
                    `Server returned HTTP ${response.status}`
                );
            }

            if (!response.body) {
                throw new Error('Streaming response is unavailable.');
            }

            this.reader = response.body.getReader();

            const decoder = new TextDecoder();

            let buffer = '';

            /**
             * Process one complete SSE event.
             */
            const processEvent = (eventBlock) => {

                const lines = eventBlock.split(/\r?\n/);

                const dataLines = lines
                    .filter(line => line.startsWith('data:'))
                    .map(line => line.slice(5).replace(/^ /, ''));

                if (!dataLines.length) return;

                const data = dataLines.join('\n');

                if (data === '[DONE]') {
                    return 'DONE';
                }

                let parsed;

                try {
                    parsed = JSON.parse(data);
                } catch (error) {
                    console.error('Invalid SSE JSON:', data, error);
                    return;
                }

                // Append incoming text without replacing existing text.
                if (typeof parsed.content === 'string') {
                    this.streamingText += parsed.content;
                }

                // Capture conversation ID.
                if (parsed.conversation_id) {

                    const previousId = this.conversationId;

                    this.conversationId = parsed.conversation_id;

                    if (previousId !== this.conversationId) {
                        this.$wire.dispatch('conversation-saved', {
                            conversationId: this.conversationId,
                        });
                    }

                    console.log(
                        'Stored conversation ID:',
                        this.conversationId
                    );
                }

                // Handle backend errors without discarding partial text.
                if (parsed.error) {

                    serverError = true;

                    dispatchError(
                        parsed.error,
                        Boolean(parsed.partial || this.streamingText)
                    );

                    return 'ERROR';
                }
            };

            /**
             * Read the stream.
             */
            let streamFinished = false;

            while (!streamFinished) {

                const { done, value } = await this.reader.read();

                if (done) {
                    streamFinished = true;
                } else {

                    buffer += decoder.decode(value, {
                        stream: true,
                    });
                }

                // Process complete SSE events, separated by blank lines.
                const events = buffer.split(/\r?\n\r?\n/);

                buffer = events.pop() ?? '';

                for (const eventBlock of events) {

                    const result = processEvent(eventBlock);

                    if (result === 'DONE') {
                        streamFinished = true;
                        break;
                    }

                    if (result === 'ERROR') {
                        streamFinished = true;
                        break;
                    }
                }
            }

            // Process any remaining decoder data.
            buffer += decoder.decode();

            if (buffer.trim() && !serverError) {

                const result = processEvent(buffer);

                if (result === 'ERROR') {
                    serverError = true;
                }
            }

            // Preserve the text even when the provider fails.
            if (serverError) {
                return;
            }

            dispatchComplete();

        } catch (error) {

            console.error('HiiAI stream error:', error);

            dispatchError(
                error.message || 'Connection interrupted. Please try again.',
                Boolean(this.streamingText)
            );

        } finally {

            if (this.reader) {
                try {
                    this.reader.releaseLock();
                } catch (error) {
                    console.warn('Reader cleanup:', error);
                }

                this.reader = null;
            }

            this.isStreaming = false;
        }
    },
}));

    </script>

@endscript