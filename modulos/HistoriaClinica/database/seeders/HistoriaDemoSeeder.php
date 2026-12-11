<?php

namespace Modulos\HistoriaClinica\database\seeders;

use App\Enums\Sexo;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Models\Antecedentes;
use Modulos\HistoriaClinica\Models\Cie10;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;
use Modulos\HistoriaClinica\Services\ControlesPrenatales;
use Modulos\HistoriaClinica\Services\AtencionesEnfermeria;
use Modulos\HistoriaClinica\Services\Partos;
use Modulos\HistoriaClinica\Services\Suplementos;
use Modulos\HistoriaClinica\Services\Preconsultas;

/**
 * Consultas ficticias de la Dra. Mamani, y controles prenatales y de crecimiento de
 * enfermería, para mostrar la historia clínica. Solo desarrollo.
 */
class HistoriaDemoSeeder extends Seeder
{
    /** [días atrás, motivo, examen, plan, cie10, tipo, signos, receta] */
    private const CONSULTAS = [
        [40, 'Dolor de garganta y fiebre de 2 días.', 'Faringe congestiva, amígdalas hipertróficas sin exudado.', 'Líquidos abundantes, reposo. Control si persiste la fiebre más de 3 días.',
            'J02.9', 'definitivo', [110, 70, 88, 18, 38.2, 95, 62.0, 158.0], [['Paracetamol 500 mg comprimidos', 12, '1 comprimido cada 8 horas si hay fiebre o dolor.']]],
        [21, 'Control de presión arterial.', 'Paciente asintomática. Ruidos cardiacos rítmicos.', 'Continuar tratamiento, dieta baja en sal, control en un mes.',
            'I10', 'definitivo', [142, 90, 76, 16, 36.5, 96, 71.5, 156.0], [['Enalapril 10 mg comprimidos', 30, '1 comprimido cada día por la mañana.']]],
        [7, 'Ardor al orinar desde hace 3 días.', 'Puño percusión negativa. Abdomen blando, dolor leve en hipogastrio.', 'Examen general de orina. Hidratación.',
            'N39.0', 'presuntivo', [118, 76, 80, 17, 36.9, 97, 58.0, 152.0], [['Nitrofurantoína 100 mg cápsulas', 14, '1 cápsula cada 12 horas por 7 días.']]],
    ];

    /** Diagnósticos frecuentes para las consultas breves que llenan los reportes (Etapa 10). */
    private const FRECUENTES = ['J00', 'J00', 'J06.9', 'J06.9', 'A09', 'A09', 'J02.9', 'N39.0', 'I10', 'E11.9', 'K29.7', 'J18.9', 'J20.9', 'Z00.1', 'Z34.9', 'A90', 'B57.1'];

    public function run(): void
    {
        if (! Cie10::query()->exists()) {
            $this->call(Cie10Seeder::class);
        }

        $this->programas();

        $medica = Personal::whereHas('usuario', fn ($q) => $q->where('usuario', 'dra.mamani'))->first();
        if (! $medica || Consulta::query()->exists()) {
            return;
        }

        $servicio = Servicio::where('codigo', 'MGEN')->value('id');
        $pacientes = Paciente::where('sin_documento', false)->orderBy('apellido_paterno')->limit(3)->get();

        foreach ($pacientes as $n => $paciente) {
            Antecedentes::create([
                'paciente_id' => $paciente->id,
                'alergias' => $n === 0 ? 'Penicilina (urticaria).' : null,
                'personales' => $n === 1 ? 'Hipertensión arterial desde 2022.' : 'Sin antecedentes de importancia.',
                'familiares' => 'Madre con diabetes tipo 2.',
            ]);

            foreach (self::CONSULTAS as $i => [$dias, $motivo, $examen, $plan, $codigo, $tipo, $signos, $receta]) {
                $fecha = now()->subDays($dias + $n)->setTime(8 + $i, 30);

                $consulta = Consulta::create([
                    'centro_id' => $medica->centro_id,
                    'paciente_id' => $paciente->id,
                    'personal_id' => $medica->id,
                    'servicio_id' => $servicio,
                    'atendida_en' => $fecha,
                    'primera_vez' => $i === 0,
                    'estado' => EstadoConsulta::Cerrada,
                    'cerrada_en' => $fecha->copy()->addMinutes(15),
                    'motivo' => $motivo,
                    'enfermedad_actual' => 'Refiere el cuadro descrito, sin otros síntomas.',
                    'examen_fisico' => $examen,
                    'plan' => $plan,
                    ...array_combine(Consulta::SIGNOS, $signos),
                ]);

                $consulta->diagnosticos()->create(['cie10_codigo' => $codigo, 'tipo' => TipoDiagnostico::from($tipo), 'principal' => true, 'orden' => 1]);

                $documento = $consulta->receta()->create(['emitida_en' => $consulta->cerrada_en]);
                foreach ($receta as $j => [$medicamento, $cantidad, $indicaciones]) {
                    $documento->items()->create(['orden' => $j + 1, 'medicamento' => $medicamento, 'cantidad' => $cantidad, 'indicaciones' => $indicaciones]);
                }
            }
        }

        $this->consultasBreves($medica, $servicio);
    }

