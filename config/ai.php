<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| AI Chat Assistant Configuration
|--------------------------------------------------------------------------
| The assistant uses an OpenAI-compatible chat completions endpoint.
| AI_GATEWAY_* settings take precedence; GROQ_* remain as a fallback for
| existing installations.
*/

return [

    // 'api_key'  => env('AI_GATEWAY_API_KEY', env('GROQ_API_KEY', '')),
    // 'base_url' => env('AI_GATEWAY_BASE_URL', env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1')),
    // 'model'    => env('AI_GATEWAY_MODEL', env('GROQ_MODEL', 'llama-3.3-70b-versatile')),

    'api_key'  => env('AI_GATEWAY_API_KEY'),
    'base_url' => env('AI_GATEWAY_BASE_URL'),
    'model'    => env('AI_GATEWAY_MODEL'),

    /*
     * Maximum tokens for the completion response.
     */
    'max_tokens' => (int) env('GROQ_MAX_TOKENS', 1024),

    /*
     * Temperature: 0 = deterministic/factual, 1 = creative.
     */
    'temperature' => (float) env('GROQ_TEMPERATURE', 0.3),

    /*
     * HTTP timeout for streaming requests (seconds).
     * Groq is very fast so 30s is plenty.
     */
    'timeout' => 30,

];
