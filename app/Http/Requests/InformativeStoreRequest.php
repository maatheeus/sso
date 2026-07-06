<?php

declare(strict_types = 1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class InformativeStoreRequest extends FormRequest
{
    use SanitizesInput;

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
            'level'               => 'Nível',
            'title'               => 'Título',
            'text'                => 'Texto',
            'status'              => 'Status',
            'informative_type_id' => 'Tipo do Informativo',
            'flex_table_id'       => 'Tabela Flex',
            'product_id'          => 'Produto',
            'client_company_id'   => 'Empresa Cliente',
            'start_date'          => 'Data Inicial',
            'end_date'            => 'Data Final',
            'periodicity_days'    => 'Periodicidade em Dias',
        ];
    }

    public function messages(): array
    {
        return [
            'level.in'                => 'O campo Nível deve ser Principal, Menu ou Login.',
            'end_date.after_or_equal' => 'A Data Final deve ser igual ou posterior à Data Inicial.',
        ];
    }
}
