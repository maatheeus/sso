<?php

declare(strict_types = 1);

namespace App\Enums;

enum PermissionAction: string
{
    case View   = 'view';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';

    public function label(): string
    {
        return match ($this) {
            self::View   => 'Visualizar',
            self::Create => 'Criar',
            self::Update => 'Editar',
            self::Delete => 'Excluir',
        };
    }
}