    /**
     * Etapa 12: dos embarazos en control, dos niños con controles de crecimiento (sin puntaje
     * Z hasta que se importen las tablas de la OMS) y una preconsulta de hoy; y dos atenciones
     * de enfermería (Etapa 18).
     */
    private function programas(): void
    {
        $enfermera = Personal::whereHas('usuario', fn ($q) => $q->where('usuario', 'enf.ticona'))->first();
        if (! $enfermera || Embarazo::query()->exists()) {
            return;
        }

        $prenatal = app(ControlesPrenatales::class);
        $embarazos = [];
        $ninos = [];
        $crecimiento = app(ControlesCrecimiento::class);
        $nuevo = fn (array $datos) => Paciente::factory()->create(['centro_registro_id' => $enfermera->centro_id, ...$datos]);

        // [nombre, edad, semanas de embarazo hoy, riesgo, controles en semanas]
        foreach ([['Lucía', 27, 26, 'bajo', [10, 16, 22]], ['Noemí', 17, 37, 'alto', [12, 20, 28, 34, 36]]] as [$nombre, $edad, $semanas, $riesgo, $controles]) {
            $madre = $nuevo(['nombres' => $nombre, 'sexo' => Sexo::Femenino, 'fecha_nacimiento' => now()->subYears($edad)->subDays(40)]);
            $fum = today()->subWeeks($semanas);
            $embarazo = $embarazos[$nombre] = $prenatal->captar($madre, $enfermera, [
                'fum' => $fum->toDateString(), 'gestas' => $edad > 20 ? 2 : 1, 'partos' => $edad > 20 ? 1 : 0, 'cesareas' => 0, 'abortos' => 0,
                'riesgo' => $riesgo, 'factores_riesgo' => $riesgo === 'alto' ? 'Adolescente.' : null,
            ]);
            foreach ($controles as $i => $semana) {
                $prenatal->registrarControl($embarazo, $enfermera, [
                    'fecha' => $fum->copy()->addWeeks($semana)->toDateString(),
                    'peso' => 56 + $semana * 0.35, 'presion_sistolica' => 105 + $i * 2, 'presion_diastolica' => 70,
                    'altura_uterina' => $semana >= 20 ? $semana - 2 : null, 'fcf' => $semana >= 12 ? 140 : null,
                    'presentacion' => $semana >= 28 ? 'cefalica' : null, 'movimientos_fetales' => $semana >= 20 ? true : null,
                    'hierro' => $semana >= 16,
                ]);
            }
        }

        // [nombre, sexo, edad en días, controles: [días de edad, peso, talla, medición]]
        foreach ([
            ['Mateo', Sexo::Masculino, 420, [[30, 4.5, 54.5, 'acostado'], [120, 6.9, 63.0, 'acostado'], [240, 8.4, 70.1, 'acostado'], [390, 9.6, 75.8, 'acostado']]],
            ['Valentina', Sexo::Femenino, 1150, [[760, 10.9, 84.2, 'de_pie'], [1120, 12.6, 92.5, 'de_pie']]],
        ] as [$nombre, $sexo, $dias, $controles]) {
            $nino = $ninos[$nombre] = $nuevo(['nombres' => $nombre, 'sexo' => $sexo, 'fecha_nacimiento' => today()->subDays($dias)]);
            foreach ($controles as [$edad, $peso, $talla, $medicion]) {
                $crecimiento->registrar($nino, $enfermera, [
                    'fecha' => $nino->fecha_nacimiento->copy()->addDays($edad)->toDateString(), 'peso' => $peso, 'talla' => $talla, 'medicion' => $medicion,
                ]);
            }
        }

        // Preconsulta de hoy: sus signos pasan a la consulta que abra la Dra. Mamani.
        $adulto = Paciente::where('sin_documento', false)->orderBy('apellido_paterno')->first();
        app(Preconsultas::class)->registrar($adulto, $enfermera, [
            'presion_sistolica' => 128, 'presion_diastolica' => 82, 'frecuencia_cardiaca' => 78, 'temperatura' => 37.1,
            'saturacion' => 95, 'peso' => 66.5, 'talla' => 157, 'nota' => 'Refiere dolor de cabeza desde ayer.',
        ]);

        // Etapa 15: exámenes de Lucía, el parto de Noemí (hace 4 días) con su control de puerperio y
        // suplementos de Mateo y Valentina.
        foreach ([['grupo_factor', 'O Rh+', false], ['hemoglobina', '10,6 g/dl', true], ['vih', 'No reactivo', false], ['sifilis', 'No reactivo', false]] as [$tipo, $resultado, $alterado]) {
            $prenatal->registrarExamen($embarazos['Lucía'], $enfermera, ['tipo' => $tipo, 'fecha' => today()->subWeeks(12)->toDateString(), 'resultado' => $resultado, 'alterado' => $alterado]);
        }
        $partos = app(Partos::class);
        $partos->registrar($embarazos['Noemí'], $enfermera, [
            'fecha_hora' => now()->subDays(4)->setTime(5, 40)->toDateTimeString(), 'tipo' => 'vaginal', 'lugar' => 'este_centro', 'atendido_por' => 'enfermeria',
            'recien_nacidos' => [['sexo' => 'F', 'vivo' => true, 'peso_gramos' => 2950, 'talla' => 48.5, 'perimetro_cefalico' => 33.5, 'apgar_1' => 8, 'apgar_5' => 9]],
        ]);
        $partos->registrarPuerperio($embarazos['Noemí'], $enfermera, [
            'fecha' => today()->subDays(2)->toDateString(), 'presion_sistolica' => 110, 'presion_diastolica' => 70, 'temperatura' => 36.7,
            'involucion_normal' => true, 'loquios_normales' => true, 'lactancia_exclusiva' => true, 'anticoncepcion' => 'implante', 'hierro' => true,
            'proximo_control' => today()->addDays(5)->toDateString(),
        ]);
        (new SuplementosSeeder)->run(); // por si no se cargaron los datos base
        $suplementos = app(Suplementos::class);
        $suplementos->entregar($ninos['Mateo'], $enfermera, 'VITA', 1, $ninos['Mateo']->fecha_nacimiento->copy()->addDays(185)->toDateString());
        $suplementos->entregar($ninos['Mateo'], $enfermera, 'CHISPITAS', 1, $ninos['Mateo']->fecha_nacimiento->copy()->addDays(190)->toDateString());
        $suplementos->entregar($ninos['Valentina'], $enfermera, 'HIERRO', 1, $ninos['Valentina']->fecha_nacimiento->copy()->addDays(760)->toDateString());

        // Etapa 18: atenciones de enfermería (una de hace tres días, ya cerrada, y una de hoy).
        $atenciones = app(AtencionesEnfermeria::class);
        $otro = Paciente::where('sin_documento', false)->orderByDesc('apellido_paterno')->first();
        $atenciones->registrar($otro, $enfermera, [
            'motivo' => 'Herida en la mano al cortar leña.', 'procedimientos' => ['curacion'],
            'presion_sistolica' => 118, 'presion_diastolica' => 76, 'observaciones' => 'Herida limpia, sin signos de infección. Volver en 48 horas.',
        ])->update(['atendida_en' => now()->subDays(3)]);
        $atenciones->registrar($otro, $enfermera, [
            'motivo' => 'Control de la herida.', 'procedimientos' => ['curacion', 'inyectable'],
            'temperatura' => 36.8, 'observaciones' => 'Buena evolución. Se aplica antitetánica.',
            'medicamentos' => [['medicamento' => 'Toxoide tetánico-diftérico (dT)', 'cantidad' => 1, 'indicaciones' => '0,5 ml IM']],
            'pedir_farmacia' => false,
        ]);
    }

