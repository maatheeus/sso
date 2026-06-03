<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Informative extends Model
{
    protected $table = 'informativos';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nivel',
        'titulo',
        'texto',
        'status',
        'created',
        'tipo_informativo_id',
        'tabelas_flex_id',
        'produtos_id',
        'empresas_clientes_id',
        'data_inicio',
        'data_fim',
        'periodicidade_dias',
    ];

    public function companyClient(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class, 'empresas_clientes_id');
    }

    public function flexTable(): BelongsTo
    {
        return $this->belongsTo(FlexTable::class, 'tabelas_flex_id');
    }

    public function informativeType(): BelongsTo
    {
        return $this->belongsTo(InformativeType::class, 'tipo_informativo_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produtos_id');
    }
}
