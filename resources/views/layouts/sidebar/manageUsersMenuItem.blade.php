@auth()
    <li class="nav-item {{ request()->routeIs('credits.history') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('credits.history') }}">
            <i class="fa-fw fas fa-coins mr-2"></i><span>{{ __('Credits') }}</span>
        </a>
    </li>

    <li class="nav-item {{ request()->routeIs('suppression.overview') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('suppression.overview') }}">
            <i class="fa-fw fas fa-ban mr-2"></i><span>{{ __('Suppression') }}</span>
        </a>
    </li>

    @if (auth()->user()->ownsCurrentWorkspace())
        <li class="nav-item {{ request()->is('users*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('users.index') }}">
                <i class="fa-fw fas fa-users mr-2"></i><span>{{ __('Manage Users') }}</span>
            </a>
        </li>
    @endif

    @if (auth()->user()->is_admin)
        <li class="nav-item {{ request()->is('admin/credits*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.credits.overview') }}">
                <i class="fa-fw fas fa-shield-alt mr-2"></i><span>{{ __('Credits admin') }}</span>
            </a>
        </li>
        <li class="nav-item {{ request()->is('admin/ai-skills*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.ai-skills.index') }}">
                <i class="fa-fw fas fa-magic mr-2"></i><span>{{ __('AI skills') }}</span>
            </a>
        </li>
    @endif
@endauth
