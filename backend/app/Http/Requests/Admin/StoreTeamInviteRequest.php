<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-users');
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            // Every staff role — including Super Admin, deliberately: only
            // a Super Admin can reach this endpoint at all (`manage-users`
            // is Super-Admin-only in RolePermissionSeeder), so granting it
            // is always an explicit choice by someone who already has it.
            'role' => ['required', Rule::in(['Super Admin', 'Admin', 'Project Manager', 'Developer'])],
        ];
    }
}
