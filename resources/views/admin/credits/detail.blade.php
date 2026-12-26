@extends('sendportal::layouts.app')

@section('heading', __('Credits') . ' — ' . $workspace->name)

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.credits.overview') }}" class="btn btn-light btn-sm">&larr; {{ __('Back') }}</a>
    </div>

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
                    <div class="text-muted">{{ __('Held') }}</div>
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

    <div class="row mb-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">{{ __('Assign package') }}</div>
                <div class="card-body">
                    <p class="text-muted small">{{ __('Creates a ledger credit. Invoice the customer outside this app.') }}</p>
                    <form method="post" action="{{ route('admin.credits.assign-package', $workspace) }}">
                        @csrf
                        <div class="form-group">
                            <label for="package_id">{{ __('Package') }}</label>
                            <select name="package_id" id="package_id" class="form-control" required>
                                <option value="">{{ __('Select package') }}</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}">
                                        {{ number_format($package->credits, 0, ',', '.') }} {{ __('credits') }} — €{{ $package->priceEuros() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Assign') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">{{ __('Manual adjustment') }}</div>
                <div class="card-body">
                    <form method="post" action="{{ route('admin.credits.adjust', $workspace) }}">
                        @csrf
                        <div class="form-group">
                            <label for="amount">{{ __('Amount') }}</label>
                            <input type="number" name="amount" id="amount" class="form-control" required
                                   value="{{ old('amount') }}" placeholder="{{ __('e.g. 500 or -100') }}">
                        </div>
                        <div class="form-group">
                            <label for="description">{{ __('Description') }}</label>
                            <input type="text" name="description" id="description" class="form-control" required
                                   maxlength="255" value="{{ old('description') }}">
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Save adjustment') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">{{ __('Ledger') }}</div>
        <div class="card-table table-responsive">
            <table class="table mb-0">
                <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Description') }}</th>
                    <th class="text-right">{{ __('Amount') }}</th>
                    <th>{{ __('By') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ledger as $entry)
                    <tr>
                        <td>{{ $entry->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
                        <td>{{ $entry->type }}</td>
                        <td>{{ $entry->description }}</td>
                        <td class="text-right {{ $entry->amount < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $entry->amount > 0 ? '+' : '' }}{{ number_format($entry->amount, 0, ',', '.') }}
                        </td>
                        <td>{{ $entry->creator->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">{{ __('No ledger entries yet.') }}</td>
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
