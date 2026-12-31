<?php

namespace App\Ai\Agents;

use App\Ai\Tools\GetDateTime;
use App\Ai\Tools\HiiAITelemetryTool;
use App\Ai\Tools\SearchOrders;
use App\Ai\Tools\SearchProducts;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\WebSearch;
use RuntimeException;
use Stringable;

#[MaxSteps('5')]
class HiiAI implements Agent, Conversational, HasTools
{
    use Promptable;
    use RemembersConversations;

    public function __construct(
        public readonly string $mode = ''
    ) {}

    public function instructions(): Stringable|string
    {
        $path = resource_path('ai/prompts/hiiai-command.md');

        if (! is_file($path)) {
            throw new RuntimeException(
                'HiiAI master instructions file not found.'
            );
        }

        $content = file_get_contents($path);

        if ($content === false || trim($content) === '') {
            throw new RuntimeException(
                'HiiAI master instructions file is empty or unreadable.'
            );
        }

        return $content;
    }

    /**
     * @return iterable<Tool>
     */
    public function tools(): iterable
    {
        return [
            new HiiAITelemetryTool(),
            new GetDateTime,
            new SearchProducts,
            new SearchOrders,
            // new WebSearch,
    //         (new WebSearch)->location(
    // country: 'NG'
    // )
        ];
    }
}
