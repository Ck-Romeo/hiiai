<?php

namespace App\Data;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Models\Conversation;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Database-backed helpers for HiiAI conversations and their documents.
 *
 * AI Interactions and the AI Research documents panel read directly from
 * `agent_conversations` and `agent_conversation_messages`. Attachment entries
 * stay in the Laravel AI SDK `File::fromArray()` format so conversation
 * replay remains intact while also carrying document metadata.
 */
readonly class HiiAiConversationData
{
    /** @return array<int, array{id: string, title: string, time: string}> */
    public function conversations(int $limit = 30): array
    {
        // TODO: Scope by institution/participant once multi-tenant clearance is enforced.
        return DB::table(config('ai.conversations.tables.conversations', 'agent_conversations'))
            ->latest('updated_at')
            ->limit($limit)
            ->get(['id', 'title', 'updated_at'])
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'title' => Str::limit(trim((string) $row->title) ?: 'New Conversation', 36),
                'time' => Carbon::parse($row->updated_at)->format('M j, H:i'),
            ])
            ->all();
    }

    /** @return array<int, array{role: string, text: string, mode: string, time: string, streaming: bool, attachments: array<int, string>}> */
    public function messages(string $conversationId): array
    {
        return DB::table(config('ai.conversations.tables.messages', 'agent_conversation_messages'))
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['role', 'content', 'attachments', 'created_at'])
            ->map(fn (object $row): array => [
                'role' => $row->role,
                'text' => (string) $row->content,
                'mode' => $row->role === 'user' ? 'You' : 'Analytics',
                'time' => Carbon::parse($row->created_at)->format('H:i'),
                'streaming' => false,
                'attachments' => collect($this->decodeAttachments((string) $row->attachments))
                    ->pluck('name')
                    ->filter()
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /** @return array<int, array{id: string, name: string, extension: string, origin: string, mime: string, size: string, time: string, disk: string, path: string}> */
    public function documents(string $conversationId): array
    {
        $rows = DB::table(config('ai.conversations.tables.messages', 'agent_conversation_messages'))
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'role', 'attachments', 'created_at']);

        $documents = [];

        foreach ($rows as $row) {
            foreach ($this->decodeAttachments((string) $row->attachments) as $index => $attachment) {
                if (! isset($attachment['name']) || ! is_string($attachment['name'])) {
                    continue;
                }

                $name = basename($attachment['name']);
                $origin = $row->role === 'user' ? 'Sent' : 'Generated';
                $size = $attachment['size'] ?? null;

                $documents[] = [
                    'id' => $row->id.'-'.$index,
                    'name' => $name,
                    'extension' => strtoupper(pathinfo($name, PATHINFO_EXTENSION) ?: 'FILE'),
                    'origin' => $origin,
                    'mime' => (string) ($attachment['mime'] ?? 'application/octet-stream'),
                    'size' => is_numeric($size) ? $this->formatSize((int) $size) : '—',
                    'time' => Carbon::parse($row->created_at)->format('H:i'),
                    'disk' => (string) ($attachment['disk'] ?? 'local'),
                    'path' => (string) ($attachment['path'] ?? ''),
                ];
            }
        }

        return array_values($documents);
    }

    /**
     * Persist uploaded files so the AI SDK can rehydrate them as stored documents.
     *
     * @param  array<int, UploadedFile>  $uploads
     * @return array<int, array<string, mixed>>
     */
    public function storeUploadedAttachments(string $conversationId, array $uploads): array
    {
        $descriptors = [];

        foreach ($uploads as $upload) {
            $original = $upload->getClientOriginalName();
            $extension = pathinfo($original, PATHINFO_EXTENSION);
            $basename = Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'document';
            $fileName = Str::random(8).'-'.$basename.($extension !== '' ? '.'.$extension : '');

            $path = $upload->storeAs('hiiai/attachments/'.$conversationId, $fileName, 'local');

            $descriptors[] = [
                'type' => 'stored-document',
                'name' => $original,
                'path' => $path,
                'disk' => 'local',
                'mime' => $upload->getClientMimeType() ?: 'application/octet-stream',
                'size' => $upload->getSize(),
            ];
        }

        return $descriptors;
    }

    /**
     * Attach sent file descriptors to the latest user message of a conversation.
     *
     * @param  array<int, array<string, mixed>>  $descriptors
     */
    public function attachSentDescriptors(string $conversationId, array $descriptors): void
    {
        $this->appendAttachments($conversationId, 'user', $descriptors);
    }

    /**
     * Save an AI reply as a downloadable brief attached to its assistant message.
     */
    public function attachGeneratedBrief(string $conversationId, string $text): void
    {
        if (trim($text) === '') {
            return;
        }

        $name = 'HiiAI-Brief-'.now()->format('Ymd-His').'.md';
        $path = Storage::disk('local')->put("hiiai/documents/{$conversationId}/{$name}", $text);

        $this->appendAttachments($conversationId, 'assistant', [[
            'type' => 'stored-document',
            'name' => $name,
            'path' => $path,
            'disk' => 'local',
            'mime' => 'text/markdown',
            'size' => strlen($text),
            'generated' => true,
        ]]);
    }

    /**
     * @param  array{path?: string, disk?: string}  $document
     */
    public function documentContent(array $document): ?string
    {
        if (empty($document['path'])) {
            return null;
        }

        $disk = Storage::disk($document['disk'] ?? 'local');

        return $disk->exists($document['path']) ? $disk->get($document['path']) : null;
    }

    /**
     * Ensure a conversation row exists before attaching files to a new chat.
     */
    public function ensureConversation(?string $conversationId, ?object $user, ?string $title = null): string
    {
        $table = config('ai.conversations.tables.conversations', 'agent_conversations');

        if ($conversationId && DB::table($table)->where('id', $conversationId)->exists()) {
            return $conversationId;
        }

        $id = $conversationId ?: (string) Str::uuid7();
        $now = now();

        DB::table($table)->insert([
            'id' => $id,
            'participant_type' => $user ? Conversation::participantType($user) : null,
            'participant_id' => $user ? Conversation::participantKey($user) : null,
            'title' => $title ? Str::limit($title, 60) : 'New AI Research',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    /**
     * @param  array<int, array<string, mixed>>  $descriptors
     */
    private function appendAttachments(string $conversationId, string $role, array $descriptors): void
    {
        if ($descriptors === []) {
            return;
        }

        $table = config('ai.conversations.tables.messages', 'agent_conversation_messages');

        $message = DB::table($table)
            ->where('conversation_id', $conversationId)
            ->where('role', $role)
            ->latest('created_at')
            ->latest('id')
            ->first(['id', 'attachments']);

        if (! $message) {
            return;
        }

        $attachments = array_merge(
            $this->decodeAttachments((string) $message->attachments),
            $descriptors,
        );

        DB::table($table)
            ->where('id', $message->id)
            ->update(['attachments' => json_encode($attachments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    /** @return array<int, array<string, mixed>> */
    private function decodeAttachments(string $json): array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded) && array_is_list($decoded) ? $decoded : [];
    }

    private function formatSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return max(1, $bytes).' B';
    }
}
