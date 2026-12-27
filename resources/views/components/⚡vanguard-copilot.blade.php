<?php

use App\Ai\Agents\HiiAI;
use App\Data\VanguardDashboardData;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Fixed right copilot sidebar with bottom-pinned composer.
 *
 * Communication contract:
 * - `vanguard:run-prompt` is dispatched by the parent when an operation row's
 *   Inspect action is clicked; it fills and submits the copilot directive.
 * - `vanguard:toast` notifies the parent shell of mode/recording/clear feedback.
 *
 * AI integration: every submitted directive is sent to the HiiAI agent via the
 * Laravel AI SDK. Conversation history persists via HiiAI's RemembersConversations
 * trait; if the configured provider is unavailable, a deterministic telemetry
 * summary from VanguardDashboardData keeps the console usable offline.
 */
new class extends Component
{
    public bool $showModeMenu = false;
    public bool $isRecording = false;
    public string $copilotMode = 'Analytics';
    public string $hiiCommand = '';
    public ?string $conversationId = null;
    /** @var array<int, array{role: string, text: string, mode: string, time: string}> */
    public array $chatMessages = [];
    public array $conversations = [];
    public ?string $activeConversation = null;

    public function mount(): void
    {
        // $this->conversationId = session('vanguard_hii_ai_conversation_id');

        // $this->chatMessages = [
        //     [
        //         'role' => 'assistant',
        //         'text' => 'Ready for briefing, Commander. Operational yield is up 14.2%, while 2 priority alerts require review in Redwood Cyber Defense.',
        //         'mode' => 'Analytics',
        //         'time' => now()->format('H:i'),
        //     ],
        // ];

        // $this->notifications = $this->sampleNotifications();
        // $this->kpis = $this->sampleKpis();
        // $this->operationsData = $this->sampleOperations();
        // $this->readinessRows = $this->sampleReadinessRows();
        // $this->chartData = $this->sampleChartData();

        $this->quickPrompts();

        $this->chatMessages = [
            [
                'role' => 'assistant',
                'text' => 'Ready for briefing, Commander. Operational yield is up <strong class="text-army-700 dark:text-army-300">14.2%</strong>, while 2 priority alerts require review in Redwood Cyber Defense.',
                'time' => now()->format('H:i'),
                'streaming'=>false,
            ],
        ];
    }

    /** @return array<int, string> */
    #[On('conversation-saved')]
    public function quickPrompts(?string $conversationId=null): void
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

    #[On('vanguard:run-prompt')]
    public function runPrompt(string $prompt): void
    {
        $this->hiiCommand = $prompt;
        $this->sendCommand();
    }

    public function selectCopilotMode(string $mode): void
    {
        $this->copilotMode = $mode;
        $this->showModeMenu = false;
        $this->dispatch('vanguard:toast', message: "Switched Copilot to {$mode} mode");
    }

    public function toggleModeMenu(): void
    {
        $this->showModeMenu = ! $this->showModeMenu;
    }

    public function toggleRecording(): void
    {
        $this->isRecording = ! $this->isRecording;

        if ($this->isRecording) {
            return;
        }

        // TODO: Replace simulated dictation with Web Speech API or Laravel AI transcription.
        $this->hiiCommand = $this->hiiCommand !== ''
            ? $this->hiiCommand
            : 'Summarize critical priority incidents';

        $this->dispatch('vanguard:toast', message: 'Voice dictation captured');
    }

    public function sendCommand(): void
    {
        $this->validate([
           'hiiCommand'=> ['required','string','max:2000']
        ]);
        $text = trim($this->hiiCommand);
        // dd($text);

        if ($text === '') {
            return;
        }
        
        $this->chatMessages[] = [
            'role' => 'user',
            'text' => e($text),
            'time' => now()->format('H:i'),
            'mode' => $this->copilotMode,
            'streaming'=>false,
        ];
       
        
                try { 
                    
    //     $response = (new HiiAI)->prompt($text,
    // // provider: Lab::Gemini,
    // model: 'gemini-3.5-flash-lite'
    //     );
        $this->hiiCommand = '';
        $this->isRecording = false;
        $this->showModeMenu = false;

            $this->chatMessages[] = [
            'role' => 'assistant',
            // 'text' => $response->text,
            'text' => '',
            'streaming'=>true,
            'time' => now()->format('H:i'),
        ];
            $this->dispatch('start-stream', message: $text);

        } catch (\Throwable $th) {
            report($th) ;

            $this->chatMessages[] = [
            'role' => 'assistant',
            'text' => 'Sorry, something went wrong, please try again',
            'streaming'=>false,
            'time' => now()->format('H:i'),
        ];
        }
    }

    public function sendQuickPrompt(string $prompt): void
    {
        $this->hiiCommand = $prompt;
        $this->sendCommand();
    }

    public function clearChat(): void
    {
        $this->chatMessages = [
            [
                'role' => 'assistant',
                'text' => 'Console cleared. Ready for new tactical queries.',
                'mode' => $this->copilotMode,
                'streaming'=>false,
                'time' => now()->format('H:i'),
            ],
        ];
        // $this->conversationId = null;
        #Dispatch event to clear conversation
        $this->dispatch('conversation-reset');
        
    }

    public function closeMenus(): void
    {
        $this->showModeMenu = false;
    }

#[On('stream-complete')]
public function onStreamComplete(string $text = ''): void
{
    $lastIndex = array_key_last($this->chatMessages);

    if ($lastIndex === null) {
        return;
    }

    $this->chatMessages[$lastIndex] = [
        'role' => 'assistant',
        'text' => $text,
        'streaming' => false,
        'mode' => $this->copilotMode,
        'time' => now()->format('H:i'),
    ];
}

    #[On('stream-error')]
    public function onStreamError(){
       $lastIndex= array_key_last($this->chatMessages);

       $this->chatMessages[$lastIndex] = [
        'role'=>'assistant',
        'text'=>'Something went wrong, please try again.',
        'streaming'=>false,
        'mode' => $this->copilotMode,
        'time' => now()->format('H:i'),
       ];
    }
};
?>

