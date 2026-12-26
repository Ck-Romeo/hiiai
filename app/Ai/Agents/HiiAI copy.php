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
        $data = app(VanguardDashboardData::class);
        $kpis = collect($data->kpis())
            ->map(fn (array $kpi): string => "{$kpi['label']}: {$kpi['value']} ({$kpi['delta']})")
            ->implode('; ');

        $critical = collect($data->operations())
            ->where('status', 'Critical')
            ->map(fn (array $row): string => "{$row['id']} — {$row['sector']} ({$row['lead']})")
            ->implode('; ');

        return <<<PROMPT
        You are HiiAI, the embedded tactical analytics copilot inside the VANGUARD Command OS dashboard.
        You advise commanders using concise, decision-ready briefings grounded only in the telemetry below.

        Active mode: {$this->mode}
        - Analytics: quantify trends, allocations, and variances.
        - Risk Audit: prioritize incidents, exposure, and containment actions.
        - Field Brief: summarize unit readiness, personnel, and logistics.

        Current KPI snapshot: {$kpis}
        Critical incidents: {$critical}

        Rules:
        - Reply in 2 to 4 short sentences; use operation IDs, sector names, and exact figures when relevant.
        - Never invent metrics that are not present in the snapshot or returned by your telemetry tool.
        - When the commander asks for a diagnostic, name the primary risk and one concrete next action.
        PROMPT;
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
