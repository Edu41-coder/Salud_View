<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nota que corrige o completa una consulta cerrada, sin cambiar lo que ya estaba escrito.
 */
class Aclaracion extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_aclaraciones';

    public const UPDATED_AT = null;

    protected $fillable = ['consulta_id', 'personal_id', 'texto'];

    protected function casts(): array
    {
        return ['texto' => 'encrypted'];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