<div class="flex h-full w-full flex-col border-l border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900" x-data="chatStream">
    {{-- Header --}}
    <div class="flex h-14 shrink-0 items-center justify-between border-b border-slate-100 px-4 dark:border-slate-800">
        <div class="flex items-center gap-2">
            <div class="flex size-7 items-center justify-center rounded-lg bg-crimson-800/10 text-crimson-800 dark:bg-crimson-900/40 dark:text-crimson-400">
                <x-vanguard.icon name="sparkles" />
            </div>
            <div>
                <h2 class="text-xs leading-tight font-bold text-slate-900 dark:text-white">Tactical Copilot</h2>
                <span class="flex items-center gap-1 text-[10px] font-medium text-army-600 dark:text-army-400">
                    <span class="inline-block size-1.5 rounded-full bg-army-600"></span> HiiAI • Online • Encrypted
                </span>
            </div>
        </div>
        <button type="button" wire:click="clearChat" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200" title="Clear Console" aria-label="Clear console">
            <x-vanguard.icon name="rotate-ccw" />
        </button>
    </div>

    {{-- Scrollable message / command feed --}}
    <div class="vanguard-scroll flex-1 space-y-3.5 overflow-y-auto p-4 text-xs" id="copilot-feed"
         x-effect="$wire.chatMessages.length; $nextTick(() => { $el.scrollTop = $el.scrollHeight })">
        @foreach ($chatMessages as $index => $message)

            @if ($message['role'] === 'user')
                <div wire:key="chat-{{ $index }}" class="ml-6 rounded-2xl rounded-tr-xs bg-army-600 p-3.5 text-white shadow-2xs">
                    <div class="mb-1 flex items-center justify-between opacity-85">
                        <span class="text-[10px] font-bold tracking-wider uppercase">YOU • {{ $message['mode'] }}</span>
                        <span class="text-[10px]">{{ $message['time'] }}</span>
                    </div>
                    <p class="leading-relaxed">{{ $message['text'] }}</p>
                </div>
            @else
            
                <div wire:key="chat-{{ $index }}" class="mr-3 rounded-2xl rounded-tl-xs border border-slate-200/70 bg-slate-100/90 p-3.5 dark:border-slate-700/60 dark:bg-slate-800/80">
                    <div class="mb-1.5 flex items-center justify-between">
                        <span class="text-[11px] font-bold text-crimson-800 dark:text-crimson-400">HIIAI</span>
                        <span class="text-[10px] text-slate-400">{{ $message['time'] }}</span>
                    </div>
                    <p class="leading-relaxed text-slate-700 dark:text-slate-200">
                @if(($message['streaming'] ?? false) && $loop->last)
                    <span class="markdown-body block" x-html="renderMarkdown(streamingText)"></span>
                @else
                    <span class="markdown-body" x-html="renderMarkdown(@js($message['text']))"></span>
                @endif
            </p>
                </div>
            @endif
        @endforeach

        {{-- Quick prompt suggestions --}}
        <div class="space-y-1.5">
            <p class="px-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">Quick Directives</p>
            @foreach ($this->conversations as $prompt)
                <button type="button" wire:click="sendQuickPrompt('{{ $prompt['title'] }}')" wire:key="prompt-{{ $loop->index }}"
                        class="group flex w-full items-center justify-between rounded-xl border border-slate-200/80 bg-white px-3 py-2 text-left text-slate-600 transition hover:border-army-600/30 hover:bg-army-50 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-300 dark:hover:bg-slate-800">
                    <span>{{ $prompt['title'] }}</span>
                    <x-vanguard.icon name="arrow-up-right" class="size-3.5 text-slate-400 transition group-hover:text-army-600" />
                </button>
            @endforeach
        </div>
    </div>

    {{-- Bottom-pinned composer: textarea + dropdown button + mic indicator + send --}}
    <div class="shrink-0 border-t border-slate-200 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-900">
        @if ($isRecording)
            <div class="mb-2 flex items-center justify-between rounded-xl border border-crimson-200 bg-crimson-50 px-3 py-1.5 text-[11px] dark:border-crimson-800/70 dark:bg-crimson-950/70">
                <div class="flex items-center gap-2 font-semibold text-crimson-800 dark:text-crimson-300">
                    <span class="size-2 animate-ping rounded-full bg-crimson-700"></span>
                    <span>Listening for voice command...</span>
                </div>
                <button type="button" wire:click="toggleRecording" class="text-[10px] font-bold text-crimson-800 uppercase underline dark:text-crimson-300">Stop</button>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-2xs transition-all focus-within:border-army-600 focus-within:ring-2 focus-within:ring-army-600/15 dark:border-slate-700 dark:bg-slate-800 dark:focus-within:border-army-500">
            
                      <textarea wire:model="hiiCommand" rows="3" placeholder="{{ $isRecording ? 'Speak clearly... transcribing tactical audio...' : 'Issue command, query telemetry, or dictate note...' }}" class="w-full resize-none bg-transparent p-3 pb-1 text-xs leading-relaxed text-slate-800 placeholder-slate-400 focus:outline-none dark:text-slate-100" @keydown.enter.prevent="if (!$event.shiftKey) { $wire.sendCommand() }"></textarea>

            <div class="relative flex items-center justify-between gap-2 px-2.5 pt-1 pb-2.5">
                {{-- Mode dropdown menu button --}}
                <div class="relative" wire:click.outside="closeMenus">
                    <button type="button" wire:click.stop="toggleModeMenu"
                            class="flex items-center gap-1.5 rounded-xl bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-200/80 dark:bg-slate-700/80 dark:text-slate-200 dark:hover:bg-slate-700">
                        <x-vanguard.icon name="sliders-horizontal" class="size-3 text-army-600 dark:text-army-400" />
                        <span>{{ $copilotMode }}</span>
                        <x-vanguard.icon name="chevron-up" class="size-3 text-slate-400" />
                    </button>

                    @if ($showModeMenu)
                        <div class="absolute bottom-full left-0 z-50 mb-2 w-44 rounded-xl border border-slate-200 bg-white py-1 shadow-xl dark:border-slate-700 dark:bg-slate-800">
                            @foreach (['Analytics' => ['bar-chart-3', 'text-army-600'], 'Risk Audit' => ['shield-alert', 'text-crimson-700'], 'Field Brief' => ['file-text', 'text-slate-500']] as $mode => [$icon, $color])
                                <button type="button" wire:click="selectCopilotMode('{{ $mode }}')" wire:key="mode-{{ $mode }}"
                                        class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs text-slate-700 transition hover:bg-army-50 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <x-vanguard.icon name="{{ $icon }}" class="size-3.5 {{ $color }}" /> <span>{{ $mode }} Mode</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Microphone button indicator + send button --}}
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="toggleRecording"
                            class="relative rounded-xl p-2 transition {{ $isRecording ? 'vanguard-mic-pulse bg-crimson-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-700/80 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                            title="Voice Dictation Indicator" aria-label="Toggle voice dictation">
                        <x-vanguard.icon name="mic" class="relative z-10 size-3.5" />
                        @unless ($isRecording)
                            <span class="absolute top-1 right-1 size-1.5 rounded-full bg-army-600"></span>
                        @endunless
                    </button>

                    <button type="button" wire:click="sendCommand" wire:loading.attr="disabled" class="flex items-center gap-1.5 rounded-xl bg-army-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-army-700 active:scale-95 disabled:opacity-60">
                                <span wire:loading.remove wire:target="sendCommand,quickPrompt">Send</span>
                                <span wire:loading wire:target="sendCommand,quickPrompt">Sending...</span>
                                <i data-lucide="send" class="h-3 w-3" wire:loading.remove wire:target="sendCommand,quickPrompt"></i>
                            </button>
                </div>
            </div>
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
        // Markdown
        window.renderMarkdown = function(text) {
           return DOMPurify.sanitize(window.marked.parse(text || ''));
        }

        Alpine.data('chatStream', () =>({
            streamingText: '',
            conversationId: null,

            init() {
                this.$wire.on('start-stream',({ message }) => {
                    this.startStream(message);
                });

                //Listening event
                this.$wire.on('conversation-reset',() => {
                    this.conversationId = null;
                    this.streamingText = '';
                });
            },
            //function star streaming 
            async startStream(message){
                this.streamingText='';

                console.log('Sending conversation Id: ', this.conversationId);

                try{

                
                const response = await fetch('{{ route('chat.stream') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'text/event-stream',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        message: message,
                        conversation_id: this.conversationId
                    }),
                });

                const reader = response.body.getReader();

                
                const decoder = new TextDecoder();

                let buffer = '';

                while(true){
                    const { done, value } = await reader.read();

                if(done) break;

                buffer += decoder.decode(value, {
                    stream:true,
                });

                const lines = buffer.split('\n');
                buffer = lines.pop();

                for(const line of lines ){
                    if(!line.startsWith('data: ')){
                        continue;
                    }

                    const data = line.slice(6).trim();
                    if(data === '[DONE]'){
                        this.$wire.dispatch('stream-complete',{
                            text: this.streamingText,
                        });

                        return;
                    }

                    try{

                        const parsed = JSON.parse(data);

                        if(parsed.content){
                            this.streamingText +=parsed.content;
                        }
                        
                        //Capture conversation ID
                        if(parsed.conversation_id){
                            this.conversationId =parsed.conversation_id;

                            //Dispatch events to referesh conversation history
                            livewire.dispatch('conversation-saved',{
                                conversationId: this.conversationId
                            });
                            console.log('Stored conversation Id: ', this.conversationId);
                        }

                        if(parsed.error){
                            this.$wire.dispatch('stream-error');
                            return;
                        }

                    } catch(error) {
                        console.error('Invalide Stream data: ', error);
                    }
                }
            }

            this.$wire.dispatch('stream-complete',{
                text: this.streamingText,
            });
                
        }
        catch(error){
            console.error(error);
            this.$wire.dispatch('stream-error');
        }
                // 
            }
        }));
    </script>

@endscript