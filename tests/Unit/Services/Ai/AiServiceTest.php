<?php

use App\Services\Ai\AiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

uses(Tests\TestCase::class);

it('sends chat completions to the configured AI gateway', function () {
    config()->set('ai.api_key', 'test-gateway-key');
    config()->set('ai.base_url', 'https://gateway.example.test/v1');
    config()->set('ai.model', 'test-chat-model');
    Http::preventStrayRequests();
    Http::fake([
        'https://gateway.example.test/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'Hello!']]],
            'usage' => ['prompt_tokens' => 3, 'completion_tokens' => 1],
        ]),
    ]);

    $result = app(AiService::class)->chat(
        [['role' => 'user', 'content' => 'hi']],
        [],
        fn (string $chunk): null => null,
    );

    expect($result['content'])->toBe('Hello!');
    Http::assertSent(
        fn (Request $request): bool =>
        $request->url() === 'https://gateway.example.test/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer test-gateway-key')
        && $request['model'] === 'test-chat-model'
    );
});

it('retries a completion after the provider rate limit delay', function () {
    config()->set('ai.base_url', 'https://api.groq.com/openai/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::sequence()
            ->push(['error' => ['message' => 'Rate limit reached. Please try again in 0.001s.']], 429)
            ->push([
                'choices' => [['message' => ['content' => 'Hello!']]],
                'usage' => ['prompt_tokens' => 3, 'completion_tokens' => 1],
            ]),
    ]);
    Sleep::fake();

    $chunks = [];
    try {
        $result = app(AiService::class)->chat(
            [['role' => 'user', 'content' => 'hi']],
            [],
            function (string $chunk) use (&$chunks): void {
                $chunks[] = $chunk;
            },
        );

        expect($result['content'])->toBe('Hello!')
            ->and($chunks)->toBe(['Hello!']);
        Http::assertSentCount(2);
        Sleep::assertSleptTimes(1);
    } finally {
        Sleep::fake(false);
    }
});
