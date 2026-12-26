@extends('sendportal::layouts.app')

@section('heading', __('Credit packages'))

@section('content')
    <div class="mb-3 d-flex justify-content-between">
        <a href="{{ route('admin.credits.overview') }}" class="btn btn-light btn-sm">&larr; {{ __('Credits admin') }}</a>
        <a href="{{ route('admin.credits.packages.create') }}" class="btn btn-primary btn-sm">{{ __('New package') }}</a>
    </div>

    <div class="card">
        <div class="card-table table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th>{{ __('Credits') }}</th>
                    <th>{{ __('Price (EUR)') }}</th>
                    <th>{{ __('Sort') }}</th>
                    <th>{{ __('Active') }}</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($packages as $package)
                    <tr>
                        <td>{{ number_format($package->credits, 0, ',', '.') }}</td>
                        <td>€{{ $package->priceEuros() }}</td>
                        <td>{{ $package->sort_order }}</td>
                        <td>{{ $package->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.credits.packages.edit', $package) }}" class="btn btn-light btn-sm">{{ __('Edit') }}</a>
                            <form action="{{ route('admin.credits.packages.destroy', $package) }}" method="post" class="d-inline"
                                  onsubmit="return confirm('{{ __('Delete this package?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
