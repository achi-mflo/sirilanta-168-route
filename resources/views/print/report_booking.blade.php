<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking List</title>
    <style>
        body {

            font-family: Arial, sans-serif;
            margin: 0;
            padding: 40px;
        }

        .table-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;

            margin: 0 auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #fafafa;
            text-transform: uppercase;
            font-size: 14px;
            letter-spacing: 0.5px;
            color: #555;
        }

        th,
        td {
            text-align: left;
            padding: 12px 18px;
            border-bottom: 1px solid #eee;
        }

        tbody tr:hover {
            background-color: #f8f8f8;
        }

        td {
            font-size: 15px;
            color: #333;
        }

        .status-approved {
            color: #00c851;
            font-weight: 600;
        }

        .text-center {
            text-align: center;
        }

        /* เงาบนขอบ container */
        .table-container::after {
            content: '';
            display: block;
            height: 10px;
            background: linear-gradient(to bottom, rgba(255, 255, 255, 0) 0%, #ffe6dc 100%);
        }

        .thai {
            font-family: "THSarabunNew", sans-serif;
            font-size: 11pt;
        }

    </style>
</head>
<body>


    @php
    $totalPassenger = 0;

    @endphp

    <div class="table-container">
        <h3>Booking Report</h3>
        <p style="font-size: 9pt;">Booking Date: <strong>{{ $daterange }}</strong> | Station From: <strong>{{ $stationFrom }}</strong> | Station To:<strong>{{ $stationTo }}</strong> | Time: <strong>{{ $time }}</strong> | API: <strong>{{ $agent }}</strong></p>
        <hr>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>INVOICENO.</th>
                    <th>TICKETNO.</th>
                    <th>ROUTE</th>
                    <th>LEAD NAME</th>
                    <th>EMAIL</th>
                    <th>PASSENGER</th>
                    <th>API</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $booking->invoiceno }}</td>
                    <td>{{ $booking->ticketno }}</td>
                    <td>
                        {{ $booking->route_name }}<br>
                        <x-label-time :time="$booking->depart_time" />/
                        <x-label-time :time="$booking->arrival_time" />
                    </td>
                    <td class="thai">{{ $booking->fullname }}</td>
                    <td>{{ $booking->email }}</td>
                    <td>{{ $booking->adult_passenger }}</td>
                    <td>{{ $booking->agent_name }}</td>
                    <td>
                        <x-label-booking-status :status="$booking->status" />
                    </td>
                </tr>
                @php
                $totalPassenger += $booking->adult_passenger;
                @endphp

                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="text-end"><strong>Total</strong></td>
                    <td><strong>{{ number_format($totalPassenger) }}</strong></td>
                    <td></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

</body>
</html>
