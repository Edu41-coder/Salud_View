<?php

namespace Modulos\Citas\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de un QR ya canjeado por un turno (uso único).
 */
class QrUsado extends Model
{
    protected $table = 'cit_qr_usados';

    protected $primaryKey = 'cita_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['cita_id', 'centro_id', 'validado_por', 'metodo', 'ci_escrito', 'usado_en'];

    protected function casts(): array
    {
        return ['ci_escrito' => 'boolean', 'usado_en' => 'datetime'];
    }
}
