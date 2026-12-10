{{-- Alergias destacadas y antecedentes del paciente. Variables: $antecedentes (puede ser null), $paciente, $editar (bool). --}}
<section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
    <div class="mb-3 flex items-center justify-between gap-2">
        <h2 class="font-semibold text-slate-800">Antecedentes</h2>
        @if ($editar ?? false)
            <a href="{{ route('historia.antecedentes.edit', $paciente) }}" class="text-sm text-teal-700 hover:underline">Editar</a>
        @endif
    </div>

    @if (filled($antecedentes?->alergias))
        <p class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <span class="font-semibold">Alergias:</span> {{ $antecedentes->alergias }}
        </p>
    @else
        <p class="mb-3 text-sm text-slate-500">Sin alergias registradas.</p>
    @endif

    <dl class="space-y-2 text-sm">
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Personales</dt>
            <dd class="whitespace-pre-line text-slate-800">{{ $antecedentes?->personales ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Familiares</dt>
            <dd class="whitespace-pre-line text-slate-800">{{ $antecedentes?->familiares ?: '—' }}</dd>
        </div>
    </dl>
</section>
