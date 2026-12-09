<?php

namespace App\Enums;

enum Profesion: string
{
    use ConEtiquetas;

    case Medico = 'medico';
    case Enfermeria = 'enfermeria';
    case Odontologia = 'odontologia';
    case Nutricion = 'nutricion';
    case Psicologia = 'psicologia';
    case Bioquimica = 'bioquimica';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Medico => 'Médico/a',
            self::Enfermeria => 'Enfermería',
            self::Odontologia => 'Odontología',
            self::Nutricion => 'Nutrición',
            self::Psicologia => 'Psicología',
            self::Bioquimica => 'Bioquímica',
            self::Otro => 'Otro',
        };
    }
}
