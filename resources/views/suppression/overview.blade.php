@extends('sendportal::layouts.app')

@section('heading', __('Suppression overview'))

@section('content')
    <p class="text-muted mb-4">
        {{ __('Overview of unsubscribed, bounced and complained subscribers in this workspace. Suppressed addresses are never re-subscribed by CSV import.') }}
    </p>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Total suppressed') }}</div>
                    <div class="h3 mb-0">{{ number_format($counts['total'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Bounced') }}</div>
                    <div class="h3 mb-0">{{ number_format($counts['bounced'], 0, ',', '.') }}</div>
                    @if ($signals['message_bounces'] > 0)
                        <div class="small text-muted mt-1">
                            {{ __('Message bounce events: :count', ['count' => number_format($signals['message_bounces'], 0, ',', '.')]) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Complained') }}</div>
                    <div class="h3 mb-0">{{ number_format($counts['complained'], 0, ',', '.') }}</div>
                    @if ($signals['message_complaints'] > 0)
                        <div class="small text-muted mt-1">
                            {{ __('Message complaint events: :count', ['count' => number_format($signals['message_complaints'], 0, ',', '.')]) }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Unsubscribed') }}</div>
                    <div class="h3 mb-0">{{ number_format($counts['unsubscribed'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <span>{{ __('Suppressed subscribers') }}</span>
            <div class="btn-group btn-group-sm mt-2 mt-md-0" role="group" aria-label="{{ __('Filter') }}">
                <a href="{{ route('suppression.overview', ['filter' => 'all']) }}"
                   class="btn {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('All') }}</a>
                <a href="{{ route('suppression.overview', ['filter' => 'bounced']) }}"
                   class="btn {{ $filter === 'bounced' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('Bounced') }}</a>
                <a href="{{ route('suppression.overview', ['filter' => 'complained']) }}"
                   class="btn {{ $filter === 'complained' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('Complained') }}</a>
                <a href="{{ route('suppression.overview', ['filter' => 'unsubscribed']) }}"
                   class="btn {{ $filter === 'unsubscribed' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('Unsubscribed') }}</a>
            </div>
        </div>
        <div class="card-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Reason') }}</th>
                    <th>{{ __('Since') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($subscribers as $subscriber)
                    <tr>
                        <td>{{ $subscriber->email }}</td>
                        <td>{{ trim($subscriber->full_name) !== '' ? $subscriber->full_name : '—' }}</td>
                        <td>{{ $suppression->reasonLabel($subscriber->unsubscribe_event_id) }}</td>
                        <td>{{ optional($subscriber->unsubscribed_at)->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-right">
                            <a href="{{ route('sendportal.subscribers.show', $subscriber->id) }}" class="btn btn-light btn-sm">
                                {{ __('Open') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">{{ __('No suppressed subscribers for this filter.') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($subscribers->hasPages())
            <div class="card-footer">{{ $subscribers->links() }}</div>
        @endif
    </div>
@endsection
