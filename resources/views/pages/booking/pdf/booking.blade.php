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
    $totalRegular = 0;
    $totalNett = 0;
    @endphp
    <div class="table-container">
        <h3>Booking</h3>
        <p style="font-size: 9pt;">{{ $date_type }}: <strong>{{ $daterange }}</strong> </p>
        <hr>
        <table>
            <thead>
                <tr>
                    <th class="">Booking Date</th>
                    <th>Travel Date</th>
                    <th><small>Invoice No</small></th>
                    <th>API</th>
                    <th>Ticket No</th>
                    <th>Status</th>
                    <th style="width: 120px; white-space: nowrap;">Contact Person</th>
                    <th></th>
                    <th class="text-end">List</th>
                    <th class="text-end">Nett</th>
                    <th>Route</th>
                    <th>Bank/Agent Ref.</th>
                    <th>Amend</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                <tr>
                    <td>
                        <small>
                            <x-label-date-time :datetime="$booking['created_at']" /></small>
                    </td>
                    <td class="text-center">
                        <small>
                            <x-label-date :date="$booking['traveldate']" /></small>
                    </td>
                    <td>
                        <small>{{ $booking['bookingno'] }}</small>
                    </td>
                    <td class="text-center">
                        <small>{{ $booking['agent_name'] }}</small>
                    </td>

                    <td><small>{{ $booking['ticketno'] }}</small></td>
                    <td class="text-center">
                        <small>
                            <x-label-booking-status :status="$booking['status']" /></small>
                    </td>
                    <td class="thai">
                        {{$booking['customer_name']}}
                    </td>
                    <td class="text-center">
                        <span class="pointer" data-bs-toggle="tooltip" data-bs-placement="top" title="Adult:{{ $booking['adult_passenger'] }} | Child:{{ $booking['child_passenger'] }} | Infant: {{ $booking['infant_passenger'] }}">{{ $booking['total_passenger'] }}</span>

                    </td>
                    <td class="text-end">
                        {{ number_format($booking['totalamt'],2) }}
                    </td>
                    <td class="text-end">
                        {{ number_format($booking['nettamt'],2) }}
                    </td>
                    <td class="text-center">
                        {{ $booking['route'] }}
                        <div class="d-flex">
                            <span class="badge bg-label-primary">
                                <x-label-time :time="$booking['depart_time']" />-
                                <x-label-time :time="$booking['arrival_time']" />
                            </span>
                        </div>
                    </td>


                    <td class="text-center"><small>{{ $booking['referenceno'] }}</small></td>
                    <td class="text-center">{{ $booking['amend'] }}</td>
                </tr>

                @php
                if ($booking['status'] == 'CO') {
                $totalPassenger += $booking['total_passenger'];
                $totalRegular += $booking['totalamt'];
                $totalNett += $booking['nettamt'];
                }

                @endphp
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" class="text-end" style="font-size: 8pt;">Total {{ number_format(sizeof($bookings)) }} bookings</td>
                    <td style="font-size: 8pt;">{{ number_format(($totalPassenger)) }}</td>
                    <td style="font-size: 8pt;">{{ number_format(($totalRegular),2) }}</td>
                    <td style="font-size: 8pt;">{{ number_format(($totalNett),2) }}</td>
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        </table>
    </div>

</body>
</html>
