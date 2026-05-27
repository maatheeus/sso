<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => ['nullable', 'string', 'max:255'],
            'status'    => ['nullable', 'in:ativo,inativo'],
            'orderBy'   => ['nullable', 'in:created,nome'],
            'order'     => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        return [
            'name'      => $this->input('name', ''),
            'status'    => $this->input('status', ''),
            'orderBy'   => $this->input('orderBy', 'created'),
            'order'     => $this->input('order', 'desc'),
        ];
    }
}
