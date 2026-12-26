<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\WorkspaceUserStoreRequest;
use App\Models\User;
use App\Services\Workspaces\CreateWorkspaceUser;
use App\Services\Workspaces\RemoveUserFromWorkspace;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceUsersController extends Controller
{
    /** @var RemoveUserFromWorkspace */
    private $removeUserFromWorkspace;

    /** @var CreateWorkspaceUser */
    private $createWorkspaceUser;

    public function __construct(
        RemoveUserFromWorkspace $removeUserFromWorkspace,
        CreateWorkspaceUser $createWorkspaceUser
    ) {
        $this->removeUserFromWorkspace = $removeUserFromWorkspace;
        $this->createWorkspaceUser = $createWorkspaceUser;
    }

    public function index(Request $request): ViewContract
    {
        return view('users.index', [
            'users' => $request->user()->currentWorkspace->users,
            'invitations' => $request->user()->currentWorkspace->invitations,
        ]);
    }

    /**
     * Create a user with a temporary password and add them to the current workspace.
     */
    public function store(WorkspaceUserStoreRequest $request): RedirectResponse
    {
        $workspace = $request->user()->currentWorkspace();

        $user = $this->createWorkspaceUser->handle(
            $workspace,
            (string) $request->input('name'),
            (string) $request->input('email'),
            (string) $request->input('password'),
            (string) $request->input('role')
        );

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                __(':user was added to :workspace.', [
                    'user' => $user->name,
                    'workspace' => $workspace->name,
                ])
            );
    }

    /**
     * Remove a user from the current workspace.
     */
    public function destroy(Request $request, int $userId): RedirectResponse
    {
        /* @var $requestUser \App\Models\User */
        $requestUser = $request->user();

        if ($userId === $requestUser->id) {
            return redirect()
                ->back()
                ->with('error', __('You cannot remove yourself from your own workspace.'));
        }

        $workspace = $requestUser->currentWorkspace();

        $user = User::find($userId);

        $this->removeUserFromWorkspace->handle($user, $workspace);

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                __(':user was removed from :workspace.', ['user' => $user->name, 'workspace' => $workspace->name])
            );
    }
}
