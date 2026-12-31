<?php

use App\Ai\Agents\HiiAI;
use App\Ai\Tools\HiiAITelemetryTool;
use Laravel\Ai\Tools\Request;

test('HiiAI exposes grounded instructions and telemetry tools', function () {
    $agent = HiiAI::make();

    expect((string) $agent->instructions())
        ->toContain('HiiAI Command')
        ->toContain('Private Military, Defence and Law-Enforcement Enterprise AI Assistant');

    $tools = iterator_to_array($agent->tools());

    expect($tools)->toHaveCount(4)
        ->and($tools[0])->toBeInstanceOf(HiiAITelemetryTool::class);

    $tool = new HiiAITelemetryTool;
    $payload = json_decode($tool->handle(new Request(['query' => 'critical incidents'])), true, 512, JSON_THROW_ON_ERROR);

    expect($payload)->toHaveKeys(['operations', 'kpis'])
        ->and($payload['operations'])->not->toBeEmpty();
});
