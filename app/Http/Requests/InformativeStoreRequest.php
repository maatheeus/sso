<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InformativeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'level'               => ['required', 'in:P,M,L'],
            'title'               => ['required', 'string', 'max:255'],
            'text'                => ['nullable', 'string'],
            'status'              => ['required', 'boolean'],
            'informative_type_id' => ['required', 'integer', 'min:0'],
            'flex_table_id'       => ['required', 'integer', 'min:0'],
            'product_id'          => ['required', 'integer', 'min:0'],
            'client_company_id'   => ['required', 'integer', 'min:0'],
            'start_date'          => ['nullable', 'date'],
            'end_date'            => ['nullable', 'date', 'after_or_equal:start_date'],
            'periodicity_days'    => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'level'               => 'nível',
            'title'               => 'título',
            'text'                => 'texto',
            'status'              => 'status',
            'informative_type_id' => 'tipo do informativo',
            'flex_table_id'       => 'tabela flex',
            'product_id'          => 'produto',
            'client_company_id'   => 'empresa cliente',
            'start_date'          => 'data inicial',
            'end_date'            => 'data final',
            'periodicity_days'    => 'periodicidade em dias',
        ];
    }

    public function messages(): array
    {
        return [
            'level.required'               => 'O campo Nível é obrigatório.',
            'level.in'                     => 'O campo Nível deve ser Principal, Menu ou Login.',
            'title.required'               => 'O campo Título é obrigatório.',
            'title.max'                    => 'O campo Título deve ter no máximo 255 caracteres.',
            'status.required'              => 'O campo Status é obrigatório.',
            'status.boolean'               => 'O campo Status deve ser verdadeiro ou falso.',
            'informative_type_id.required' => 'O campo Tipo do Informativo é obrigatório.',
            'flex_table_id.required'       => 'O campo Tabela Flex é obrigatório.',
            'product_id.required'          => 'O campo Produto é obrigatório.',
            'client_company_id.required'   => 'O campo Empresa Cliente é obrigatório.',
            'end_date.after_or_equal'      => 'A Data Final deve ser igual ou posterior à Data Inicial.',
        ];
    }
}
