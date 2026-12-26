<?php

namespace App\Ai\Tools;

use App\Data\VanguardDashboardData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/**
 * HiiAI telemetry lookup tool.
 *
 * Exposes the same dashboard data sources used by the Livewire charts/tables to
 * the agent so its answers stay consistent with what the commander sees on screen.
 */
readonly class HiiAITelemetryTool implements Tool
{
    /**
     * Describe when HiiAI should call this tool.
     */
    public function description(): string
    {
        return 'Look up current Vanguard dashboard telemetry, including KPIs, operations ledger, and unit readiness.';
    }

    /**
     * Execute a scoped telemetry lookup.
     */
    public function handle(Request $request): string
    {
        $query = strtolower((string) $request->string('query'));
        $data = app(VanguardDashboardData::class);

        $payload = match (true) {
            str_contains($query, 'incident'), str_contains($query, 'critical'), str_contains($query, 'operation') => [
                'operations' => $data->operations(),
                'kpis' => $data->kpis(),
            ],
            str_contains($query, 'burn'), str_contains($query, 'expenditure'), str_contains($query, 'budget') => [
                'kpis' => $data->kpis(),
                'barChart' => $data->barChart(),
                'allocation' => $data->allocation(),
            ],
            str_contains($query, 'unit'), str_contains($query, 'readiness'), str_contains($query, 'division') => [
                'readinessMatrix' => $data->readinessMatrix(),
            ],
            default => [
                'kpis' => $data->kpis(),
                'criticalOperations' => array_values(array_filter(
                    $data->operations(),
                    fn (array $row): bool => $row['status'] === 'Critical',
                )),
                'readinessMatrix' => $data->readinessMatrix(),
            ],
        };

        return json_encode($payload, JSON_THROW_ON_ERROR);
    }

    /**
     * Define the tool's JSON schema for the AI provider.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Short description of the telemetry being requested.')->required(),
        ];
    }
}
