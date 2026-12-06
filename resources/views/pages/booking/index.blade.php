@extends('layouts.default')

@section('content')
<style>
    .table th,
    .table td {
        padding: 6px 10px !important;
        /* ปรับได้ตามต้องการ */
        vertical-align: middle;
        /* จัดให้อยู่ตรงกลางแนวตั้ง */
    }

</style>

<x-card>
    <div class="row">
        <div class="col-12 text-end mb-3">
            <a class="" data-bs-toggle="collapse" href="#collapseExample" role="button" aria-expanded="false" aria-controls="collapseExample">
                <i class="icon-base ti tabler-selector icon-sm"></i> Search Form
            </a>
        </div>
        <div class="col-12">
            @props(['method' => 'GET', 'action' => ''])
            <form novalidate class="bs-validate" id="frm" method="{{ $method }}" action="{{ $action }}">
                <input type="hidden" name="ispdf" id="ispdf" value="N">
                <div class="row collapse" id="collapseExample">
                    <div class="col-12 col-md-4">
                        <x-station.selection name="depart_station_id" label="Station From" />
                    </div>
                    <div class="col-12 col-md-4">
                        <x-station.selection name="dest_station_id" label="Station To" />
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="form-floating mb-3">
                            <select class="form-select" id="trip_type" aria-label="" name="trip_type">
                                <option value="" selected>-- All --</option>
                                @foreach ($tripTypes as $key => $_title)
                                <option value="{{ $key }}" @selected($tripType==$key)>{{ $_title }}
                                </option>
                                @endforeach
                            </select>
                            <label for="trip_type">Trip Type</label>
                        </div>
                    </div>


                    <div class="col-12 col-md-3">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="ticketno" name="ticketno" value="{{ $ticketno }}">
                            <label for="ticketno">Ticket Number</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="bookingno" name="bookingno" value="{{ $bookingno }}">
                            <label for="bookingno">Invoice Number</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-floating mb-3">
                            <select class="form-select" id="status" aria-label="" name="status">
                                <option value="" selected>-- All --</option>
                                @foreach ($bookingStatus as $key => $status)
                                <option value="{{ $key }}">{{ $status['title'] }}</option>
                                @endforeach
                            </select>
                            <label for="status">Status</label>
                        </div>
                    </div>

                    <div class="col-12 col-md-3">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="customername" name="customername" value="{{ $customername }}">
                            <label for="customername">Customer</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="email" name="email" value="{{ $email }}">
                            <label for="email">Email</label>
                        </div>
                    </div>
                </div>
                <div class="row">

                    <div class="col-12 col-md-3">

                        <x-form.float.selection name="date_type" label="By Date" :options="['booking_date'=>'By Booking Date','travel_date'=>'By Travel Date']" :default="$date_type" />
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="form-floating mb-3">

                            <input type="text" id="bs-rangepicker-range" name="daterange" class="form-control" />
                            <label for="bs-rangepicker-range" class="form-label">Date Range</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-5">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="search_text" name="search_text" value="{{ $searchText }}">
                            <label for="email">Search Text</label>
                        </div>
                    </div>
                    <div class="col-12 text-end">
                        <a class="btn btn-secondary" href="{{ route('booking.index') }}"><i class="fa-solid fa-arrows-rotate"></i> Clear</a>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i>
                            Search</button>
                    </div>
                </div>
            </form>

        </div>
    </div>
    <hr>
    <div class="row">
        <div class="col-12 col-lg-8 mb-3">
            <a href="{{ route('booking.index') }}" class="btn btn-secondary me-2">
                All API
            </a>

            @foreach ($agents as $agent)
            <a href="{{ route('booking.index', ['agent_id' => $agent->id]) }}" class="me-2 btn @if ($agent_id == $agent->id) btn-primary
            @else btn-outline-primary @endif">

                {{ $agent->name }}
            </a>
            @endforeach
        </div>
        <div class="col">
            <div class="d-flex justify-content-end mb-3">
                <button type="button" id="exportExcel" class="btn btn-success btn-sm me-2"><i class="icon-base ti tabler-file-type-xls icon-sm"></i> Export Excel</button>
                <button type="button" id="exportPDF" class="btn btn-secondary btn-sm"><i class="icon-base ti tabler-file-type-pdf icon-sm"></i> Export PDF</button>
            </div>

        </div>

        @php
        $totalPassenger = 0;
        $totalRegular = 0;
        $totalNett = 0;
        @endphp

        <div class="col-12 order-2">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" style="width: 100%;" id="bookingTable">
                    <thead>
                        <tr>
                            <th class="text-center">Booking Date</th>
                            <th class="text-center">Travel Date</th>
                            <th><small>Invoice No</small></th>
                            <th>API</th>
                            <th>Ticket No</th>
                            <th class="text-center">Status</th>

                            <th style="width: 160px; white-space: nowrap;">Contact Person</th>
                            <th><i class="icon-base ti tabler-friends"></i></th>
                            <th class="text-end">List</th>
                            <th class="text-end">Nett</th>
                            <th>Route</th>


                            <th>Bank/Agent Ref.</th>
                            <th>Amend</th>
                            <th class="text-center">Action</th>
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

                                @if ($booking['traveldate'] == $todayDate)
                                <br>
                                <span class="badge bg-label-success"><small>Today</small></span>
                                @endif
                            </td>
                            <td>

                                <small>
                                    <a href="javascript:void(0);" class="iframe-modal" modal-id="#modal-iframe-time" modal-url="{{ route('booking.show', ['booking' => $booking['id'],'v'=>'modal']) }}">{{ $booking['bookingno'] }}</a>

                                </small>
                            </td>
                            <td class="text-center">

                                @if (!empty($booking['agent_logo']))
                                <div class="avatar avatar-xs">
                                    <img src="{{ asset($booking['agent_logo']) }}" alt="" class="rounded-circle">
                                </div>
                                @endif
                            </td>

                            <td><small>{{ $booking['ticketno'] }}</small></td>
                            <td class="text-center">
                                <small>
                                    <x-label-booking-status :status="$booking['status']" /></small>
                            </td>

                            <td>
                                {{ Str::limit($booking['customer_name'], 25, '...') }}

                                @if (!empty($booking['email']))
                                <div class="d-flex">
                                    <a href="javascript::void()" data-bs-toggle="modal" data-id="{{ $booking['id'] }}" data-name="{{ $booking['customer_name'] }}" data-email="{{ $booking['email'] }}" data-bs-target="#emailModal"><i class="icon-base ti tabler-mail"></i></a>
                                </div>
                                @endif

                            </td>
                            <td class="text-center">
                                <span class="pointer" data-bs-toggle="tooltip" data-bs-placement="top" title="Adult:{{ $booking['adult_passenger'] }} | Child:{{ $booking['child_passenger'] }} | Infant: {{ $booking['infant_passenger'] }}">{{ $booking['total_passenger'] }}</span>

                            </td>
                            <td class="text-end">
                                <x-label-price :price="$booking['totalamt']" digit="0" />
                            </td>
                            <td class="text-end">
                                <x-label-price :price="$booking['nettamt']" digit="4" />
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
                            <td class="text-center">
                                <x-button.dropdown editUrl="" :deleteUrl="route('booking.destroy', ['booking' => $booking['id']])">

                                    <li>
                                        <a class="dropdown-item" href="{{ route('booking.show', ['booking' => $booking['id']]) }}"><i class="icon-base ti tabler-device-projector icon-22px"></i> View/Edit</a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('print.detail', ['bookingno' => $booking['bookingno']]) }}" target="_blank"><i class="icon-base ti tabler-file-type-pdf icon-22px"></i> Print
                                            Detail</a>
                                    </li>
                                </x-button.dropdown>
                            </td>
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
                            <td colspan="7" class="text-end">Total {{ number_format(sizeof($bookings)) }} bookings</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        </div>

        <div class="col-12 order-1 mb-4">
            <div class="row gy-3 mb-3">
                <div class="col-md-3 col-6">
                    <div class="d-flex align-items-center">
                        <div class="badge rounded bg-label-primary me-4 p-2">
                            <i class="icon-base ti tabler-chart-pie-2 icon-lg"></i>
                        </div>
                        <div class="card-info">
                            <h5 class="mb-0">{{ number_format(sizeof($bookings)) }}</h5>
                            <small>Booking</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="d-flex align-items-center">
                        <div class="badge rounded bg-label-info me-4 p-2">
                            <i class="icon-base ti tabler-users icon-lg"></i>
                        </div>
                        <div class="card-info">
                            <h5 class="mb-0">{{ $totalPassenger }}</h5>
                            <small>Passenger</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6" style="display: none;">
                    <div class="d-flex align-items-center">
                        <div class="badge rounded bg-label-danger me-4 p-2">
                            <i class="icon-base ti tabler-currency-dollar icon-lg"></i>
                        </div>
                        <div class="card-info">
                            <h5 class="mb-0">{{ number_format($totalRegular, 0) }}฿</h5>
                            <small>List Price</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="d-flex align-items-center">
                        <div class="badge rounded bg-label-success me-4 p-2">
                            <i class="icon-base ti tabler-currency-dollar icon-lg"></i>
                        </div>
                        <div class="card-info">
                            <h5 class="mb-0">{{ number_format($totalNett, 4) }}฿</h5>
                            <small>Nett Price</small>
                        </div>
                    </div>
                </div>
                <div class="col-12" style="display: none;">
                    <p>Booking information from {{ $startDate }} to {{ $endDate }}</p>
                </div>
            </div>
        </div>
    </div>
