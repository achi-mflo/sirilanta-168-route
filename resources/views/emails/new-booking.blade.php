@extends('emails.layouts.default')

@section('content')

<div class="content">
    <p>
        A new booking has just been created in the system.
        Please find the booking details below:
    </p>
    <hr>

    <p>
        <strong>Invoice Number:</strong> {{ $booking['bookingno'] }}<br>
        <strong>Travel Date:</strong>
        <x-label-date :date="$booking['departdate']" /><br>
        <strong>Total Passengers:</strong> {{ $booking['adult_passenger']+$booking['child_passenger']+$booking['infant_passenger'] }}<br>
    </p>

    <hr>
    @foreach ($booking['booking_sub_routes'] as $booking_sub_route)
    <p>
        <strong>Departure: </strong>
        {{ \Carbon\Carbon::parse($booking_sub_route['depart_time'], 'UTC')->setTimezone('Asia/Bangkok')->format('H:i') }}
        -
        <x-station.label-name :station="$booking_sub_route['route']['depart_station']" /><br>
        <strong>Destination: </strong>
        {{ \Carbon\Carbon::parse($booking_sub_route['arrival_time'], 'UTC')->setTimezone('Asia/Bangkok')->format('H:i') }} -
        <x-station.label-name :station="$booking_sub_route['route']['dest_station']" />
    </p>
    @endforeach
    <hr>

    <p>
        Please ensure availability and prepare for this booking accordingly.
    </p>

    <p>
        You can view the booking details in the admin system for further actions.
    </p>

    <p>
        Thank you,<br>
        <strong>Booking System Notification</strong>
    </p>


</div>
@stop
