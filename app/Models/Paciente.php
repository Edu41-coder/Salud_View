<?php

namespace App\Models;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Enums\Sexo;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\Sincronizable;
use Database\Factories\PacienteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Paciente. Se registra una sola vez y lo comparten todos los centros y módulos.
 */
class Paciente extends Model
{
    /** @use HasFactory<PacienteFactory> */
    use Auditable, HasFactory, HasUuids, Sincronizable, SoftDeletes;

    /** Alfabeto sin caracteres confundibles (0/O, 1/I/L). */
    private const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'ci', 'ci_complemento', 'ci_expedido', 'sin_documento',
        'nombres', 'apellido_paterno', 'apellido_materno',
        'fecha_nacimiento', 'sexo', 'celular', 'idioma', 'direccion',
        'centro_registro_id',
    ];

    protected function casts(): array
    {
        return [
            'ci_expedido' => Departamento::class,
            'sin_documento' => 'boolean',
            'fecha_nacimiento' => 'date',
            'sexo' => Sexo::class,
            'idioma' => Idioma::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Paciente $paciente) {
            $paciente->ci_complemento = strtoupper(trim((string) $paciente->ci_complemento));

            if ($paciente->sin_documento) {
                $paciente->ci = null;
                $paciente->ci_complemento = '';
                $paciente->ci_expedido = null;
                $paciente->codigo_temporal ??= static::generarCodigoTemporal();
            }
        });
    }

    /**
     * Código para pacientes sin CI (niños, personas indocumentadas): SD-XXXX-XXXX.
     */
    public static function generarCodigoTemporal(): string
    {
        do {
            $aleatorio = '';
            for ($i = 0; $i < 8; $i++) {
                $aleatorio .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
            }
            $codigo = 'SD-'.substr($aleatorio, 0, 4).'-'.substr($aleatorio, 4);
        } while (static::withTrashed()->where('codigo_temporal', $codigo)->exists());

        return $codigo;
    }

    public function centroRegistro(): BelongsTo
    {
        return $this->belongsTo(Centro::class, 'centro_registro_id');
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim(
            "{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}"
        ));
    }

    /**
     * Documento para mostrar: "7845123-1B LP" o el código temporal.
     */
    protected function documento(): Attribute
    {
        return Attribute::get(function () {
            if ($this->sin_documento) {
                return $this->codigo_temporal;
            }

            $documento = $this->ci;
            if ($this->ci_complemento !== '') {
                $documento .= '-'.$this->ci_complemento;
            }

            return trim($documento.' '.$this->ci_expedido?->value);
        });
    }

    protected function edad(): Attribute
    {
        return Attribute::get(fn () => $this->fecha_nacimiento?->age);
    }

    /**
     * Búsqueda por CI, código temporal o nombre y apellidos.
     */
    public function scopeBuscar(Builder $query, ?string $texto): void
    {
        $texto = trim((string) $texto);

        if ($texto === '') {
            return;
        }

        $query->where(function (Builder $q) use ($texto) {
            $q->where('ci', 'like', $texto.'%')
                ->orWhere('codigo_temporal', strtoupper($texto));

            // Cada palabra debe aparecer en nombres o apellidos.
            $q->orWhere(function (Builder $nombre) use ($texto) {
                foreach (preg_split('/\s+/', $texto) as $palabra) {
                    $nombre->where(function (Builder $p) use ($palabra) {
                        $p->where('nombres', 'like', "%{$palabra}%")
                            ->orWhere('apellido_paterno', 'like', "%{$palabra}%")
                            ->orWhere('apellido_materno', 'like', "%{$palabra}%");
                    });
                }
            });
        });
    }
}
