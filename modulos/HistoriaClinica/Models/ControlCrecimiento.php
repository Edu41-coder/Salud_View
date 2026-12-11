<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modulos\HistoriaClinica\Enums\Medicion;

class ControlCrecimiento extends Model
{
    use Auditable, HasUuids;

    protected $table = 'hcl_controles_crecimiento';

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'fecha', 'edad_dias', 'peso', 'talla', 'medicion',
        'perimetro_cefalico', 'z_peso_edad', 'z_talla_edad', 'z_peso_talla', 'observaciones', 'proximo_control',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'proximo_control' => 'date',
            'peso' => 'decimal:2',
            'talla' => 'decimal:1',
            'perimetro_cefalico' => 'decimal:1',
            'medicion' => Medicion::class,
            'z_peso_edad' => 'float',
            'z_talla_edad' => 'float',
            'z_peso_talla' => 'float',
            'observaciones' => 'encrypted',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class);
    }

    /** «3 sem», «7 m», «2 a 4 m» */
    public static function edadTexto(int $dias): string
    {
        if ($dias < 61) {
            return intdiv($dias, 7).' sem';
        }

        $meses = (int) floor($dias / 30.4375);

        return ($meses >= 12 ? intdiv($meses, 12).' a ' : '').($meses % 12).' m';
    }
}
