@props(['booking'])

@php
$tripTypes = [
'O' => 'ONE-WAY',
'R' => 'ROUND-TRIP',
'M' => 'MULTIPLE',
];
$tripTypeLabel = $tripTypes[$booking['trip_type'] ?? ''] ?? strtoupper($booking['trip_type'] ?? '-');
$adult = (int) ($booking['adult_passenger'] ?? 0);
$child = (int) ($booking['child_passenger'] ?? 0);
$infant = (int) ($booking['infant_passenger'] ?? 0);
$routes = $booking['routes'] ?? [];
$departdate = $booking['departdate'] ?? null;
$totalAmt = (float) ($booking['totalamt'] ?? 0);

// ใช้ราคาจาก route ถ้ามี ไม่เช่นนั้นคำนวณจากยอดรวม
$firstRoute = $routes[0] ?? [];
$adultUnit = (float) ($firstRoute['price'] ?? 0);
$childUnit = (float) ($firstRoute['child_price'] ?? 0);
$infantUnit = (float) ($firstRoute['infant_price'] ?? 0);

if ($adultUnit <= 0 && $adult> 0 && $child === 0 && $infant === 0) {
    $adultUnit = $totalAmt / $adult;
    } elseif ($adultUnit <= 0 && ($adult + $child + $infant)> 0) {
        $adultUnit = $totalAmt / max($adult + $child + $infant, 1);
        }

        $adultLine = round($adultUnit * $adult, 2);
        $childLine = round(($childUnit > 0 ? $childUnit : $adultUnit) * $child, 2);
        $infantLine = round(($infantUnit > 0 ? $infantUnit : 0) * $infant, 2);
        @endphp

        <style>
            .booking-summary-card {
                background: #fff;
                border: 1px solid #e9ecef;
                border-radius: 1rem;
                box-shadow: 0 0.25rem 1rem rgba(0, 0, 0, 0.06);
            }

            .booking-summary-card .summary-title {
                color: #0d3b66;
                font-weight: 700;
                font-size: 1.15rem;
                letter-spacing: 0.02em;
            }

            .booking-summary-card .route-box {
                border: 1px solid #dee2e6;
                border-radius: 0.75rem;
                overflow: hidden;
            }

            .booking-summary-card .route-date {
                background: #fff3e6;
                color: #e67e22;
                font-weight: 600;
                text-align: center;
                padding: 0.65rem 1rem;
                font-size: 0.95rem;
            }

            .booking-summary-card .route-body {
                padding: 1rem 1.15rem;
            }

            .booking-summary-card .route-label {
                color: #9aa0a6;
                font-size: 0.7rem;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                margin-bottom: 0.15rem;
            }

            .booking-summary-card .station-title {
                color: #212529;
                font-weight: 700;
                font-size: 1rem;
                line-height: 1.3;
            }

            .booking-summary-card .station-sub {
                color: #9aa0a6;
                font-size: 0.8rem;
                margin-top: 0.1rem;
            }

            .booking-summary-card .route-time {
                color: #0d6efd;
                font-weight: 700;
                font-size: 1.35rem;
                line-height: 1.1;
            }

            .booking-summary-card .route-time-label {
                color: #9aa0a6;
                font-size: 0.7rem;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                margin-top: 0.15rem;
            }

            .booking-summary-card .route-divider {
                border: 0;
                border-top: 1px dashed #dee2e6;
                margin: 0.9rem 0;
            }

            .booking-summary-card .fare-row {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                gap: 1rem;
                margin-bottom: 0.35rem;
            }

            .booking-summary-card .fare-label {
                color: #0d6efd;
                font-weight: 500;
            }

            .booking-summary-card .fare-value {
                color: #212529;
                font-weight: 700;
            }

            .booking-summary-card .qty-label,
            .booking-summary-card .qty-value {
                color: #6c757d;
                font-size: 0.95rem;
            }

            .booking-summary-card .total-row {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                gap: 1rem;
                padding-top: 0.75rem;
                border-top: 1px solid #dee2e6;
                margin-top: 0.75rem;
            }

            .booking-summary-card .total-label,
            .booking-summary-card .total-value {
                color: #212529;
                font-weight: 700;
                font-size: 1.05rem;
            }

        </style>

        <div {{ $attributes->merge(['class' => 'booking-summary-card p-4']) }}>
            <h5 class="summary-title text-center mb-0">
                Summary {{ $tripTypeLabel }}
            </h5>
            <p class="text-center text-muted small mb-2">รายละเอียดการจอง</p>

            @forelse ($routes as $index => $route)
            @php
            $depart = $route['departure_station'] ?? [];
            $dest = $route['destination_station'] ?? [];
            $departName = $depart['name'] ?? $depart['name_th'] ?? '-';
            $destName = $dest['name'] ?? $dest['name_th'] ?? '-';
            $departNick = $depart['nickname'] ?? null;
            $destNick = $dest['nickname'] ?? null;
            $departPier = $depart['piername'] ?? $depart['piername_th'] ?? null;
            $destPier = $dest['piername'] ?? $dest['piername_th'] ?? null;
            $boatType = $route['boat_type'] ?? null;
            $travelDate = $route['traveldate'] ?? $departdate;
            $dateLabel = $travelDate
            ? \Carbon\Carbon::parse($travelDate)->locale('en')->translatedFormat('l j F Y')
            : '-';
            @endphp

            <div class="route-box mb-3">
                <div class="route-date">{{ $dateLabel }}</div>
                <div class="route-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div style="min-width: 0;">
                            <div class="route-label">Departure from / ต้นทาง</div>
                            <div class="station-title">
                                {{ $departName }}
                                @if ($departNick)
                                [{{ $departNick }}]
                                @endif
                            </div>
                            @if ($departPier)
                            <div class="station-sub">{{ $departPier }}</div>
                            @elseif ($boatType)
                            <div class="station-sub">{{ strtoupper($boatType) }}</div>
                            @endif
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="route-time">{{ $route['departure_time'] ?? '--:--' }}</div>
                            <div class="route-time-label">Depart / ออก</div>
                        </div>
                    </div>

                    <hr class="route-divider">

                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div style="min-width: 0;">
                            <div class="route-label">Destination to / ปลายทาง</div>
                            <div class="station-title">
                                {{ $destName }}
                                @if ($destNick)
                                [{{ $destNick }}]
                                @endif
                            </div>
                            @if ($destPier)
                            <div class="station-sub">{{ $destPier }}</div>
                            @elseif ($boatType)
                            <div class="station-sub">{{ strtoupper($boatType) }}</div>
                            @endif
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="route-time">{{ $route['arrival_time'] ?? '--:--' }}</div>
                            <div class="route-time-label">Arrive / ถึง</div>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="route-box mb-3">
                <div class="route-date">
                    {{ $departdate ? \Carbon\Carbon::parse($departdate)->locale('en')->translatedFormat('l j F Y') : '-' }}
                </div>
                <div class="route-body text-muted text-center py-2">ไม่มีข้อมูลเส้นทาง</div>
            </div>
            @endforelse

            <div class="pt-1">
                @if ($adultUnit > 0)
                <div class="fare-row">
                    <span class="fare-label">Fare / ราคา</span>
                    <span class="fare-value">{{ number_format($adultUnit, 2) }} THB</span>
                </div>
                @endif

                @if ($adult > 0)
                <div class="fare-row">
                    <span class="qty-label">Adult / ผู้ใหญ่ X {{ $adult }}</span>
                    <span class="qty-value">{{ number_format($adultLine, 2) }} THB</span>
                </div>
                @endif

                @if ($child > 0)
                <div class="fare-row">
                    <span class="qty-label">Child x {{ $child }} / เด็ก x {{ $child }}</span>
                    <span class="qty-value">{{ number_format($childLine, 2) }} THB</span>
                </div>
                @endif

                @if ($infant > 0)
                <div class="fare-row">
                    <span class="qty-label">Infant x {{ $infant }} / เด็กอายุน้อยกว่า 2 ปี x {{ $infant }}</span>
                    <span class="qty-value">{{ number_format($infantLine, 2) }} THB</span>
                </div>
                @endif

                <div class="total-row">
                    <span class="total-label">Total / รวม</span>
                    <span class="total-value">THB {{ number_format($totalAmt, 2) }}</span>
                </div>
            </div>
        </div>
