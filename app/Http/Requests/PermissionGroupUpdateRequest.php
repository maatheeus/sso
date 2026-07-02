<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PermissionGroupUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('permissions.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:acl_permissoes,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'permissions' => 'Permissões',
        ];
    }
}
