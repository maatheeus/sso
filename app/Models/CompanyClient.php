<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyClient extends Model
{
    protected $table = 'empresas_clientes';

    protected $primaryKey = 'id';

    public $timestamps = false;
}
