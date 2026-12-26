<?php

declare(strict_types=1);

namespace App\Services\AiMailing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * Optional path: upload a Skill zip to Anthropic Skills API (POST /v1/skills).
 *
 * Skills API is GA (no beta header required as of Aug 2026). Paste of an
 * existing skill_id remains the MVP that always works without upload.
 */
class AnthropicSkillUploader
{
    /**
     * @return array{skill_id: string, display_name: string|null, latest_version: string|null}
     */
    public function uploadZip(UploadedFile $zip, ?string $displayName = null): array
    {
        $apiKey = config('services.anthropic.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException(
                __('AI mailing is not configured. Set ANTHROPIC_API_KEY in your .env.')
            );
        }

        $extracted = $this->extractSkillFiles($zip);

        try {
            $request = Http::baseUrl(rtrim((string) config('services.anthropic.base_url'), '/'))
                ->timeout((int) config('services.anthropic.timeout', 90))
                ->acceptJson()
                ->withHeaders($this->headers($apiKey));

            foreach ($extracted['files'] as $relativePath => $absolutePath) {
                $request = $request->attach(
                    'files[]',
                    (string) file_get_contents($absolutePath),
                    $relativePath
                );
            }

            $fields = [];
            if (is_string($displayName) && trim($displayName) !== '') {
                $fields['display_name'] = trim($displayName);
            }

            $response = $request->post('/v1/skills', $fields)->throw();
        } catch (ConnectionException $e) {
            throw new RuntimeException(__('Could not reach Anthropic. Try again in a moment.'), 0, $e);
        } catch (RequestException $e) {
            $status = $e->response?->status();
            $body = $e->response?->json();
            $apiMessage = is_array($body)
                ? (string) (data_get($body, 'error.message') ?: data_get($body, 'message') ?: '')
                : '';

            report($e);

            throw new RuntimeException(
                $apiMessage !== ''
                    ? __('Anthropic skill upload failed (:status): :message', [
                        'status' => $status ?? 'unknown',
                        'message' => $apiMessage,
                    ])
                    : __('Anthropic skill upload failed (:status). You can still paste a skill_id instead.', [
                        'status' => $status ?? 'unknown',
                    ]),
                0,
                $e
            );
        } finally {
            $this->cleanupDirectory($extracted['root']);
        }

        $json = $response->json();
        $skillId = (string) (data_get($json, 'id') ?: data_get($json, 'skill_id') ?: '');

        if ($skillId === '') {
            throw new RuntimeException(__('Anthropic did not return a skill id. Paste a skill_id instead.'));
        }

        return [
            'skill_id' => $skillId,
            'display_name' => data_get($json, 'display_name') ? (string) data_get($json, 'display_name') : null,
            'latest_version' => (string) (
                data_get($json, 'latest_version_id')
                ?: data_get($json, 'latest_version')
                ?: 'latest'
            ),
        ];
    }

    /**
     * @return array{root: string, files: array<string, string>}
     */
    private function extractSkillFiles(UploadedFile $zip): array
    {
        if ($zip->getClientOriginalExtension() !== 'zip' && $zip->getMimeType() !== 'application/zip') {
            // Allow octet-stream from some browsers; still require .zip name.
            if (! str_ends_with(strtolower($zip->getClientOriginalName()), '.zip')) {
                throw new RuntimeException(__('Upload a .zip that contains SKILL.md at the skill root.'));
            }
        }

        $tmpRoot = sys_get_temp_dir().'/sendportal-skill-'.uniqid('', true);
        if (! mkdir($tmpRoot, 0700, true) && ! is_dir($tmpRoot)) {
            throw new RuntimeException(__('Could not create a temp folder for the skill zip.'));
        }

        $archive = new ZipArchive();
        $opened = $archive->open($zip->getRealPath() ?: $zip->getPathname());

        if ($opened !== true) {
            $this->cleanupDirectory($tmpRoot);
            throw new RuntimeException(__('Could not open the skill zip.'));
        }

        $archive->extractTo($tmpRoot);
        $archive->close();

        $skillRoot = $this->locateSkillRoot($tmpRoot);

        if ($skillRoot === null) {
            $this->cleanupDirectory($tmpRoot);
            throw new RuntimeException(
                __('Zip must contain a SKILL.md (at the root or one top-level folder). Paste skill_id if upload is awkward.')
            );
        }

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($skillRoot, \FilesystemIterator::SKIP_DOTS)
        );

        $skillBase = basename($skillRoot);

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $absolute = $file->getPathname();
            $relativeInside = ltrim(str_replace($skillRoot, '', $absolute), DIRECTORY_SEPARATOR);
            // Anthropic expects files under one top-level directory name.
            $relative = $skillBase.'/'.str_replace(DIRECTORY_SEPARATOR, '/', $relativeInside);
            $files[$relative] = $absolute;
        }

        if ($files === []) {
            $this->cleanupDirectory($tmpRoot);
            throw new RuntimeException(__('Skill zip contained no files.'));
        }

        return [
            'root' => $tmpRoot,
            'files' => $files,
        ];
    }

    private function locateSkillRoot(string $tmpRoot): ?string
    {
        if (is_file($tmpRoot.'/SKILL.md')) {
            return $tmpRoot;
        }

        $entries = array_values(array_filter(scandir($tmpRoot) ?: [], static function (string $name): bool {
            return $name !== '.' && $name !== '..';
        }));

        if (count($entries) === 1) {
            $only = $tmpRoot.'/'.$entries[0];
            if (is_dir($only) && is_file($only.'/SKILL.md')) {
                return $only;
            }
        }

        foreach ($entries as $entry) {
            $path = $tmpRoot.'/'.$entry;
            if (is_dir($path) && is_file($path.'/SKILL.md')) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $apiKey): array
    {
        $headers = [
            'x-api-key' => $apiKey,
            'anthropic-version' => (string) config('services.anthropic.version'),
        ];

        // Optional: only set if explicitly configured (Skills are GA; beta not required).
        $beta = config('services.anthropic.skills_beta');
        if (is_string($beta) && trim($beta) !== '') {
            $headers['anthropic-beta'] = trim($beta);
        }

        return $headers;
    }

    private function cleanupDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($directory);
    }
}
