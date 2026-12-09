<?php

namespace Modulos\Citas\Tests\Unit;

use Modulos\Citas\database\seeders\FeriadosSeeder;
use PHPUnit\Framework\TestCase;

class FeriadosTest extends TestCase
{
    public function test_calcula_la_pascua(): void
    {
        $this->assertSame('2026-04-05', FeriadosSeeder::pascua(2026)->toDateString());
        $this->assertSame('2027-03-28', FeriadosSeeder::pascua(2027)->toDateString());
    }

    public function test_feriados_moviles_de_2027(): void
    {
        $feriados = collect(FeriadosSeeder::feriadosDelAnio(2027))->mapWithKeys(fn ($f) => [$f[1] => $f[0]]);

        $this->assertSame('2027-02-08', $feriados['Lunes de Carnaval']);
        $this->assertSame('2027-02-09', $feriados['Martes de Carnaval']);
        $this->assertSame('2027-03-26', $feriados['Viernes Santo']);
        $this->assertSame('2027-05-27', $feriados['Corpus Christi']);
        $this->assertSame('2027-01-22', $feriados['Día del Estado Plurinacional']);
    }
}
