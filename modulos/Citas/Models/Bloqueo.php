<?php

namespace Modulos\Citas\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ausencia de un profesional: sus cupos en ese periodo quedan bloqueados.
 */
class Bloqueo extends Model
{
    use Auditable, HasUuids, Sincronizable, SoftDeletes;

    protected $table = 'cit_bloqueos';

    protected $fillable = ['centro_id', 'personal_id', 'desde', 'hasta', 'motivo'];

    protected function casts(): array
    {
        return [
            'desde' => 'datetime',
            'hasta' => 'datetime',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }
}
