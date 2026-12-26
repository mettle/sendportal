@php($skill = $skill ?? null)
@php($isCreate = $isCreate ?? false)

@if ($isCreate)
    <p class="text-muted mb-3">
        {{ __('Choose one: upload a Skill zip (Anthropic returns skill_01… automatically), or paste an existing skill_id.') }}
    </p>

    <div class="form-group border rounded p-3 mb-3" style="background: #f8f9fa;">
        <label for="skill_zip" class="font-weight-bold">{{ __('Upload Skill zip') }}</label>
        <input type="file" name="skill_zip" id="skill_zip" class="form-control-file" accept=".zip,application/zip">
        <small class="form-text text-muted mb-0">
            {{ __('Preferred. Sends the zip to Anthropic POST /v1/skills and saves the returned skill_id. Zip must include SKILL.md. No Console paste needed.') }}
            @if (config('services.anthropic.skills_beta'))
                {{ __('Beta header configured:') }} <code>{{ config('services.anthropic.skills_beta') }}</code>
            @endif
        </small>
        @error('skill_zip')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="anthropic_skill_id">{{ __('Or paste existing skill_id') }}</label>
        <input type="text" name="anthropic_skill_id" id="anthropic_skill_id" class="form-control" maxlength="128"
               value="{{ old('anthropic_skill_id', '') }}"
               placeholder="skill_01…">
        <small class="form-text text-muted">
            {{ __('Only needed if the skill already exists in Anthropic (no zip). Leave empty when uploading a zip.') }}
        </small>
        @error('anthropic_skill_id')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
@else
    <div class="form-group">
        <label for="anthropic_skill_id">{{ __('Anthropic skill_id') }}</label>
        <input type="text" name="anthropic_skill_id" id="anthropic_skill_id" class="form-control" maxlength="128" required
               value="{{ old('anthropic_skill_id', $skill->anthropic_skill_id ?? '') }}"
               placeholder="skill_01…">
        <small class="form-text text-muted">
            {{ __('Custom skills look like skill_01…. Pre-built ids: pptx, xlsx, docx, pdf.') }}
        </small>
        @error('anthropic_skill_id')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="form-group">
    <label for="name">{{ __('Label') }}</label>
    <input type="text" name="name" id="name" class="form-control" maxlength="255"
           @if(! $isCreate) required @endif
           value="{{ old('name', $skill->name ?? '') }}"
           placeholder="{{ __('e.g. Newsletter skill') }}">
    <small class="form-text text-muted">
        @if ($isCreate)
            {{ __('Shown in the AI mailing dropdown. Optional if the zip/SKILL.md provides a display name; otherwise fill this in.') }}
        @else
            {{ __('Shown in the AI mailing skill dropdown.') }}
        @endif
    </small>
    @error('name')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label for="version">{{ __('Version') }}</label>
    <input type="text" name="version" id="version" class="form-control" maxlength="128" required
           value="{{ old('version', $skill->version ?? 'latest') }}"
           placeholder="latest">
    <small class="form-text text-muted">
        {{ __('Use “latest”, or pin a fixed version id (e.g. skver_01… / date-based for Anthropic skills).') }}
    </small>
</div>

<div class="form-group form-check">
    <input type="checkbox" name="is_default" id="is_default" class="form-check-input" value="1"
           @checked(old('is_default', $skill->is_default ?? false))>
    <label class="form-check-label" for="is_default">{{ __('Default skill for generate') }}</label>
</div>
