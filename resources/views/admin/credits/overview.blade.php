@extends('sendportal::layouts.app')

@section('heading', __('Credits admin'))

@section('content')
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <p class="mb-0 text-muted">{{ __('Workspace credit balances. Invoicing stays outside SendPortal.') }}</p>
        <a href="{{ route('admin.credits.packages.index') }}" class="btn btn-primary btn-sm">{{ __('Manage packages') }}</a>
    </div>

    <div class="card">
        <div class="card-header">{{ __('Workspaces') }}</div>
        <div class="card-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>{{ __('Workspace') }}</th>
                    <th>{{ __('Owner') }}</th>
                    <th class="text-right">{{ __('Balance') }}</th>
                    <th class="text-right">{{ __('Held') }}</th>
                    <th class="text-right">{{ __('Available') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($workspaces as $row)
                    <tr>
                        <td>{{ $row['workspace']->name }}</td>
                        <td>{{ $row['workspace']->owner->name ?? '—' }}</td>
                        <td class="text-right">{{ number_format($row['balance'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['held'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($row['available'], 0, ',', '.') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.credits.show', $row['workspace']) }}" class="btn btn-light btn-sm">{{ __('Open') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">{{ __('No workspaces found.') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
