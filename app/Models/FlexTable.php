<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlexTable extends Model
{
    protected $table = 'tabelas_flex';

    protected $primaryKey = 'id';

    public $timestamps = false;
}
