{{-- Baris tabel Opsi dicetak server. Sel kosong tetap punya data-type; sel berisi punya data-id. --}}
@foreach ($optionRows as $row)
    <tr>
        <td class="mt-sl mt-no">{{ $loop->iteration }}</td>
        @foreach ($optionColumns as $key)
            @php
                $cell = $row[$key] ?? null;
                $attrs = 'data-type="'.e($key).'"';
                if ($cell) {
                    $attrs .= ' data-id="'.$cell->id.'"';
                    if ($key === 'status') {
                        $attrs .= ' data-stage="'.$cell->stage_key->value.'"';
                    }
                }
            @endphp
            <td {!! $attrs !!}>{{ $cell ? ($key === 'status' ? $cell->name : $cell->value) : '' }}</td>
        @endforeach
        <td class="mt-sr"></td>
    </tr>
@endforeach