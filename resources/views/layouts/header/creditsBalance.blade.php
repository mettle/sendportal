@auth
    @isset($creditAvailable)
        <li class="nav-item mr-3 px-2">
            <a class="nav-link" href="{{ route('credits.history') }}" title="{{ __('Credits') }}">
                <i class="fas fa-coins mr-1 color-gray-500"></i>
                <span class="d-none d-sm-inline-block">{{ number_format($creditAvailable, 0, ',', '.') }} {{ __('credits') }}</span>
            </a>
        </li>
    @endisset
@endauth
