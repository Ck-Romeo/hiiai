<?php

namespace App\Http\Controllers;

use App\Ai\Agents\HiiAI;
use Illuminate\Http\Request;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Laravel\Ai\Streaming\Events\TextDelta;

class StreamController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id'=>['nullable','string'],
        ]);

        $message = $request->input('message');
        $conversationId = $request->input('conversation_id'); $user=$request->user();

        \Log::debug('AI conversation ID request returned', [
                    'conversation_id'=>$conversationId,
                ]);

        return response()->stream(function () use ($message, $conversationId,$user) {
            try {
                $agent = new HiiAI();
               

                //check if there's existing coversation
                if($conversationId){
                    $agent->continue($conversationId, as: $user);
                }else{
                    $agent->forUser($user);
                }
                $stream = $agent->stream(
                    $message,
                    model: 'gemini-3.5-flash-lite',
                    timeout: 120
                );

                foreach ($stream as $event) {
                    if ($event instanceof TextDelta) {
                        echo 'data: ' . json_encode([
                            'content' => $event->delta,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                        if (ob_get_level() > 0) {
                            ob_flush();
                        }

                        flush();
                    }
                }

            
                $stream->then(function(StreamedAgentResponse $response){

                \Log::debug('AI stream conversation returned', [
                    'conversation_id'=>$response->conversationId,
                ]);

                    echo 'data: ' . json_encode([
                            'conversation_id' => $response->conversationId,
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                        if (ob_get_level() > 0) {
                            ob_flush();
                        }

                        flush();

                });


            } catch (\Throwable $e) {
                report($e);

                echo 'data: ' . json_encode([
                    'error' => 'Something went wrong, please try again.',
                ]) . "\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            }

            echo "data: [DONE]\n\n";

            if (ob_get_level() > 0) {
                ob_flush();
            }

            flush();

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
