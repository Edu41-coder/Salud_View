<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Http\Requests\AclaracionRequest;
use Modulos\HistoriaClinica\Http\Requests\ConsultaRequest;
use Modulos\HistoriaClinica\Models\Antecedentes;
use Modulos\HistoriaClinica\Models\Cie10;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\Diagnostico;
use Modulos\HistoriaClinica\Models\Preconsulta;
use Modulos\HistoriaClinica\Models\RecetaItem;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\RegistroConsultas;

/**
 * Escribir, cerrar, ver, aclarar e imprimir la receta de una consulta.
 */
class ConsultaController extends Controller
{
    public function __construct(private readonly RegistroConsultas $registro) {}

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.consultas');

        $consulta = $this->registro->abrir($paciente, ConsultaPolicy::profesional($request->user()));

        return redirect()->route('historia.consultas.edit', $consulta);
    }

    public function show(Consulta $consulta): View
    {
        $this->authorize('view', $consulta);

        Auditoria::registrar('ver', $consulta);
        $consulta->load(['paciente', 'personal', 'servicio', 'diagnosticos.cie10', 'receta.items', 'aclaraciones.personal']);

        return view('historia::consultas.ver', [
            'consulta' => $consulta,
            'antecedentes' => Antecedentes::where('paciente_id', $consulta->paciente_id)->first(),
        ]);
    }

    public function edit(Consulta $consulta): View
    {
        $this->authorize('update', $consulta);

        $consulta->load(['paciente', 'servicio', 'diagnosticos.cie10', 'receta.items']);

        return view('historia::consultas.editar', [
            'consulta' => $consulta,
            'preconsulta' => Preconsulta::with('personal')->where('consulta_id', $consulta->id)->first(),
            'antecedentes' => Antecedentes::where('paciente_id', $consulta->paciente_id)->first(),
            'diagnosticos' => $this->diagnosticosDelFormulario($consulta),
            'principal' => (int) old('principal', max(0, $consulta->diagnosticos->search(fn (Diagnostico $d) => $d->principal))),
            'prescripciones' => old('prescripciones', $consulta->receta?->items->map(fn (RecetaItem $i) => [
                'medicamento' => $i->medicamento, 'cantidad' => $i->cantidad, 'indicaciones' => $i->indicaciones,
            ])->all() ?? []),
            'tipos' => TipoDiagnostico::opciones(),
        ]);
    }

    public function update(ConsultaRequest $request, Consulta $consulta): RedirectResponse
    {
        $this->authorize('update', $consulta);

        $this->registro->guardar($consulta, $request->validated());

        if ($request->input('accion') === 'cerrar') {
            $this->registro->cerrar($consulta);

            return redirect()->route('historia.consultas.show', $consulta)->with('exito', 'Consulta cerrada.');
        }

        return redirect()->route('historia.consultas.edit', $consulta)->with('exito', 'Borrador guardado.');
    }

    public function destroy(Consulta $consulta): RedirectResponse
    {
        $this->authorize('delete', $consulta);

        $this->registro->descartar($consulta);

        return redirect()->route('historia.paciente', $consulta->paciente_id)->with('exito', 'Borrador descartado.');
    }

    public function aclarar(AclaracionRequest $request, Consulta $consulta): RedirectResponse
    {
        $this->authorize('aclarar', $consulta);

        $this->registro->aclarar($consulta, ConsultaPolicy::profesional($request->user()), $request->validated('texto'));

        return redirect()->route('historia.consultas.show', $consulta)->with('exito', 'Aclaración agregada.');
    }

    public function receta(Consulta $consulta): View
    {
        $this->authorize('view', $consulta);

        $consulta->load(['paciente', 'personal', 'centro', 'receta.items']);
        abort_unless($consulta->estaCerrada() && $consulta->receta?->items->isNotEmpty(), 404);

        Auditoria::registrar('imprimir-receta', $consulta);

        return view('historia::consultas.receta', ['consulta' => $consulta]);
    }

    /**
     * Filas de diagnósticos para el formulario (lo enviado si hubo un error, o lo guardado),
     * con la descripción de cada código.
     *
     * @return list<array{codigo: string, descripcion: string, tipo: string}>
     */
    private function diagnosticosDelFormulario(Consulta $consulta): array
    {
        $filas = old('diagnosticos', $consulta->diagnosticos->map(fn (Diagnostico $d) => [
            'codigo' => $d->cie10_codigo, 'tipo' => $d->tipo->value,
        ])->all());

        $filas = array_values(array_filter((array) $filas, fn ($f) => is_array($f) && filled($f['codigo'] ?? null)));
        $descripciones = Cie10::whereIn('codigo', array_column($filas, 'codigo'))->pluck('descripcion', 'codigo');

        return array_map(fn (array $f) => [
            'codigo' => (string) $f['codigo'],
            'descripcion' => $descripciones[$f['codigo']] ?? 'Código no encontrado en el catálogo',
            'tipo' => (string) ($f['tipo'] ?? TipoDiagnostico::Presuntivo->value),
        ], $filas);
    }
}
