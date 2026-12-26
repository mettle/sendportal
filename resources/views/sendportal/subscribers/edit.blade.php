@extends('sendportal::layouts.app')

@section('title', __("Edit Subscriber") . " : {$subscriber->full_name}")

@section('heading')
    {{ __('Subscribers') }}
@stop

@section('content')

    <div class="row">
        <div class="col-lg-8 offset-lg-2 col-xl-6 offset-xl-3">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>{{ __('Edit Subscriber') }}</span>
                    <a href="{{ route('sendportal.subscribers.index') }}" class="close" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </a>
                </div>
                <div class="card-body">
                    <form action="{{ route('sendportal.subscribers.update', $subscriber->id) }}" method="POST" class="form-horizontal">
                        @csrf
                        @method('PUT')

                        @include('sendportal::subscribers.partials.form')

                        <div class="form-group row">
                            <div class="offset-sm-3 col-sm-9">
                                <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                                <a href="{{ route('sendportal.subscribers.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@stop