</x-card>

@include('pages.booking.modal.email')

@stop

@section('modal')
<x-modal id="modal-iframe-time" title="" size="modal-xl">
    <iframe id="url" src="" width="100%" height="600" style="border: none;"></iframe>
</x-modal>
@stop




@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/tableexport/5.2.0/js/tableexport.min.js"></script>




<script>
    document.getElementById('exportExcel').addEventListener('click', function() {
        let table = document.getElementById("bookingTable");
        let wb = XLSX.utils.table_to_book(table);
        XLSX.writeFile(wb, "booking-report.xlsx");
    });

</script>

<script>
    function closeEmailModal() {
        // ปิด modal
        const modal = document.getElementById('emailModal');
        const bootstrapModal = bootstrap.Modal.getInstance(modal);
        bootstrapModal.hide();

        // ล้างค่าฟอร์ม
        document.querySelector('#emailModal form').reset();
    }


    $(document).ready(function() {
        let start = moment("{{ $startDate }}");
        let end = moment("{{ $endDate }}");

        $("#bs-rangepicker-range").daterangepicker({
            startDate: start
            , endDate: end
            , ranges: {
                Today: [moment(), moment()]
                , Yesterday: [moment().subtract(1, 'days'), moment().subtract(1, 'days')]
                , 'Last 7 Days': [moment().subtract(6, 'days'), moment()]
                , 'Last 30 Days': [moment().subtract(29, 'days'), moment()]
                , 'This Month': [moment().startOf('month'), moment().endOf('month')]
                , 'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            }
            , "locale": {
                "format": "DD/MM/YYYY"
            , }
            , opens: isRtl ? 'left' : 'right'
        }, function(start, end) {
            console.log("Selected range:", start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
        });

        $('#exportPDF').on('click', function() {
            $('#ispdf').val('Y');

            // เปลี่ยน target ชั่วคราว
            var form = $('#frm');
            form.attr('target', '_blank');

            form.submit();

            // คืนค่ากลับเป็นปกติ (optional)
            setTimeout(() => form.removeAttr('target'), 100);
        });

        $('.iframe-modal').on('click', function() {
            let id = $(this).attr('modal-id');
            let url = $(this).attr('modal-url');
            console.log(url);
            $('#url').attr('src', url);
            //location.reload();
            $(id).modal('show');
        });


        $('#bt-send').on('click', function() {
            showLoading();

            //const $row = $(this).closest('tr');
            const $saveBtn = $(this);
            // ดึงข้อมูลจากแต่ละ input/select/checkbox
            const token = $('meta[name="csrf-token"]').attr('content');
            const booking_id = $('#booking_id').val();
            const email = $('#customer_email').val();
            const message = $('#message').val();
            console.log(message);

            $.ajax({
                url: '/api/email/send-custom-booking'
                , method: 'POST'
                , data: {
                    _token: token
                    , booking_id: booking_id
                    , email: email
                    , message: message

                }
                , success: function(res) {
                    closeEmailModal();
                    hideLoading();
                    console.log(res.message);

                }
                , error: function() {
                    alert('เกิดข้อผิดพลาด');
                }
            });
        });




    });

    document.addEventListener('DOMContentLoaded', function() {
        var editModal = document.getElementById('emailModal');
        editModal.addEventListener('show.bs.modal', function(event) {
            console.log('show');
            var button = event.relatedTarget;

            // ดึงค่าจาก data-attribute
            var id = button.getAttribute('data-id');
            var name = button.getAttribute('data-name');
            var email = button.getAttribute('data-email');


            // ใส่ค่าลงใน input ของ modal
            document.getElementById('booking_id').value = id;
            document.getElementById('customer_name').textContent = name;
            document.getElementById('customer_email').value = email;
        });
    });

</script>

@stop
