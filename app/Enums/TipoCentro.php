<?php

namespace App\Enums;

/**
 * Tipos de establecimiento de salud. El nivel de atención se deduce del tipo.
 */
enum TipoCentro: string
{
    use ConEtiquetas;

    case PuestoSalud = 'puesto_salud';
    case CentroAmbulatorio = 'centro_ambulatorio';
    case CentroConInternacion = 'centro_internacion';
    case HospitalSegundoNivel = 'hospital_segundo_nivel';
    case HospitalTercerNivel = 'hospital_tercer_nivel';
    case Instituto = 'instituto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PuestoSalud => 'Puesto de salud',
            self::CentroAmbulatorio => 'Centro de salud ambulatorio',
            self::CentroConInternacion => 'Centro de salud con internación',
            self::HospitalSegundoNivel => 'Hospital de segundo nivel',
            self::HospitalTercerNivel => 'Hospital de tercer nivel',
            self::Instituto => 'Instituto especializado',
        };
    }

    public function nivel(): int
    {
        return match ($this) {
            self::PuestoSalud, self::CentroAmbulatorio, self::CentroConInternacion => 1,
            self::HospitalSegundoNivel => 2,
            self::HospitalTercerNivel, self::Instituto => 3,
        };
    }
}
