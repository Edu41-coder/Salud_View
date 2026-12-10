<?php

namespace Modulos\HistoriaClinica\database\seeders;

use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Models\Antecedentes;
use Modulos\HistoriaClinica\Models\Cie10;
use Modulos\HistoriaClinica\Models\Consulta;

/**
 * Consultas ficticias de la Dra. Mamani para mostrar la historia clínica. Solo desarrollo.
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

    public function run(): void
    {
        if (! Cie10::query()->exists()) {
            $this->call(Cie10Seeder::class);
        }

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
    }
}
