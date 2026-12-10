{{-- CPO-D y ceo-d de una atención. Variable: $atencion. --}}
<dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    <div class="rounded-md bg-slate-50 px-3 py-2"><dt class="text-xs text-slate-500">CPO-D (permanentes)</dt>
        <dd class="font-medium text-slate-800">{{ $atencion->cpod() }} <span class="text-xs font-normal text-slate-500">C{{ $atencion->cariados }} P{{ $atencion->perdidos }} O{{ $atencion->obturados }}</span></dd></div>
    <div class="rounded-md bg-slate-50 px-3 py-2"><dt class="text-xs text-slate-500">ceo-d (temporales)</dt>
        <dd class="font-medium text-slate-800">{{ $atencion->ceod() }} <span class="text-xs font-normal text-slate-500">c{{ $atencion->cariados_temporales }} e{{ $atencion->extraccion_temporales }} o{{ $atencion->obturados_temporales }}</span></dd></div>
</dl>
