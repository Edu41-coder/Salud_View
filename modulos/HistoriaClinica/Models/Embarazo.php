<?php

namespace Modulos\HistoriaClinica\Models;

use App\Models\Concerns\Auditable;
use App\Models\Paciente;
use App\Models\Personal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Enums\RiesgoEmbarazo;

/**
 * Embarazo en control prenatal (Etapa 12). La edad gestacional se cuenta desde la FUM; si
 * no se conoce, desde la fecha probable de parto (FPP − 280 días).
 */
class Embarazo extends Model
{
    use Auditable, HasUuids;

    public const EN_CURSO = 'en_curso';

    public const TERMINADO = 'terminado';

    /** Duración de un embarazo a término (regla de Naegele). */
    public const DIAS_GESTACION = 280;

    protected $table = 'hcl_embarazos';

    protected $fillable = [
        'centro_id', 'paciente_id', 'personal_id', 'fum', 'fpp', 'gestas', 'partos', 'cesareas', 'abortos',
        'peso_previo', 'talla_madre', 'planeado', 'riesgo', 'factores_riesgo', 'estado', 'terminado_en', 'desenlace',
    ];

    protected function casts(): array
    {
        return [
            'fum' => 'date',
            'fpp' => 'date',
            'terminado_en' => 'date',
            'riesgo' => RiesgoEmbarazo::class,
            'desenlace' => DesenlaceEmbarazo::class,
            'factores_riesgo' => 'encrypted',
            'peso_previo' => 'decimal:2',
            'talla_madre' => 'decimal:1',
            'planeado' => 'boolean',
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

    public function controles(): HasMany
    {
        return $this->hasMany(ControlPrenatal::class)->orderBy('numero');
    }

    public function examenes(): HasMany
    {
        return $this->hasMany(ExamenEmbarazo::class)->orderBy('fecha');
    }

    public function parto(): HasOne
    {
        return $this->hasOne(Parto::class);
    }

    public function controlesPuerperio(): HasMany
    {
        return $this->hasMany(ControlPuerperio::class)->orderBy('numero');
    }

    /** Terminó en parto o cesárea: admite el registro del parto y los controles de puerperio. */
    public function terminoEnParto(): bool
    {
        return in_array($this->desenlace, [DesenlaceEmbarazo::Parto, DesenlaceEmbarazo::Cesarea], true);
    }

    public function enCurso(): bool
    {
        return $this->estado === self::EN_CURSO;
    }

    /** Edad gestacional en días a una fecha. */
    public function edadGestacional(CarbonInterface $fecha): int
    {
        $inicio = $this->fum ?? $this->fpp->copy()->subDays(self::DIAS_GESTACION);

        return (int) $inicio->diffInDays($fecha, false);
    }

    /** «24 s 3 d» */
    public static function semanas(int $dias): string
    {
        return intdiv($dias, 7).' s'.($dias % 7 ? ' '.($dias % 7).' d' : '');
    }
}
