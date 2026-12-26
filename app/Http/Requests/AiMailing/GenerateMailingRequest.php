<?php

declare(strict_types=1);

namespace App\Http\Requests\AiMailing;

use App\AiMailing\Models\AiSkill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateMailingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'brief' => ['required', 'string', 'min:10', 'max:4000'],
            'tone' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', Rule::in(['en', 'nl', 'EN', 'NL'])],
            'skill_id' => ['nullable', 'integer', 'exists:ai_skills,id'],
        ];
    }

    /**
     * @return array{brief: string, tone: string|null, language: string, skill: AiSkill|null}
     */
    public function mailingInput(): array
    {
        $skill = null;

        if ($this->filled('skill_id')) {
            $skill = AiSkill::query()->find((int) $this->input('skill_id'));
        }

        return [
            'brief' => (string) $this->input('brief'),
            'tone' => $this->filled('tone') ? (string) $this->input('tone') : null,
            'language' => strtolower((string) ($this->input('language') ?: 'en')),
            'skill' => $skill,
        ];
    }
}
