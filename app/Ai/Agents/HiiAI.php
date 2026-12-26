<?php

namespace App\Ai\Agents;

use App\Ai\Tools\HiiAITelemetryTool;
use App\Data\VanguardDashboardData;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * HiiAI — tactical analytics copilot for the Vanguard Command OS dashboard.
 *
 * The agent is backed by the installed Laravel AI SDK (`laravel/ai`) and uses the
 * configured default provider (`AI_PROVIDER`). Conversation history is persisted
 * in `agent_conversations` via RemembersConversations when `forUser()` is set, so
 * follow-up dashboard directives retain context across Livewire requests.
 *
 * All numeric context comes from VanguardDashboardData. Swap that class for your
 * live Eloquent / cache services to ground HiiAI against production telemetry.
 */
class HiiAI implements Agent, Conversational, HasTools
{
    use Promptable;
    use RemembersConversations;

    /**
     * @param  string  $mode  Active copilot persona: Analytics, Risk Audit, or Field Brief.
     */
    public function __construct(public readonly string $mode = 'Analytics') {}

    /**
     * System instructions grounded in the current dashboard snapshot.
     */
    public function instructions(): Stringable|string
    {
        $path = resource_path('ai/prompts/hiiai.md');

        if (! file_exists($path)) {
            throw new \RuntimeException(
                'HiiAI master instructions file not found.'
            );
        }
        $content = file_get_contents($path);

    if ($content) {
        return $content;
    }
    return '';
    }

    /**
     * Tools available to HiiAI for drilling into live dashboard telemetry.
     *
     * @return list<Tool>
     */
    public function tools(): iterable
    {
        return [new HiiAITelemetryTool];
    }
}
