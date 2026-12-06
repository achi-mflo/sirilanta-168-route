@extends('layouts.payment')

@section('content')

<style>
    .payment-choice-card {
        text-decoration: none;
        color: inherit;
        display: block;
        border: 2px solid #e9ecef;
        border-radius: 1rem;
        transition: all 0.25s ease;
        height: 100%;
        background: #fff;
    }

    .payment-choice-card:hover {
        border-color: var(--bs-primary);
        box-shadow: 0 0.5rem 1.5rem rgba(13, 110, 253, 0.15);
        color: inherit;
        transform: translateY(-2px);
    }

    .payment-choice-card .icon-wrap {
        width: 4rem;
        height: 4rem;
        border-radius: 1rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
    }

    .payment-choice-card.cash .icon-wrap {
        background: rgba(25, 135, 84, 0.12);
        color: #198754;
    }

    .payment-choice-card.credit .icon-wrap {
        background: rgba(13, 110, 253, 0.12);
        color: #0d6efd;
    }

</style>

<div class="row justify-content-center py-4">
    <div class="col-12">
        <div class="text-center mb-4">
            <h2 class="text-primary mb-1">Payment</h2>

        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-5 mb-4 mb-lg-0">
        <div class="card border-0 shadow-sm rounded-3 mb-4 overflow-hidden">
            <div class="card-body py-3 px-4">
                <div class="row align-items-center">
                    <div class="col">
                        <span class="text-muted small">Invoice No.</span>
                        <div class="fw-semibold">{{ $booking['invoiceno'] ?? '-' }}</div>
                    </div>
                    <div class="col-auto text-end">
                        <span class="text-muted small">Total</span>
                        <div class="fw-bold text-primary fs-4">{{ number_format($booking['totalamt'] ?? 0, 2) }} ฿</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 align-items-stretch">
            @if ($allowCash ?? true)
            <div class="col-12 col-md-6">
                <a href="{{ route('checkout.cash.create', ['booking_id' => $booking['id']]) }}" class="payment-choice-card card p-4 text-center">
                    <div class="icon-wrap mx-auto mb-3 cash">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <h5 class="mb-1 text-warning">Pay with Cash</h5>
                    <p class="text-muted small mb-0">ชำระเงินสด ณ จุดรับชำระ</p>
                </a>
            </div>
            @endif

            @if ($allowCard ?? true)
            <div class="col-12 col-md-6">
                <a href="{{ route('checkout.index', ['invoiceno' => $booking['invoiceno'], 'payment_condition' => 'credit-card']) }}" class="payment-choice-card card p-4 text-center credit">
                    <div class="icon-wrap mx-auto mb-3 credit">
                        <i class="bi bi-credit-card-2-front"></i>
                    </div>
                    <h5 class="mb-1 text-primary">Pay with Credit Card</h5>
                    <p class="text-muted small mb-0">ชำระด้วยบัตรเครดิต / เดบิต</p>
                    <p class="text-muted small mb-0">(อาจมีค่าธรรมเนียมเพิ่มเติม)</p>
                </a>
            </div>
            @endif
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-5">
        <x-payment.booking-summary :booking="$booking" />
    </div>
</div>
@endsection
