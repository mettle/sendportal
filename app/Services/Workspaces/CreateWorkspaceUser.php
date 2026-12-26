<?php

declare(strict_types=1);

namespace App\Services\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateWorkspaceUser
{
    public function __construct(
        private readonly AddWorkspaceMember $addWorkspaceMember
    ) {
    }

    /**
     * Create a user with a temporary password and attach them to the workspace.
     */
    public function handle(
        Workspace $workspace,
        string $name,
        string $email,
        string $password,
        string $role = Workspace::ROLE_MEMBER
    ): User {
        return DB::transaction(function () use ($workspace, $name, $email, $password, $role) {
            /** @var User $user */
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                // Owner-created accounts can sign in immediately (no invite/verify loop).
                'email_verified_at' => now(),
                'locale' => config('app.locale', 'en'),
            ]);

            $this->addWorkspaceMember->handle($workspace, $user, $role);

            $user->forceFill(['current_workspace_id' => $workspace->id])->save();

            return $user;
        });
    }
}
