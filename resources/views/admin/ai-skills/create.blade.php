@extends('sendportal::layouts.app')

@section('heading', __('Add AI skill'))

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="post" action="{{ route('admin.ai-skills.store') }}" enctype="multipart/form-data">
                @csrf
                @include('admin.ai-skills._form', ['isCreate' => true])
                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                <a href="{{ route('admin.ai-skills.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
            </form>
        </div>
    </div>
@endsection
