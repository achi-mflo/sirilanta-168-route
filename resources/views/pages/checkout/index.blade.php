@extends('layouts.payment')

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-12">
        <div class="text-center mb-4">
            <h2 class="text-primary mb-1">Payment</h2>
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-5 mb-4 mb-lg-0">
        @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card border-0 shadow-sm rounded-3 mb-3 overflow-hidden">
            <div class="card-body py-3 px-4">
                <div class="row align-items-center mb-2">
                    <div class="col">
                        <span class="text-muted small">Invoice No.</span>
                        <div class="fw-semibold">{{ $booking['invoiceno'] }}</div>
                    </div>
                    <div class="col-auto text-end">
                        <span class="text-muted small">Amount</span>
                        <div class="fw-bold">{{ number_format($booking['totalamt'], 2) }} ฿</div>
                    </div>
                </div>
                <div class="row align-items-center">
                    <div class="col">
                        <span class="text-muted small">Processing Fee ({{ number_format($fee * 100, 1) }}%)</span>
                    </div>
                    <div class="col-auto text-end">
                        <div class="fw-semibold">{{ number_format($booking['totalamt'] * $fee, 2) }} ฿</div>
                    </div>
                </div>
                <hr>
                <div class="row align-items-center">
                    <div class="col">
                        <span class="fw-bold">Total Amount</span>
                    </div>
                    <div class="col-auto text-end">
                        <div class="fw-bold text-success fs-4">
                            {{ number_format(($booking['totalamt'] * $fee) + $booking['totalamt'], 2) }} ฿
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('checkout.pay') }}" method="POST">
            @csrf
            <input type="hidden" name="invoiceno" value="{{ $booking['invoiceno'] }}">
            <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">

            <div class="card border-0 shadow-sm rounded-3 mb-3 overflow-hidden">
                <div class="card-body py-3 px-4">
                    <x-payment.tctp-list :channels="$channels ?? null" />
                </div>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-primary payment-button">
                    Proceed to payment <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>

    <div class="col-12 col-lg-6 col-xl-5">
        <x-payment.booking-summary :booking="$booking" />
    </div>
</div>
@endsection
