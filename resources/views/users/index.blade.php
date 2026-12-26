@extends('sendportal::layouts.app')

@section('heading')
    {{ __('Workspace Members') }}
@endsection

@section('content')

    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <div class="card">
                <div class="card-header">
                    {{ __('Current Users') }}
                </div>

                <div class="card-table table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Role') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                        </thead>

                        <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ ucwords($user->pivot->role) }}</td>
                                <td>
                                    @if ($user->id === auth()->user()->id)
                                        <button
                                            class="btn btn-sm btn-light"
                                            disabled
                                            title="{{ __('You cannot remove yourself from the workspace.') }}"
                                        >
                                            Remove
                                        </button>
                                    @else
                                        <form action="{{ route('users.destroy', $user->id) }}"
                                              method="post">
                                            @csrf
                                            @method('delete')
                                            <input type="submit" class="btn btn-sm btn-light"
                                                   value="{{ __('Remove') }}">
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ( auth()->user()->ownsCurrentWorkspace() && count($invitations) > 0)
                <div class="card mt-3">
                    <div class="card-header">
                        {{ __('Invited Users') }}
                    </div>

                    <div class="card-table">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Expires') }}</th>
                                <th>&nbsp;</th>
                            </tr>
                            </thead>

                            <tbody>
                            @foreach ($invitations as $invitation)
                                <tr>
                                    <td>{{ $invitation->email }}</td>
                                    <td>{{ $invitation->expires_at->format('Y-m-d') }}</td>
                                    <td class="td-fit">
                                        <form
                                            action="{{ route('users.invitations.destroy', $invitation) }}"
                                            method="post">
                                            @csrf
                                            @method('delete')
                                            <button type="submit"
                                                    class="btn btn-sm btn-light">{{ __('Retract') }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ( auth()->user()->ownsCurrentWorkspace())
                <div class="card mt-3">
                    <div class="card-header">
                        {{ __('Create User') }}
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">{{ __('Create an account with a temporary password and add them to this workspace. They can sign in immediately.') }}</p>

                        <form action="{{ route('users.store') }}" method="post">
                            @csrf

                            <div class="form-group row">
                                <label for="create-user-name" class="col-sm-2 col-form-label">{{ __('Name') }}</label>
                                <div class="col-sm-6">
                                    <input type="text" id="create-user-name" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required>
                                    @error('name')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="create-user-email" class="col-sm-2 col-form-label">{{ __('Email Address') }}</label>
                                <div class="col-sm-6">
                                    <input type="email" id="create-user-email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required>
                                    @error('email')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="create-user-password" class="col-sm-2 col-form-label">{{ __('Temporary password') }}</label>
                                <div class="col-sm-6">
                                    <input type="text" id="create-user-password" class="form-control @error('password') is-invalid @enderror" name="password" value="{{ old('password') }}" required autocomplete="new-password" minlength="8">
                                    @error('password')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="create-user-role" class="col-sm-2 col-form-label">{{ __('Role') }}</label>
                                <div class="col-sm-6">
                                    <select id="create-user-role" class="form-control @error('role') is-invalid @enderror" name="role" required>
                                        <option value="{{ \App\Models\Workspace::ROLE_MEMBER }}" @selected(old('role', \App\Models\Workspace::ROLE_MEMBER) === \App\Models\Workspace::ROLE_MEMBER)>{{ __('Member') }}</option>
                                        <option value="{{ \App\Models\Workspace::ROLE_OWNER }}" @selected(old('role') === \App\Models\Workspace::ROLE_OWNER)>{{ __('Owner') }}</option>
                                    </select>
                                    @error('role')
                                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                    @enderror
                                    <small class="form-text text-muted">{{ __('Owner here is the workspace role label. The primary workspace owner (who can manage members) stays unchanged.') }}</small>
                                </div>
                            </div>

                            <div class="form-group row mb-0">
                                <div class="offset-sm-2 col-sm-10">
                                    <input type="submit" class="btn btn-md btn-primary" value="{{ __('Create User') }}">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        {{ __('Invite User') }}
                    </div>
                    <div class="card-body">

                        @if(config('sendportal-host.auth.invite') || config('sendportal-host.auth.register'))

                            <form action="{{ route('users.invitations.store') }}" method="post">

                                @csrf
                                <div class="form-group row">
                                    <label for="create-invitation-email" class="col-sm-2">{{ __('Email Address') }}</label>

                                    <div class="col-sm-6">
                                        <input type="text" id="create-invitation-email" class="form-control" name="email">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <div class="offset-sm-2 col-sm-10">
                                        <input type="submit" class="btn btn-md btn-primary" value="{{ __('Send Invite') }}">
                                    </div>
                                </div>
                            </form>

                        @else

                            <p class="empty-table-text">{{ __('Inviting users is disabled. Set SENDPORTAL_INVITE=true in the environment (owner invites only; public signup stays off when SENDPORTAL_REGISTER=false).') }}</p>

                        @endif

                    </div>
                </div>
            @endif

        </div>
    </div>

@endsection
