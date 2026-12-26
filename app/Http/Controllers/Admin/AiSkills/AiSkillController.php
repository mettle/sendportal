<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\AiSkills;

use App\AiMailing\Models\AiSkill;
use App\Http\Controllers\Controller;
use App\Services\AiMailing\AnthropicSkillUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AiSkillController extends Controller
{
    public function index(): View
    {
        $skills = AiSkill::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('admin.ai-skills.index', compact('skills'));
    }

    public function create(): View
    {
        return view('admin.ai-skills.create');
    }

    public function store(Request $request, AnthropicSkillUploader $uploader): RedirectResponse
    {
        $data = $this->validatedForStore($request);

        if ($request->hasFile('skill_zip')) {
            try {
                $uploaded = $uploader->uploadZip(
                    $request->file('skill_zip'),
                    $data['name'] !== '' ? $data['name'] : null
                );
            } catch (RuntimeException $e) {
                return back()
                    ->withInput()
                    ->withErrors(['skill_zip' => $e->getMessage()]);
            } catch (Throwable $e) {
                report($e);

                return back()
                    ->withInput()
                    ->withErrors([
                        'skill_zip' => __('Skill upload failed unexpectedly. You can paste a skill_id instead.'),
                    ]);
            }

            $data['anthropic_skill_id'] = $uploaded['skill_id'];

            if ($data['name'] === '' && ! empty($uploaded['display_name'])) {
                $data['name'] = $uploaded['display_name'];
            }
        }

        if ($data['name'] === '') {
            return back()
                ->withInput()
                ->withErrors(['name' => __('A label is required (or use a zip whose SKILL.md provides a name).')]);
        }

        if ($data['anthropic_skill_id'] === '') {
            return back()
                ->withInput()
                ->withErrors([
                    'anthropic_skill_id' => __('Upload a Skill zip, or paste an existing skill_id.'),
                ]);
        }

        if (AiSkill::query()->where('anthropic_skill_id', $data['anthropic_skill_id'])->exists()) {
            return back()
                ->withInput()
                ->withErrors([
                    'anthropic_skill_id' => __('This Anthropic skill_id is already registered.'),
                ]);
        }

        $skill = AiSkill::query()->create([
            'name' => $data['name'],
            'anthropic_skill_id' => $data['anthropic_skill_id'],
            'version' => $data['version'],
            'is_default' => false,
        ]);

        if ($data['is_default']) {
            AiSkill::markDefault($skill);
        }

        return redirect()
            ->route('admin.ai-skills.index')
            ->with('success', __('AI skill saved.'));
    }

    public function edit(AiSkill $aiSkill): View
    {
        return view('admin.ai-skills.edit', ['skill' => $aiSkill]);
    }

    public function update(Request $request, AiSkill $aiSkill): RedirectResponse
    {
        $data = $this->validatedForUpdate($request, $aiSkill);

        $aiSkill->update([
            'name' => $data['name'],
            'anthropic_skill_id' => $data['anthropic_skill_id'],
            'version' => $data['version'],
        ]);

        if ($data['is_default']) {
            AiSkill::markDefault($aiSkill->fresh());
        } elseif ($aiSkill->is_default) {
            $aiSkill->forceFill(['is_default' => false])->save();
        }

        return redirect()
            ->route('admin.ai-skills.index')
            ->with('success', __('AI skill updated.'));
    }

    public function destroy(AiSkill $aiSkill): RedirectResponse
    {
        $aiSkill->delete();

        return redirect()
            ->route('admin.ai-skills.index')
            ->with('success', __('AI skill deleted.'));
    }

    /**
     * Create: zip alone OR paste skill_id (not both required).
     *
     * @return array{name: string, anthropic_skill_id: string, version: string, is_default: bool}
     */
    private function validatedForStore(Request $request): array
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:128'],
            'is_default' => ['sometimes', 'boolean'],
            // Zip alone is enough — skill_id is optional when a zip is present.
            'anthropic_skill_id' => [
                'nullable',
                'required_without:skill_zip',
                'string',
                'max:128',
                Rule::unique('ai_skills', 'anthropic_skill_id'),
            ],
            'skill_zip' => [
                'nullable',
                'required_without:anthropic_skill_id',
                'file',
                'max:10240',
            ],
        ], [
            'anthropic_skill_id.required_without' => __('Paste a skill_id, or upload a Skill zip.'),
            'skill_zip.required_without' => __('Upload a Skill zip, or paste an existing skill_id.'),
        ]);

        if ($request->hasFile('skill_zip') && ! $this->looksLikeZip($request->file('skill_zip'))) {
            throw ValidationException::withMessages([
                'skill_zip' => __('Upload a .zip file that contains SKILL.md.'),
            ]);
        }

        return $this->normalized($data, $request);
    }

    /**
     * Edit: paste/update skill_id only (no zip on edit).
     *
     * @return array{name: string, anthropic_skill_id: string, version: string, is_default: bool}
     */
    private function validatedForUpdate(Request $request, AiSkill $skill): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:128'],
            'is_default' => ['sometimes', 'boolean'],
            'anthropic_skill_id' => [
                'required',
                'string',
                'max:128',
                Rule::unique('ai_skills', 'anthropic_skill_id')->ignore($skill->id),
            ],
        ]);

        return $this->normalized($data, $request);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, anthropic_skill_id: string, version: string, is_default: bool}
     */
    private function normalized(array $data, Request $request): array
    {
        $version = trim((string) ($data['version'] ?? 'latest'));
        if ($version === '' || strtolower($version) === 'latest') {
            $version = 'latest';
        }

        return [
            'name' => trim((string) ($data['name'] ?? '')),
            'anthropic_skill_id' => trim((string) ($data['anthropic_skill_id'] ?? '')),
            'version' => $version,
            'is_default' => $request->boolean('is_default'),
        ];
    }

    private function looksLikeZip(\Illuminate\Http\UploadedFile $file): bool
    {
        $name = strtolower($file->getClientOriginalName());
        if (str_ends_with($name, '.zip')) {
            return true;
        }

        $mime = (string) ($file->getMimeType() ?: '');

        return in_array($mime, [
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
            'multipart/x-zip',
        ], true);
    }
}
