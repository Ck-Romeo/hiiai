<?php

namespace App\Ai\Tools;

use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetDateTime implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Get current date, time and day of the week. '.
        'Use this for date related queries, when search requires current date, time and day of the week';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
       $now= Carbon::now();
       $format= $request['format'] ?? 'full';

       return match($format) {
        'date' => $now->toFormattedDateString(),
        'time' => $now->format('H:i A'),
        default => $now->format('l F j, Y - H:i A')
       };

    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'format'=>$schema->string() 
            ->enum(['full','date','time'])
            ->description('The formate of the response: full(date + time + day), date only or time only')
        ];
    }
}
