<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientSystem extends Model
{
    protected $table = 'banco';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'empresas_clientes_id',
        'produtos_id',
        'codigo_empresa',
        'descricao',
        'nome_banco',
        'host',
        'driver_db',
        'usuario',
        'senha',
        'usuario_master',
        'status',
        'interno',
        'url_cliente',
        'prazo_ativacao',
        'data_bloquear',
        'observacao_ativacao',
        'created',
    ];

    protected $hidden = ['senha'];

    public function companyClient(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class, 'empresas_clientes_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produtos_id');
    }
}
