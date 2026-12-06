@extends('emails.layouts.default')

@section('content')

<div class="content">
    <p>Dear <strong>{{ $booking->customer_name }}</strong>,</p>
    <p>{{ $customMessage  }}</p>


</div>
@stop
