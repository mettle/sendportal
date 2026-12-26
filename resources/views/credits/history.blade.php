@extends('sendportal::layouts.app')

@section('heading', __('Credits'))

@section('content')
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Balance') }}</div>
                    <div class="h3 mb-0">{{ number_format($balance, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Held for sending') }}</div>
                    <div class="h3 mb-0">{{ number_format($held, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-muted">{{ __('Available') }}</div>
                    <div class="h3 mb-0">{{ number_format($available, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">{{ __('Credit history') }}</div>
        <div class="card-table table-responsive">
            <table class="table mb-0">
                <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Description') }}</th>
                    <th class="text-right">{{ __('Amount') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ledger as $entry)
                    <tr>
                        <td>{{ $entry->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $entry->type }}</td>
                        <td>{{ $entry->description }}</td>
                        <td class="text-right {{ $entry->amount < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $entry->amount > 0 ? '+' : '' }}{{ number_format($entry->amount, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">{{ __('No credit movements yet.') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($ledger->hasPages())
            <div class="card-footer">{{ $ledger->links() }}</div>
        @endif
    </div>
@endsection
