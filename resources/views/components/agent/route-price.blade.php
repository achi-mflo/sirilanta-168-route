@props(['name'=>'','discount'=>0,'price'=>0,'id'=>''])
@php
$u_id = $id.'_'.$name;
@endphp
<div>
    <small>
        <x-label-price :price="$price" /></small> /
    <small>
        <strong class="text-success" id="{{ $u_id }}_label_result">{{ number_format($price-$discount) }}</strong>
    </small>
    <input type="number" name="{{ $name }}" id="{{ $id }}_{{ $name }}" class="form-control form-control-sm" value="{{ $discount }}" data-action="route-discount" data-id="{{$id }}" data-name="{{ $name }}" data-price="{{ $price }}">
</div>
