<?php

use App\Ai\Agents\HiiAI;
use App\Ai\Tools\HiiAITelemetryTool;
use Laravel\Ai\Tools\Request;

test('HiiAI exposes grounded instructions and telemetry tools', function () {
    $agent = HiiAI::make(mode: 'Risk Audit');

    expect((string) $agent->instructions())
        ->toContain('You are HiiAI')
        ->toContain('Active mode: Risk Audit')
        ->toContain('OP-8842');

    expect(iterator_to_array($agent->tools()))
        ->toHaveCount(1)
        ->and(collect($agent->tools())->first())->toBeInstanceOf(HiiAITelemetryTool::class);

    $tool = new HiiAITelemetryTool;
    $payload = json_decode($tool->handle(new Request(['query' => 'critical incidents'])), true, 512, JSON_THROW_ON_ERROR);

    expect($payload)->toHaveKeys(['operations', 'kpis'])
        ->and($payload['operations'])->not->toBeEmpty();
});
