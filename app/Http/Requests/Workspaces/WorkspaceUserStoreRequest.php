<?php

declare(strict_types=1);

namespace App\Http\Requests\Workspaces;

use App\Models\Workspace;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class WorkspaceUserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->ownsCurrentWorkspace();
    }

    public function validator(): ValidatorContract
    {
        $validator = Validator::make($this->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([Workspace::ROLE_MEMBER, Workspace::ROLE_OWNER])],
        ]);

        return $validator->after(function ($validator) {
            $this->verifyEmailNotAlreadyOnWorkspace($validator, $this->user()->currentWorkspace());
        });
    }

    protected function verifyEmailNotAlreadyOnWorkspace(ValidatorContract $validator, Workspace $workspace): void
    {
        if ($workspace->users()->where('email', $this->input('email'))->exists()) {
            $validator->errors()->add('email', __('That user is already on the workspace.'));
        }
    }
}
