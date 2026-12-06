@extends('emails.layouts.default')

@section('content')
<div class="content">
    <strong>Dear: {{$customer_name}}</strong><br>
    <strong>Your Ticket Number: {{ $ticketno }}</strong><br><br>

    <p>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Thank you for choosing 168 Ferry.com! Your reservation has been
        confirmed.<br>
        Please find the details of your travel arrangements, as attached "Tigerline Ticket No {{
                    $ticketno
                }}.pdf".<br>
        When checking-in with the Tigerline Stations / Staff, please refer to Your Ticket Number. Also, have a
        valid photo ID ready for verification by our check-in staff.<br>
        If you would like to change your reservation, please call our call center at +6681 358 8989
        (09:00-21:00) or Email 168ferry@gmail.com and refer to this number. Please note that change fees may
        apply.
    </p><br><br>

    Kind regards,<br>
    Your Tigerline Ferry Team
</div>
@stop
