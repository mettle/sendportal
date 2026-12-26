<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Anthropic (Claude) — AI mailing generator
    |--------------------------------------------------------------------------
    |
    | Used by the in-app “AI mailing” panel on templates/campaigns.
    | Put the real key only in .env; never commit it.
    |
    */

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
        // Skills / Messages with container.skills work without a beta header (GA).
        // Docs for Skills use anthropic-version 2026-10-21.
        'version' => env('ANTHROPIC_VERSION', '2026-10-21'),
        // claude-sonnet-4-5-20250929 retired 2026-11-30 → 404 not_found_error.
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
        'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 4096),
        // Skills + code_execution need far more output headroom (tool loop then final JSON).
        'skill_max_tokens' => (int) env('ANTHROPIC_SKILL_MAX_TOKENS', 16000),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 90),
        'skill_timeout' => (int) env('ANTHROPIC_SKILL_TIMEOUT', 360),
        // Server tool used when a Skill is selected (required by Skills on Messages API).
        'code_execution_tool' => env('ANTHROPIC_CODE_EXECUTION_TOOL', 'code_execution_20250825'),
        // Optional legacy beta (e.g. skills-2025-10-02). Leave empty for GA shapes.
        'skills_beta' => env('ANTHROPIC_SKILLS_BETA'),
    ],

];
