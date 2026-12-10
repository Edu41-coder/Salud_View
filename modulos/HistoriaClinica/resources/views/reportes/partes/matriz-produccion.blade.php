@use('App\Enums\GrupoEtario')
<x-tabla :columnas="['Grupo de edad', 'Nuevas F', 'Nuevas M', 'Repetidas F', 'Repetidas M', 'Total']">
    @foreach (GrupoEtario::cases() as $grupo)
        @php($n = $nuevas[$grupo->value] ?? ['F' => 0, 'M' => 0])
        @php($r = $repetidas[$grupo->value] ?? ['F' => 0, 'M' => 0])
        <tr>
            <td class="px-4 py-2">{{ $grupo->etiqueta() }}</td>
            <td class="px-4 py-2 tabular-nums">{{ $n['F'] }}</td>
            <td class="px-4 py-2 tabular-nums">{{ $n['M'] }}</td>
            <td class="px-4 py-2 tabular-nums">{{ $r['F'] }}</td>
            <td class="px-4 py-2 tabular-nums">{{ $r['M'] }}</td>
            <td class="px-4 py-2 font-medium tabular-nums">{{ array_sum($n) + array_sum($r) }}</td>
        </tr>
    @endforeach
    <tr class="bg-slate-50 font-semibold">
        <td class="px-4 py-2">Total</td>
        @foreach ([$nuevas, $repetidas] as $matriz)
            @foreach (['F', 'M'] as $sexo)
                <td class="px-4 py-2 tabular-nums">{{ array_sum(array_column($matriz, $sexo)) }}</td>
            @endforeach
        @endforeach
        <td class="px-4 py-2 tabular-nums">{{ $total }}</td>
    </tr>
</x-tabla>
