<?php

declare(strict_types = 1);

return [
    'required'       => 'O campo :attribute é obrigatório.',
    'string'         => 'O campo :attribute deve ser um texto.',
    'email'          => 'O campo :attribute deve ser um endereço de e-mail válido.',
    'unique'         => 'O valor informado para :attribute já está em uso.',
    'boolean'        => 'O campo :attribute deve ser verdadeiro ou falso.',
    'integer'        => 'O campo :attribute deve ser um número inteiro.',
    'in'             => 'O valor selecionado para :attribute é inválido.',
    'exists'         => 'O :attribute selecionado é inválido.',
    'confirmed'      => 'A confirmação de :attribute não confere.',
    'after_or_equal' => 'O campo :attribute deve ser uma data igual ou posterior a :date.',
    'date'           => 'O campo :attribute deve ser uma data válida.',
    'nullable'       => '',

    'min' => [
        'string'  => 'O campo :attribute deve ter pelo menos :min caracteres.',
        'numeric' => 'O campo :attribute deve ser pelo menos :min.',
        'array'   => 'O campo :attribute deve ter pelo menos :min itens.',
    ],

    'max' => [
        'string'  => 'O campo :attribute deve ter no máximo :max caracteres.',
        'numeric' => 'O campo :attribute deve ser no máximo :max.',
        'array'   => 'O campo :attribute deve ter no máximo :max itens.',
    ],

    'custom'     => [],
    'attributes' => [],
];
