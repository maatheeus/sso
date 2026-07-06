<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class UserUpdateRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name'               => ['required', 'string', 'max:255'],
            'username'           => ['required', 'string', 'max:255'],
            'email'              => ['required', 'email', 'max:255', 'unique:usuarios,email,' . $userId],
            'phone'              => ['required', 'string', 'max:255'],
            'can_access_systems' => ['required', 'in:0,1'],
            'status'             => ['required', 'boolean'],
            'password'           => ['nullable', 'string', 'min:6', 'confirmed'],
            'group_id'           => ['required', 'exists:grupo_usuarios,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'               => 'Nome',
            'username'           => 'Login',
            'email'              => 'E-mail',
            'phone'              => 'Celular',
            'can_access_systems' => 'Acessar Sistemas',
            'status'             => 'Status',
            'password'           => 'Senha',
            'group_id'           => 'Grupo',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Este e-mail já está em uso.',
        ];
    }
}
