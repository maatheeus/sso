<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:usuarios,email,'.$userId],
            'phone' => ['required', 'string', 'max:255'],
            'can_access_systems' => ['required', 'in:0,1'],
            'status' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'group_id' => ['required', 'exists:grupo_infor,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'username' => 'login',
            'email' => 'email',
            'phone' => 'celular',
            'can_access_systems' => 'acessarSistemas',
            'status' => 'status',
            'password' => 'senha',
            'group_id' => 'grupo_id',
        ];
    }
}
