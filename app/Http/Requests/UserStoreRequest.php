<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:usuarios,email'],
            'phone' => ['required', 'string', 'max:255'],
            'can_access_systems' => ['required', 'in:0,1'],
            'status' => ['required', 'boolean'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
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

    public function messages(): array
    {
        return [
            'name.required' => 'O campo Nome é obrigatório.',
            'username.required' => 'O campo Login é obrigatório.',
            'email.required' => 'O campo E-mail é obrigatório.',
            'email.email' => 'O campo E-mail deve ser um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está em uso.',
            'phone.required' => 'O campo Celular é obrigatório.',
            'can_access_systems.required' => 'O campo Acessar Sistemas é obrigatório.',
            'can_access_systems.in' => 'Valor inválido para Acessar Sistemas.',
            'status.required' => 'O campo Status é obrigatório.',
            'status.boolean' => 'O campo Status deve ser verdadeiro ou falso.',
            'password.required' => 'O campo Senha é obrigatório.',
            'password.min' => 'A senha deve ter pelo menos 6 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'group_id.required' => 'O campo Grupo é obrigatório.',
            'group_id.exists' => 'O grupo selecionado é inválido.',
        ];
    }
}
