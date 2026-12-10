<div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
    <p class="text-sm text-slate-500">{{ $titulo }}</p>
    <p class="mt-1 text-3xl font-semibold text-slate-800">{{ number_format($valor, 0, ',', '.') }}</p>
    @isset($nota)<p class="mt-1 text-xs text-slate-500">{{ $nota }}</p>@endisset
</div>
