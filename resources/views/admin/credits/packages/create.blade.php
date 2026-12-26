@extends('sendportal::layouts.app')

@section('heading', __('New credit package'))

@section('content')
    <div class="row">
        <div class="col-lg-6 offset-lg-3">
            <div class="card">
                <div class="card-body">
                    <form method="post" action="{{ route('admin.credits.packages.store') }}">
                        @csrf
                        @include('admin.credits.packages._form')
                        <button type="submit" class="btn btn-primary">{{ __('Create') }}</button>
                        <a href="{{ route('admin.credits.packages.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
