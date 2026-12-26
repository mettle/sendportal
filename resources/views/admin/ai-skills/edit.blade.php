@extends('sendportal::layouts.app')

@section('heading', __('Edit AI skill'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('admin.ai-skills.update', $skill) }}">
                @csrf
                @method('PUT')
                @include('admin.ai-skills._form', ['skill' => $skill, 'isCreate' => false])
                <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                <a href="{{ route('admin.ai-skills.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
            </form>
        </div>
    </div>
@endsection
