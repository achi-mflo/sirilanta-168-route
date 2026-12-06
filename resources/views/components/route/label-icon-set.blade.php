@props(['icons'=>[]])
<div class="d-flex align-items-center flex-wrap">

    @if (!empty($icons))
    @foreach ($icons as $icon)
    <div class="avatar avatar-sm me-4 position-relative">
        <img src="{{ asset('images/icon-route/ico-'.$icon.'.png') }}" alt="Avatar">
        <small></small>

    </div>
    @endforeach
    @endif
</div>
