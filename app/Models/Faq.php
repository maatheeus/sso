<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    protected $table = 'faq';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'pergunta',
        'resposta',
        'tag',
        'created',
        'status',
        'usuario_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
