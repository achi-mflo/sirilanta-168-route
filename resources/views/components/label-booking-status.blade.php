@props(['status'=>'DR'])

@if(isset($statuses[$status]))
<span class="{{ $statuses[$status]['class'] }}">{{ $statuses[$status]['text'] }}</span>
@else
<span class="text-warning">{{ $status }}</span>

@endif
