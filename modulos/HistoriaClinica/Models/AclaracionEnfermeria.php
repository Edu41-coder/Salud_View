<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nota que corrige o completa una atención de enfermería cerrada. */
class AclaracionEnfermeria extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_enfermeria_aclaraciones';

    public const UPDATED_AT = null;

    protected $fillable = ['atencion_id', 'personal_id', 'texto'];

    protected function casts(): array
    {
        return ['texto' => 'encrypted'];
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
