@props(['titulo', 'subtitulo' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold text-slate-800">{{ $titulo }}</h1>
        @if ($subtitulo)
            <p class="mt-1 text-sm text-slate-600">{{ $subtitulo }}</p>
        @endif
    </div>
    <div class="flex gap-2">{{ $slot }}</div>
</div>
