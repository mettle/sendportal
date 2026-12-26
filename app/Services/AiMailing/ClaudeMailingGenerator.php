<?php

declare(strict_types=1);

namespace App\Services\AiMailing;

use App\AiMailing\Models\AiSkill;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class ClaudeMailingGenerator
{
    /**
     * @param  array{brief: string, tone?: string|null, language?: string|null, skill?: AiSkill|null}  $input
     * @return array{subject: string, html: string}
     */
    public function generate(array $input): array
    {
        $apiKey = config('services.anthropic.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException(
                __('AI mailing is not configured. Set ANTHROPIC_API_KEY in your .env.')
            );
        }

        $brief = trim((string) ($input['brief'] ?? ''));
        $tone = trim((string) ($input['tone'] ?? ''));
        $language = trim((string) ($input['language'] ?? 'en'));
        $skill = $input['skill'] ?? null;

        if ($brief === '') {
            throw new RuntimeException(__('A brief is required.'));
        }

        if ($skill !== null && ! $skill instanceof AiSkill) {
            throw new RuntimeException(__('Invalid AI skill selection.'));
        }

        $usingSkill = $skill instanceof AiSkill;
        $maxTokens = $usingSkill
            ? (int) config('services.anthropic.skill_max_tokens', 16000)
            : (int) config('services.anthropic.max_tokens', 4096);
        $timeout = $usingSkill
            ? (int) config('services.anthropic.skill_timeout', 300)
            : (int) config('services.anthropic.timeout', 90);

        // Avoid PHP/cURL cutting the Anthropic call before Laravel's Http timeout.
        $phpBudget = max(120, $timeout + 60);
        @set_time_limit($phpBudget);
        @ini_set('max_execution_time', (string) $phpBudget);
        @ini_set('default_socket_timeout', (string) $phpBudget);

        $payload = [
            'model' => config('services.anthropic.model'),
            'max_tokens' => max(256, $maxTokens),
            'system' => $this->systemPrompt($usingSkill),
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $this->userPrompt($brief, $tone, $language, $skill),
                ],
            ],
        ];

        // When a skill is selected: Messages API container.skills + code_execution tool.
        // With no skill, keep prompt-only behavior (PR #5).
        if ($usingSkill) {
            $payload['container'] = [
                'skills' => [
                    $skill->toContainerSkill(),
                ],
            ];
            $payload['tools'] = [
                [
                    'type' => (string) config(
                        'services.anthropic.code_execution_tool',
                        'code_execution_20250825'
                    ),
                    'name' => 'code_execution',
                ],
            ];
        }

        $baseUrl = rtrim((string) config('services.anthropic.base_url'), '/');

        try {
            $response = Http::baseUrl($baseUrl)
                ->connectTimeout(30)
                ->timeout(max(30, $timeout))
                ->acceptJson()
                ->withHeaders($this->requestHeaders($apiKey, $usingSkill))
                ->post('/v1/messages', $payload)
                ->throw();
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('Could not reach Anthropic. Try again in a moment.'), 0, $e);
        } catch (RequestException $e) {
            $status = $e->response?->status();
            $apiMessage = $this->safeAnthropicErrorMessage($e);

            // Never surface the API key; keep error text short for the UI.
            if ($status === 401 || $status === 403) {
                throw new RuntimeException(__('Anthropic rejected the API key. Check ANTHROPIC_API_KEY.'), 0, $e);
            }

            if ($status === 429) {
                throw new RuntimeException(__('Anthropic rate limit hit. Wait a moment and try again.'), 0, $e);
            }

            report($e);

            if ($apiMessage !== '') {
                throw new RuntimeException(
                    __('Anthropic request failed (:status): :message', [
                        'status' => $status ?? 'unknown',
                        'message' => $apiMessage,
                    ]),
                    0,
                    $e
                );
            }

            throw new RuntimeException(
                __('Anthropic request failed (:status).', ['status' => $status ?? 'unknown']),
                0,
                $e
            );
        }

        $body = $response->json();
        $parsed = $this->parseResponseContent($body, $apiKey, $baseUrl);

        $html = $this->sanitizeEmailHtml((string) ($parsed['html'] ?? ''));
        $subject = trim((string) ($parsed['subject'] ?? ''));

        if ($html === '') {
            throw new RuntimeException(__('Claude returned empty HTML. Try a clearer brief.'));
        }

        if ($subject === '') {
            $subject = Str::limit(preg_replace('/\s+/', ' ', $brief) ?? 'Newsletter', 80);
        }

        return [
            'subject' => Str::limit($subject, 200, ''),
            'html' => $html,
        ];
    }

    /**
     * Pull mailing JSON/HTML from final text and/or skill tool stdout / file outputs.
     *
     * @param  mixed  $body
     * @return array{subject?: string, html?: string}
     */
    private function parseResponseContent($body, string $apiKey, string $baseUrl): array
    {
        $candidates = $this->extractPayloadCandidates($body, $apiKey, $baseUrl);

        foreach ($candidates as $candidate) {
            try {
                $parsed = $this->parseJsonPayload($candidate);
            } catch (RuntimeException) {
                continue;
            }

            if (trim((string) ($parsed['html'] ?? '')) !== '') {
                return $parsed;
            }
        }

        $stop = is_array($body) ? (string) ($body['stop_reason'] ?? '') : '';

        if ($stop === 'max_tokens') {
            throw new RuntimeException(
                __('Claude ran out of tokens while using the skill (no finished HTML). Try again — skill runs need a higher token budget.')
            );
        }

        throw new RuntimeException(__('Could not parse Claude response. Try again.'));
    }

    /**
     * Prefer later blocks (final answer / last tool stdout) over early narration.
     *
     * @param  mixed  $body
     * @return list<string>
     */
    private function extractPayloadCandidates($body, string $apiKey, string $baseUrl): array
    {
        if (! is_array($body)) {
            return [];
        }

        $parts = $body['content'] ?? [];
        if (! is_array($parts)) {
            return [];
        }

        $candidates = [];

        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }

            $type = (string) ($part['type'] ?? '');

            if ($type === 'text' && isset($part['text'])) {
                $text = trim((string) $part['text']);
                if ($text !== '') {
                    $candidates[] = $text;
                }
            }

            // Skill code_execution / bash tool stdout often holds the final JSON.
            if (
                $type === 'bash_code_execution_tool_result'
                || $type === 'code_execution_tool_result'
                || str_ends_with($type, '_tool_result')
            ) {
                foreach ($this->toolResultStrings($part) as $toolText) {
                    $candidates[] = $toolText;
                }
            }

            // File attachments from the container (download content when present).
            $fileId = $this->findFileId($part);
            if ($fileId !== null) {
                $downloaded = $this->downloadAnthropicFile($baseUrl, $apiKey, $fileId);
                if ($downloaded !== '') {
                    $candidates[] = $downloaded;
                }
            }
        }

        // Newest first so final text / last stdout win over "Ik lees eerst…".
        return array_values(array_reverse(array_values(array_unique($candidates))));
    }

    /**
     * @param  array<string, mixed>  $part
     * @return list<string>
     */
    private function toolResultStrings(array $part): array
    {
        $out = [];
        $content = $part['content'] ?? null;

        if (is_string($content) && trim($content) !== '') {
            $out[] = trim($content);
        }

        if (is_array($content)) {
            foreach (['stdout', 'stderr', 'text', 'output'] as $key) {
                if (! empty($content[$key]) && is_string($content[$key])) {
                    $out[] = trim($content[$key]);
                }
            }

            // Nested content arrays (files / text items).
            if (isset($content['content']) && is_array($content['content'])) {
                foreach ($content['content'] as $nested) {
                    if (! is_array($nested)) {
                        continue;
                    }
                    if (($nested['type'] ?? null) === 'text' && isset($nested['text'])) {
                        $out[] = trim((string) $nested['text']);
                    }
                    if (isset($nested['stdout']) && is_string($nested['stdout'])) {
                        $out[] = trim($nested['stdout']);
                    }
                }
            }
        }

        return array_values(array_filter($out, static fn (string $s): bool => $s !== ''));
    }

    /**
     * @param  array<string, mixed>  $part
     */
    private function findFileId(array $part): ?string
    {
        foreach (['file_id', 'fileId'] as $key) {
            if (! empty($part[$key]) && is_string($part[$key])) {
                return $part[$key];
            }
        }

        $content = $part['content'] ?? null;
        if (is_array($content)) {
            if (! empty($content['file_id']) && is_string($content['file_id'])) {
                return $content['file_id'];
            }
            if (isset($content['content']) && is_array($content['content'])) {
                foreach ($content['content'] as $nested) {
                    if (is_array($nested) && ! empty($nested['file_id']) && is_string($nested['file_id'])) {
                        return $nested['file_id'];
                    }
                }
            }
        }

        return null;
    }

    private function downloadAnthropicFile(string $baseUrl, string $apiKey, string $fileId): string
    {
        $fileId = trim($fileId);
        if ($fileId === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $fileId)) {
            return '';
        }

        try {
            $response = Http::baseUrl(rtrim($baseUrl, '/'))
                ->timeout((int) config('services.anthropic.timeout', 90))
                ->withHeaders([
                    'x-api-key' => $apiKey,
                    'anthropic-version' => (string) config('services.anthropic.version'),
                ])
                ->get('/v1/files/'.$fileId.'/content');

            if (! $response->successful()) {
                return '';
            }

            return trim($response->body());
        } catch (\Throwable $e) {
            report($e);

            return '';
        }
    }

    /**
     * @return array<string, string>
     */
    private function requestHeaders(string $apiKey, bool $withSkills): array
    {
        $headers = [
            'x-api-key' => $apiKey,
            'anthropic-version' => (string) config('services.anthropic.version'),
        ];

        // Skills are GA (no beta header required). Only send if explicitly configured.
        if ($withSkills) {
            $beta = config('services.anthropic.skills_beta');
            if (is_string($beta) && trim($beta) !== '') {
                $headers['anthropic-beta'] = trim($beta);
            }
        }

        return $headers;
    }

    /**
     * Extract a short Anthropic error message without leaking secrets.
     */
    private function safeAnthropicErrorMessage(RequestException $e): string
    {
        $json = $e->response?->json();
        $message = '';

        if (is_array($json)) {
            $message = (string) (data_get($json, 'error.message') ?: data_get($json, 'message') ?: '');
        }

        $message = trim(preg_replace('/\s+/', ' ', $message) ?? '');

        if ($message === '') {
            return '';
        }

        // Never echo API keys if Anthropic ever echoed one back.
        $apiKey = (string) config('services.anthropic.api_key');
        if ($apiKey !== '') {
            $message = str_replace($apiKey, '[redacted]', $message);
        }

        return Str::limit($message, 240, '…');
    }

    private function systemPrompt(bool $withSkill): string
    {
        $skillLine = $withSkill
            ? "\nWhen a Skill is attached in the container, follow that Skill's guidance while still returning the JSON shape below."
            : '';

        return <<<PROMPT
You are an expert email marketing copywriter and HTML email developer for SendPortal.{$skillLine}
Your final answer must be valid JSON only (no markdown fences, no prose before/after) with exactly these keys:
- "subject": a concise email subject line
- "html": a complete email-safe HTML document

Email HTML rules:
- Table-based layout, max-width ~600px, centered
- Inline CSS only; no <script>, no <iframe>, no external stylesheets
- No forms, tracking pixels you invent, or remote JS
- Use web-safe fonts and solid colors suitable for email clients
- Include a simple footer with an unsubscribe link using the literal merge tag {{unsubscribe_url}}
- Optional personalization merge tags when natural: {{first_name}}, {{email}}
- Do not invent company facts beyond the brief
- Output must be ready to paste into an HTML email editor
PROMPT;
    }

    private function userPrompt(string $brief, string $tone, string $language, ?AiSkill $skill): string
    {
        $languageLabel = match (strtolower($language)) {
            'nl', 'dutch', 'nederlands' => 'Dutch (Nederlands)',
            'en', 'english' => 'English',
            default => $language !== '' ? $language : 'English',
        };

        $toneLine = $tone !== ''
            ? "Tone: {$tone}."
            : 'Tone: clear, professional, and friendly.';

        $skillLine = $skill
            ? "Use the attached Skill \"{$skill->name}\" ({$skill->anthropic_skill_id}).\n"
            : '';

        return <<<PROMPT
Write a newsletter / promotional email from this brief.
{$skillLine}
Language for subject and body: {$languageLabel}.
{$toneLine}

Brief:
{$brief}
PROMPT;
    }

    /**
     * Tolerate markdown fences, prose wrappers, embedded JSON, and HTML-only replies.
     *
     * @return array{subject?: string, html?: string}
     */
    private function parseJsonPayload(string $text): array
    {
        $candidate = trim($text);

        if ($candidate === '') {
            throw new RuntimeException(__('Could not parse Claude response. Try again.'));
        }

        foreach ($this->jsonCandidates($candidate) as $jsonCandidate) {
            $decoded = json_decode($jsonCandidate, true);

            if (! is_array($decoded)) {
                continue;
            }

            if (isset($decoded['html']) || isset($decoded['subject'])) {
                return [
                    'subject' => isset($decoded['subject']) ? (string) $decoded['subject'] : '',
                    'html' => isset($decoded['html']) ? (string) $decoded['html'] : '',
                ];
            }
        }

        $html = $this->extractHtmlDocument($candidate);

        if ($html !== '') {
            return [
                'subject' => $this->extractSubjectLine($candidate),
                'html' => $html,
            ];
        }

        throw new RuntimeException(__('Could not parse Claude response. Try again.'));
    }

    /**
     * @return list<string>
     */
    private function jsonCandidates(string $text): array
    {
        $candidates = [];
        $trimmed = trim($text);
        $candidates[] = $trimmed;

        // Whole-string fence: ```json ... ``` or ``` ... ```
        if (preg_match('/^```(?:json|html)?\s*([\s\S]*?)\s*```$/i', $trimmed, $m)) {
            $candidates[] = trim($m[1]);
        }

        // Fence anywhere in the reply (prose before/after).
        if (preg_match_all('/```(?:json)?\s*([\s\S]*?)\s*```/i', $trimmed, $matches)) {
            foreach ($matches[1] as $block) {
                $candidates[] = trim((string) $block);
            }
        }

        // First balanced {...} object in the text (embedded JSON).
        $embedded = $this->extractBalancedJsonObject($trimmed);
        if ($embedded !== null) {
            $candidates[] = $embedded;
        }

        // Prefer unique non-empty candidates in order.
        $unique = [];
        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '' || in_array($candidate, $unique, true)) {
                continue;
            }
            $unique[] = $candidate;
        }

        return $unique;
    }

    private function extractBalancedJsonObject(string $text): ?string
    {
        $start = strpos($text, '{');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escape = false;
        $length = strlen($text);

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escape) {
                    $escape = false;
                    continue;
                }
                if ($char === '\\') {
                    $escape = true;
                    continue;
                }
                if ($char === '"') {
                    $inString = false;
                }
                continue;
            }

            if ($char === '"') {
                $inString = true;
                continue;
            }

            if ($char === '{') {
                $depth++;
                continue;
            }

            if ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    private function extractHtmlDocument(string $text): string
    {
        $candidate = trim($text);

        // ```html ... ``` fence
        if (preg_match('/```html\s*([\s\S]*?)\s*```/i', $candidate, $m)) {
            $candidate = trim($m[1]);
        } elseif (preg_match('/^```\s*([\s\S]*?)\s*```$/i', $candidate, $m)) {
            $inner = trim($m[1]);
            if (stripos($inner, '<html') !== false || stripos($inner, '<table') !== false || stripos($inner, '<!doctype') !== false) {
                $candidate = $inner;
            }
        }

        if (
            stripos($candidate, '<html') !== false
            || stripos($candidate, '<!doctype html') !== false
            || stripos($candidate, '<table') !== false
            || stripos($candidate, '<body') !== false
        ) {
            // If prose wraps the HTML, prefer from the first HTML marker onward.
            foreach (['<!doctype', '<html', '<body', '<table'] as $marker) {
                $pos = stripos($candidate, $marker);
                if ($pos !== false) {
                    return trim(substr($candidate, $pos));
                }
            }

            return $candidate;
        }

        return '';
    }

    private function extractSubjectLine(string $text): string
    {
        if (preg_match('/^\s*subject\s*:\s*(.+)$/im', $text, $m)) {
            return trim((string) $m[1], " \t\"'");
        }

        return '';
    }

    private function sanitizeEmailHtml(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        // Strip executable / unsafe constructs while keeping email markup.
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? $html;
        $html = preg_replace('#<iframe\b[^>]*>.*?</iframe>#is', '', $html) ?? $html;
        $html = preg_replace('#\son[a-z]+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)#i', '', $html) ?? $html;
        $html = preg_replace('#javascript\s*:#i', '', $html) ?? $html;

        return trim($html);
    }
}