    /**
     * Consultas cerradas cortas, repartidas en los últimos 45 días entre todos los pacientes
     * de demostración, para que los reportes de producción, morbilidad y vigilancia tengan cifras.
     */
    private function consultasBreves(Personal $medica, ?string $servicio): void
    {
        mt_srand(2026);
        $pacientes = Paciente::orderBy('id')->get(['id', 'sexo'])->all();
        $vistos = [];

        for ($i = 0; $i < 90; $i++) {
            $elegido = $pacientes[mt_rand(0, count($pacientes) - 1)];
            $paciente = $elegido->id;
            $fecha = now()->subDays(mt_rand(1, 45))->setTime(mt_rand(8, 15), mt_rand(0, 59));
            $codigo = self::FRECUENTES[mt_rand(0, count(self::FRECUENTES) - 1)];
            if ($codigo === 'Z34.9' && $elegido->sexo !== Sexo::Femenino) {
                $codigo = 'J00'; // control de embarazo, solo mujeres
            }

            $consulta = Consulta::create([
                'centro_id' => $medica->centro_id,
                'paciente_id' => $paciente,
                'personal_id' => $medica->id,
                'servicio_id' => $servicio,
                'atendida_en' => $fecha,
                'primera_vez' => ! isset($vistos[$paciente]),
                'estado' => EstadoConsulta::Cerrada,
                'cerrada_en' => $fecha->copy()->addMinutes(12),
                'motivo' => 'Consulta de demostración.',
            ]);
            $vistos[$paciente] = true;

            $consulta->diagnosticos()->create(['cie10_codigo' => $codigo, 'tipo' => TipoDiagnostico::Definitivo, 'principal' => true, 'orden' => 1]);
        }
    }
}
