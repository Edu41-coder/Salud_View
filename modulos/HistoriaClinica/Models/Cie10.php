<?php

namespace Modulos\HistoriaClinica\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Código de la Clasificación Internacional de Enfermedades, 10.ª revisión.
 */
class Cie10 extends Model
{
    protected $table = 'hcl_cie10';

    protected $primaryKey = 'codigo';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['codigo', 'descripcion'];

    /** Formato aceptado: letra, dos dígitos y, opcionalmente, punto y uno o dos caracteres. */
    public const FORMATO = '/^[A-Z][0-9]{2}(\.[0-9X]{1,2})?$/';

    /**
     * Normaliza un código escrito de distintas formas: "j069", "J06.9 ", "J06,9" → "J06.9".
     */
    public static function normalizar(string $codigo): string
    {
        $codigo = strtoupper(str_replace([' ', ','], ['', '.'], trim($codigo)));

        if (preg_match('/^([A-Z][0-9]{2})([0-9X]{1,2})$/', $codigo, $partes)) {
            $codigo = $partes[1].'.'.$partes[2];
        }

        return rtrim($codigo, '.');
    }

    /**
     * Por código ("J06", "j06.9") o por palabras de la descripción ("faringitis aguda").
     */
    public function scopeBuscar(Builder $query, string $texto): void
    {
        $texto = trim($texto);
        $codigo = self::normalizar($texto);

        $query->where(function (Builder $q) use ($texto, $codigo) {
            if (preg_match('/^[A-Z][0-9]/', $codigo)) {
                $q->orWhere('codigo', 'like', $codigo.'%');
            }

            $q->orWhere(function (Builder $descripcion) use ($texto) {
                foreach (preg_split('/\s+/', $texto) as $palabra) {
                    $descripcion->where('descripcion', 'like', '%'.addcslashes($palabra, '%_\\').'%');
                }
            });
        });
    }
}
