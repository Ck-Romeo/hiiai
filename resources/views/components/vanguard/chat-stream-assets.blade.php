{{-- Shared HiiAI streaming client and markdown styles for dashboard copilot & AI Research chat. --}}
<style>
    .markdown-body h1,
    .markdown-body h2,
    .markdown-body h3 {
        font-weight: 600;
        margin: 0.7rem 0 0.5rem;
    }
    .markdown-body p { margin: 0.5rem 0; }
    .markdown-body ul,
    .markdown-body ol { margin: 0.5rem 0; padding-left: 1.25rem; }
    .markdown-body ul { list-style-type: disc; }
    .markdown-body ol { list-style-type: decimal; }
    .markdown-body strong { font-weight: 600; }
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
    .markdown-body table thead tr { background-color: #6b7280; }
    .markdown-body table thead tr th {
        color: #ffffff;
        font-weight: 500;
        text-transform: uppercase;
        padding: 8px;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
    }
    .markdown-body tbody tr { background-color: #ffffff; transition: background-color 0.15s ease; }
    .markdown-body tbody tr:nth-child(even) { background-color: #f9fafb; }
    .markdown-body tbody tr:hover { background-color: #e5e7eb; }
    .markdown-body td {
        color: #374151;
        padding: 8px;
        border-bottom: 1px solid #e5e7eb;
    }
    .markdown-body .status {
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 500;
        display: inline-block;
    }
    .markdown-body .active { background-color: #dcfce7; color: #166534; }
    .markdown-body .away { background-color: #fef3c7; color: #92400e; }
    .markdown-body .inactive { background-color: #f3f4f6; color: #6b7280; }
</style>

<script>
    window.renderMarkdown = function (text) {
        const source = text || ''
        if (window.marked && window.DOMPurify) {
            return DOMPurify.sanitize(window.marked.parse(source))
        }

        return source.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    }

    Alpine.data('chatStream', () => ({
        streamingText: '',
        conversationId: null,
        streamUrl: @js(route('chat.stream')),
        isStreaming: false,
        streamError: null,
        reader: null,

        init() {
            this.$wire.on('start-stream', ({ message, attachments = [], conversationId = null }) => {
                if (conversationId) {
                    this.conversationId = conversationId
                }
                this.startStream(message, attachments)
            })

            this.$wire.on('conversation-reset', () => {
                this.conversationId = null
                this.streamingText = ''
                this.streamError = null
            })
        },

        async startStream(message, attachments = []) {
            if (this.isStreaming) {
                console.warn('A response is already being generated.')
                return
            }

            this.isStreaming = true
            this.streamingText = ''
            this.streamError = null

            let completed = false
            let serverError = false

            const dispatchComplete = () => {
                if (completed) return
                completed = true
                this.$wire.dispatch('stream-complete', { text: this.streamingText })
            }

            const dispatchError = (error, partial = false) => {
                this.streamError = error
                this.$wire.dispatch('stream-error', {
                    error: error,
                    partial: partial,
                    text: this.streamingText,
                })
            }

            try {
                const response = await fetch(this.streamUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'text/event-stream',
                        'Cache-Control': 'no-cache',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        message: message,
                        conversation_id: this.conversationId,
                        attachments: attachments,
                    }),
                })

                if (!response.ok) {
                    throw new Error(`Server returned HTTP ${response.status}`)
                }

                if (!response.body) {
                    throw new Error('Streaming response is unavailable.')
                }

                this.reader = response.body.getReader()
                const decoder = new TextDecoder()
                let buffer = ''

                const processEvent = (eventBlock) => {
                    const dataLines = eventBlock.split(/\r?\n/)
                        .filter(line => line.startsWith('data:'))
                        .map(line => line.slice(5).replace(/^ /, ''))

                    if (!dataLines.length) return

                    const data = dataLines.join('\n')
                    if (data === '[DONE]') return 'DONE'

                    let parsed
                    try {
                        parsed = JSON.parse(data)
                    } catch (error) {
                        console.error('Invalid SSE JSON:', data, error)
                        return
                    }

                    if (typeof parsed.content === 'string') {
                        this.streamingText += parsed.content
                    }

                    if (parsed.conversation_id) {
                        const previousId = this.conversationId
                        this.conversationId = parsed.conversation_id

                        if (previousId !== this.conversationId) {
                            this.$wire.dispatch('conversation-saved', {
                                conversationId: this.conversationId,
                            })
                        }
                    }

                    if (parsed.error) {
                        serverError = true
                        dispatchError(parsed.error, Boolean(parsed.partial || this.streamingText))
                        return 'ERROR'
                    }
                }

                let streamFinished = false
                while (!streamFinished) {
                    const { done, value } = await this.reader.read()

                    if (done) {
                        streamFinished = true
                    } else {
                        buffer += decoder.decode(value, { stream: true })
                    }

                    const events = buffer.split(/\r?\n\r?\n/)
                    buffer = events.pop() ?? ''

                    for (const eventBlock of events) {
                        const result = processEvent(eventBlock)
                        if (result === 'DONE' || result === 'ERROR') {
                            streamFinished = true
                            break
                        }
                    }
                }

                buffer += decoder.decode()
                if (buffer.trim() && !serverError) {
                    if (processEvent(buffer) === 'ERROR') {
                        serverError = true
                    }
                }

                if (serverError) return
                dispatchComplete()
            } catch (error) {
                console.error('HiiAI stream error:', error)
                dispatchError(error.message || 'Connection interrupted. Please try again.', Boolean(this.streamingText))
            } finally {
                if (this.reader) {
                    try {
                        this.reader.releaseLock()
                    } catch (error) {
                        console.warn('Reader cleanup:', error)
                    }
                    this.reader = null
                }
                this.isStreaming = false
            }
        },
    }))
</script>
