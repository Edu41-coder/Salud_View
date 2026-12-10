<?php

namespace Modulos\Referencias\database\seeders;

use App\Enums\Departamento;
use App\Enums\TipoCentro;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Modulos\Referencias\Models\Referencia;
use Modulos\Referencias\Services\Derivaciones;

/**
 * Referencias de demostración: una al hospital de la red (sin respuesta todavía), una a un
 * hospital fuera de la red con su contrarreferencia en papel, y una que el hospital envió
 * a este centro. Solo desarrollo.
 */
class ReferenciasDemoSeeder extends Seeder
{
    public function run(): void
    {
        $medica = Personal::whereHas('usuario', fn ($q) => $q->where('usuario', 'dra.mamani'))->first();
        if (! $medica || Referencia::query()->exists()) {
            return;
        }

        $hospital = Centro::firstOrCreate(['codigo' => 'HM-002'], [
            'nombre' => 'Hospital Municipal Los Pinos', 'tipo' => TipoCentro::HospitalSegundoNivel,
            'departamento' => Departamento::LaPaz, 'municipio' => 'La Paz', 'direccion' => 'Calle 25 de Los Pinos', 'activo' => true,
        ]);

        $derivaciones = app(Derivaciones::class);
        [$a, $b, $c] = Paciente::where('sin_documento', false)->where('centro_registro_id', $medica->centro_id)
            ->orderBy('nombres')->limit(3)->get()->all();

        $derivaciones->enviar($a, $medica, [
            'centro_destino_id' => $hospital->id, 'servicio_destino' => 'Ginecología', 'prioridad' => 'urgente',
            'motivo' => 'Dolor pélvico de 3 días que no cede con analgésicos.', 'resumen' => 'Abdomen doloroso en hipogastrio, sin fiebre.',
            'diagnostico_codigo' => 'N94.9', 'diagnostico' => 'Dolor pélvico en estudio',
            'presion_sistolica' => 118, 'presion_diastolica' => 76, 'frecuencia_cardiaca' => 88, 'temperatura' => 36.8, 'consentimiento' => true,
        ]);

        $externa = $derivaciones->enviar($b, $medica, [
            'destino_externo' => 'Hospital de Clínicas, La Paz', 'servicio_destino' => 'Cardiología', 'prioridad' => 'programada',
            'motivo' => 'Hipertensión de difícil control con dos fármacos.', 'diagnostico_codigo' => 'I10', 'diagnostico' => 'Hipertensión arterial',
            'presion_sistolica' => 165, 'presion_diastolica' => 100, 'consentimiento' => true,
        ]);
        $externa->update(['fecha' => now()->subDays(12)]);
        $derivaciones->responder($externa, $medica, [
            'diagnostico_codigo' => 'I10', 'diagnostico' => 'Hipertensión arterial esencial',
            'resumen' => 'Ecocardiograma normal.', 'indicaciones' => 'Losartán 50 mg cada 12 horas; control mensual en su centro.',
        ]);

        // Enviada por el hospital a este centro (llega por la sincronización; aquí se crea sin
        // anotarla para subir, porque no es de este centro).
        Model::withoutEvents(fn () => (new Referencia)->forceFill([
            'centro_id' => $hospital->id, 'paciente_id' => $c->id, 'profesional' => 'Dr. Juan Pérez Mamani · Mat. LP-3321',
            'centro_destino_id' => $medica->centro_id, 'servicio_destino' => 'Medicina general', 'prioridad' => 'programada',
            'fecha' => now()->subDays(2), 'motivo' => 'Control posoperatorio de apendicectomía.', 'diagnostico_codigo' => 'Z48.8',
            'diagnostico' => 'Control posoperatorio', 'consentimiento' => true, 'origen' => $hospital->codigo,
        ])->save());
    }
}
