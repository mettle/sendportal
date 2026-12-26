@extends('sendportal::layouts.app')

@section('heading', __('AI skills'))

@section('content')
    <div class="mb-3 d-flex justify-content-between align-items-start flex-wrap" style="gap: 0.75rem;">
        <p class="text-muted mb-0" style="max-width: 42rem;">
            {{ __('Register Anthropic Skills for the AI mailing panel. Paste an existing skill_id (MVP), or upload a Skill zip to Anthropic when configured.') }}
        </p>
        <a href="{{ route('admin.ai-skills.create') }}" class="btn btn-primary btn-sm">{{ __('Add skill') }}</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>{{ __('Label') }}</th>
                    <th>{{ __('Anthropic skill_id') }}</th>
                    <th>{{ __('Version') }}</th>
                    <th>{{ __('Default') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($skills as $skill)
                    <tr>
                        <td>{{ $skill->name }}</td>
                        <td><code>{{ $skill->anthropic_skill_id }}</code></td>
                        <td>{{ $skill->version }}</td>
                        <td>{{ $skill->is_default ? __('Yes') : __('No') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.ai-skills.edit', $skill) }}" class="btn btn-light btn-sm">{{ __('Edit') }}</a>
                            <form action="{{ route('admin.ai-skills.destroy', $skill) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('{{ __('Delete this skill?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted">
                            {{ __('No skills yet. Add one with Paste skill_id from the Anthropic console.') }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
