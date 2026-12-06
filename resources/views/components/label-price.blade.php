@props([
'price'=>0,
'digit'=>2
])

<span>{{ number_format($price,$digit) }}฿</span>
