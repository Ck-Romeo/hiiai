<?php

namespace App\Http\Controllers;

use App\Ai\Agents\HiiAI;
use App\Data\HiiAiConversationData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\StreamErrorException;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Laravel\Ai\Streaming\Events\TextDelta;
use Throwable;

class StreamController extends Controller
{
    public function __invoke(Request $request)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'string', 'max:255'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*.name' => ['required', 'string', 'max:255'],
            'attachments.*.path' => ['required', 'string', 'max:512'],
            'attachments.*.disk' => ['required', 'string', 'max:50'],
            'attachments.*.type' => ['required', 'string', 'in:stored-document'],
            'attachments.*.mime' => ['nullable', 'string', 'max:150'],
            'attachments.*.size' => ['nullable', 'integer', 'min:0'],
        ]);

        $message = $validated['message'];
        $conversationId = $validated['conversation_id'] ?? null;
        $attachments = $validated['attachments'] ?? [];
        $user = $request->user();

        return response()->stream(function () use (
            $message,
            $conversationId,
            $attachments,
            $user
        ) {
            // Prevent PHP from terminating long-running AI streams.
            set_time_limit(0);

            // Disable PHP output compression for immediate SSE delivery.
            @ini_set('zlib.output_compression', '0');

            $hasStreamedContent = false;
            $completedConversationId = null;
            $streamedText = '';

            /**
             * Send an SSE event to the frontend.
             */
            $send = function (array $payload): bool {
                if (connection_aborted()) {
                    return false;
                }

                echo 'data: '.json_encode(
                    $payload,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                )."\n\n";

                if (ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();

                return ! connection_aborted();
            };

            try {
                Log::debug('HiiAI stream started', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversationId,
                ]);

                $agent = new HiiAI;

                // Continue an existing conversation or start a new one.
                if ($conversationId) {
                    $agent->continue($conversationId, as: $user);
                } else {
                    $agent->forUser($user);
                }

                $stream = $agent->stream(
                    $message,
                    model: 'gemini-3.5-flash-lite',
                    timeout: 120
                );

                /**
                 * IMPORTANT:
                 * Register the callback BEFORE iterating.
                 *
                 * Laravel invokes this callback after successful
                 * completion of the streamed response.
                 */
                $stream->then(
                    function (StreamedAgentResponse $response) use (
                        &$completedConversationId
                    ) {
                        $completedConversationId = $response->conversationId;

                        Log::debug('HiiAI stream completed', [
                            'conversation_id' => $completedConversationId,
                        ]);
                    }
                );

                // Stream the generated text to the frontend.
                foreach ($stream as $event) {

                    if (connection_aborted()) {
                        Log::info('HiiAI client disconnected', [
                            'user_id' => $user->id,
                            'conversation_id' => $conversationId,
                        ]);

                        return;
                    }

                    if ($event instanceof TextDelta) {

                        $hasStreamedContent = true;
                        $streamedText .= $event->delta;

                        if (! $send([
                            'content' => $event->delta,
                        ])) {
                            return;
                        }
                    }
                }

                // Only send completion information after successful streaming.
                $finalConversationId = $completedConversationId
                    ?: $conversationId;

                if ($finalConversationId) {
                    $conversationData = new HiiAiConversationData;
                    $conversationData->attachSentDescriptors($finalConversationId, $attachments);

                    if ($streamedText !== '') {
                        $conversationData->attachGeneratedBrief($finalConversationId, $streamedText);
                    }

                    $send([
                        'conversation_id' => $finalConversationId,
                    ]);
                }

                Log::info('HiiAI response successfully delivered', [
                    'user_id' => $user->id,
                    'conversation_id' => $finalConversationId,
                    'partial' => false,
                ]);

            } catch (StreamErrorException $e) {

                // Gemini may fail after sending some response chunks.
                Log::warning('HiiAI provider streaming failure', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversationId,
                    'partial_response' => $hasStreamedContent,
                    'exception' => get_class($e),
                    'error' => $e->getMessage(),
                ]);

                $error = strtolower($e->getMessage());

                $retryable = str_contains($error, 'high demand')
                    || str_contains($error, 'rate limit')
                    || str_contains($error, 'overload')
                    || str_contains($error, 'temporar')
                    || str_contains($error, 'timeout')
                    || str_contains($error, 'unavailable')
                    || str_contains($error, '429')
                    || str_contains($error, '502')
                    || str_contains($error, '503')
                    || str_contains($error, '504');

                $send([
                    'error' => $hasStreamedContent
                        ? 'The AI provider interrupted the response. The displayed text may be incomplete. Please retry.'
                        : 'HiiAI is temporarily unable to generate a response. Please try again shortly.',

                    'code' => 'AI_STREAM_INTERRUPTED',
                    'retryable' => $retryable,
                    'partial' => $hasStreamedContent,
                    'conversation_id' => $conversationId,
                ]);

            } catch (Throwable $e) {

                report($e);

                Log::error('HiiAI unexpected streaming failure', [
                    'user_id' => $user->id,
                    'conversation_id' => $conversationId,
                    'partial_response' => $hasStreamedContent,
                    'exception' => get_class($e),
                    'error' => $e->getMessage(),
                ]);

                $send([
                    'error' => $hasStreamedContent
                        ? 'The response was interrupted. Some content may be incomplete.'
                        : 'Something went wrong while generating your response. Please try again.',

                    'code' => 'AI_STREAM_ERROR',
                    'retryable' => true,
                    'partial' => $hasStreamedContent,
                    'conversation_id' => $conversationId,
                ]);
            }

            // Signal the frontend that this stream has terminated.
            if (! connection_aborted()) {
                echo "data: [DONE]\n\n";

                if (ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();
            }

        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
