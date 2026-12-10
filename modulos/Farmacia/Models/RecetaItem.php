<?php

namespace Modulos\Farmacia\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecetaItem extends Model
{
    use HasUuids;

    protected $table = 'far_receta_items';

    protected $fillable = ['receta_id', 'orden', 'medicamento_texto', 'medicamento_id', 'cantidad_prescrita', 'cantidad_entregada', 'indicaciones'];

    protected function casts(): array
    {
        return [
            'cantidad_prescrita' => 'integer',
            'cantidad_entregada' => 'integer',
            'indicaciones' => 'encrypted',
        ];
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(Medicamento::class);
    }

    /**
     * Lo que falta entregar, o null si la receta no dice cuánto.
     */
    public function faltante(): ?int
    {
        return $this->cantidad_prescrita === null ? null : max(0, $this->cantidad_prescrita - $this->cantidad_entregada);
    }

    public function completo(): bool
    {
        return $this->cantidad_prescrita === null ? $this->cantidad_entregada > 0 : $this->faltante() === 0;
    }
}
