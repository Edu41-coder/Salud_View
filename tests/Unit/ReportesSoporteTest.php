<?php

namespace Tests\Unit;

use App\Enums\GrupoEtario;
use App\Support\SemanaEpidemiologica;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Etapa 10: piezas comunes de los reportes (semana epidemiológica y grupos de edad del SNIS).
 */
class ReportesSoporteTest extends TestCase
{
    /** @return array<string, array{string, int, int, string}> fecha, año, semana, domingo de inicio */
    public static function semanas(): array
    {
        return [
            '2026 empieza el domingo 4 de enero' => ['2026-01-04', 2026, 1, '2026-01-04'],
            'los primeros días de 2026 son de la última de 2025' => ['2026-01-03', 2025, 53, '2025-12-28'],
            '2025 empieza el 29 de diciembre de 2024' => ['2024-12-29', 2025, 1, '2024-12-29'],
            'un miércoles cualquiera' => ['2026-12-09', 2026, 49, '2026-12-06'],
            'el sábado cierra la semana' => ['2026-12-12', 2026, 49, '2026-12-06'],
            'fin de 2026 ya es de 2027' => ['2027-01-02', 2026, 52, '2026-12-27'],
            '2027 empieza el 3 de enero' => ['2027-01-03', 2027, 1, '2027-01-03'],
        ];
    }

    #[DataProvider('semanas')]
    public function test_semana_epidemiologica_de_domingo_a_sabado(string $fecha, int $anio, int $numero, string $inicio): void
    {
        $semana = SemanaEpidemiologica::deFecha(CarbonImmutable::parse($fecha));

        $this->assertSame([$anio, $numero, $inicio], [$semana->anio, $semana->numero, $semana->inicio->toDateString()]);
        $this->assertTrue($semana->inicio->isSunday());
        $this->assertTrue($semana->fin()->isSaturday());
        $this->assertSame($semana->clave(), SemanaEpidemiologica::desdeTexto($semana->clave())->clave());
    }

    public function test_numero_de_semanas_y_navegacion(): void
    {
        $this->assertSame(53, SemanaEpidemiologica::semanasDelAnio(2025));
        $this->assertSame(52, SemanaEpidemiologica::semanasDelAnio(2026));
        $this->assertSame('2025-53', SemanaEpidemiologica::de(2026, 1)->anterior()->clave());
        $this->assertSame('2027-01', SemanaEpidemiologica::de(2026, 52)->siguiente()->clave());
        $this->assertNull(SemanaEpidemiologica::desdeTexto('2026-53'));
        $this->assertNull(SemanaEpidemiologica::desdeTexto('semana-3'));
    }

    public function test_grupo_de_edad_a_la_fecha_de_la_atencion(): void
    {
        $atencion = CarbonImmutable::parse('2026-12-09');
        $grupo = fn (string $nacimiento) => GrupoEtario::para(CarbonImmutable::parse($nacimiento), $atencion);

        $this->assertSame(GrupoEtario::Menor6Meses, $grupo('2026-06-10'));
        $this->assertSame(GrupoEtario::De6MesesA1, $grupo('2026-06-09'));
        $this->assertSame(GrupoEtario::De1A4, $grupo('2025-12-09'));
        $this->assertSame(GrupoEtario::De6MesesA1, $grupo('2025-12-10'));
        $this->assertSame(GrupoEtario::De5A9, $grupo('2021-12-09'));
        $this->assertSame(GrupoEtario::De15A19, $grupo('2007-01-01'));
        $this->assertSame(GrupoEtario::De20A39, $grupo('2006-12-09'));
        $this->assertSame(GrupoEtario::De60YMas, $grupo('1966-12-09'));
        $this->assertSame(GrupoEtario::De50A59, $grupo('1966-12-10'));
    }
}
