<?php

namespace Modulos\Citas\Models;

use App\Models\Centro;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Clave QR de un centro, guardada cifrada en el servidor central.
 */
class ClaveQr extends Model
{
    use Auditable, HasUuids;

    protected $table = 'cit_claves_qr';

    protected $fillable = ['centro_id', 'clave', 'clave_anterior', 'rotada_en'];

    protected $hidden = ['clave', 'clave_anterior'];

    protected function casts(): array
    {
        return [
            'clave' => 'encrypted',
            'clave_anterior' => 'encrypted',
            'rotada_en' => 'datetime',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }
}
