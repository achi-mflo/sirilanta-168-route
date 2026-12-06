@props([
    'label' => 'Station',
    'name' => '',
    'selected' => '',
    'isrequire' => true,
    'empty' => '- ALL -',
    'showAll' => false,
    'allLabel' => '- ALL -',
    'allValue' => 'all',
])

<div class="form-floating mb-2">
    <select class="form-select" name="{{ $name }}" id="{{ $name }}" @required($isrequire)>
        <option value="" @selected($selected === '' || $selected === null)>{{ $empty }}</option>
        @if ($showAll)
        <option value="{{ $allValue }}" @selected($selected == $allValue)>{{ $allLabel }}</option>
        @endif
        @foreach ($options as $index => $stations)
        <optgroup label="{{ $index }}">
            @foreach ($stations as $key => $station)
            <option value="{{ $key }}" @selected($selected == $key)>
                {{ $station }}
            </option>
            @endforeach
        </optgroup>
        @endforeach
    </select>

    <label for="{{ $name }}">{{ $label }} @if ($isrequire)
        <strong class="text-danger">*</strong>
        @endif</label>
</div>
