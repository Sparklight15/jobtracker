{{-- Dropdown opsi/status untuk modal Form Lowongan. Nilai = id; status bawaan = tahap "unapplied". --}}
@php
    $items = $type === 'status' ? $statuses : $options->get($type, collect());
    $default = $type === 'status'
        ? optional($statuses->first(fn ($s) => $s->stage_key->value === 'unapplied'))->id
        : null;
@endphp
<select class="input-field" data-mk="{{ $k }}">
    <option value="">-</option>
@foreach ($items as $item)
    <option value="{{ $item->id }}"{{ $item->id === $default ? ' selected' : '' }}>{{ $type === 'status' ? $item->name : $item->value }}</option>
@endforeach
</select>