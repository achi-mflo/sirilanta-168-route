<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <style>
        @font-face {
            font-family: 'THSarabunNew';
            src: url('{{ public_path('fonts/THSarabunNew.ttf') }}') format('truetype');
        }

        @page {
            margin: 0;
        }

        body {
            margin: 10px;
            font-size: 11pt;
            line-height: 1.1;
        }

        .banner {
            width: 3.85in;
            height: 0.7in;
            display: block;
            margin: 0 auto 15px auto;
        }

        .text-center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .mt-2 {
            margin-top: 10px;
        }

        .mt-3 {
            margin-top: 15px;
        }

        .line {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }

        .title {
            font-size: 18pt;
            font-weight: bold;
            text-align: center;
            margin-top: 5px;
        }

        .warning {
            color: red;
            text-align: center;
            font-weight: bold;
            border-top: 1px dashed red;
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            margin: 0;
            padding-bottom: 10px;
        }

        .content {
            padding: 0 10px;
        }

        .section {
            margin-bottom: 8px;
            padding-bottom: 8px;
        }

        .page-break {
            page-break-before: always;
        }

        .thai {
            font-family: "THSarabunNew", sans-serif;
            font-size: 18pt;
        }

        .page-container {
            position: relative;
            min-height: 100vh;
            padding-bottom: 50px;
        }

    </style>
</head>
<body>

    @foreach ($booking->bookingSubRoutes as $bookingSubRoute)
    <div class="page-container">
    <img class="banner" src="{{ $bannerBase64 }}" alt="Banner">


    <div class="" style="font-size: 20pt;font-weight: bold;text-align: center;">BOARDING PASS</div>

    <div class="text-center mt-2" style="font-size: 17pt;text-align: center;">
        <strong>TICKET NO.:</strong> {{ $bookingSubRoute->pivot->ticketno }}<br>
        FOR <strong style="color: red;font-size: 22pt;font-weight: bold;">{{ $booking->adult_passenger+$booking->child_passenger+$booking->infant_passenger }}</strong> PASSENGER(S)
    </div>

    <div class="line"></div>

    <div class="content">
        <div class="section text-center title">
            <strong>{{ $booking->agent_name ?? 'TigerLineFerryTICKET' }}</strong><br>
            {{ $booking->route_name ?? 'SIRILANTA SPEED BOAT' }}
        </div>

        <div class="section" style="width: 100%;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="text-align: left;">
                        <strong>INVOICE NO.:</strong> {{ $booking->bookingno ?? '-' }}
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                        {{ number_format($booking->totalamt ?? 0, 2) }}
                    </td>
                </tr>
            </table>
        </div>

        <div class="section">
            <strong>DEPARTURE FROM:</strong> {{ $bookingSubRoute->route->departStation->name_en ?? '-' }}<br>
            {{ \Carbon\Carbon::parse($bookingSubRoute->pivot->traveldate)->format('d/m/Y') }} &nbsp;&nbsp;&nbsp; {{ $bookingSubRoute->depart_time->format('H:i') ?? '-' }}<br>
           <br> <strong>DESTINATION TO:</strong> {{ $bookingSubRoute->route->destStation->name_en ?? '-' }}<br>
            {{ \Carbon\Carbon::parse($bookingSubRoute->pivot->traveldate)->format('d/m/Y') }} &nbsp;&nbsp;&nbsp; {{ $bookingSubRoute->arrival_time->format('H:i') ?? '-' }}
        </div>

        <div class="section">
            <strong>CONTACT PERSON:</strong> <span class="thai">{{ $booking->defaultCustomer[0]->fullname ?? '-' }}</span><br>
            <strong>PHONE:</strong> {{ $booking->defaultCustomer[0]->mobile ?? '-' }}
        </div>
    </div>
    <div class="warning" style="font-size: 18pt;font-weight: bold;text-align: center;">NON-REFUNDABLE TICKET</div>
    </div>

    @if (!$loop->last)
    <div class="page-break"></div>
    @endif
    @endforeach


</body>
</html>
