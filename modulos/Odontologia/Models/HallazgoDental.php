<?php

namespace Modulos\Odontologia\Models;

use Illuminate\Database\Eloquent\Model;
use Modulos\Odontologia\Enums\Hallazgo;

class HallazgoDental extends Model
{
    public $timestamps = false;

    protected $table = 'odo_hallazgos';

    protected $fillable = ['atencion_id', 'pieza', 'cara', 'hallazgo'];

    protected function casts(): array
    {
        return ['pieza' => 'integer', 'hallazgo' => Hallazgo::class];
    }
}
