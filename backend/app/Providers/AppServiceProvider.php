<?php

namespace App\Providers;

use Anthropic\Client;
use App\Llm\ClaudeClassifier;
use App\Llm\LeadClassifier;
use App\Llm\MockClassifier;
use GuzzleHttp\Client as Guzzle;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LeadClassifier::class, fn () => match (config('leads.llm.driver')) {
            'mock' => new MockClassifier,
            'claude' => new ClaudeClassifier($this->claude(), config('leads.llm.model')),
            default => throw new InvalidArgumentException('LLM_DRIVER must be "mock" or "claude"'),
        });
    }

    private function claude(): Client
    {
        $key = config('leads.llm.api_key') ?: throw new InvalidArgumentException('LLM_DRIVER=claude needs ANTHROPIC_API_KEY');

        return new Client(apiKey: $key, requestOptions: [
            'transporter' => new Guzzle(['timeout' => config('leads.llm.timeout')]),
            // The queue already retries with longer pauses.
            'maxRetries' => 0,
        ]);
    }
}
