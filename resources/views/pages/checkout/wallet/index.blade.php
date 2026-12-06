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
    <div class="col-12 ">
        <div class="text-center mb-4">
            <h2 class="text-primary mb-1">Payment</h2>
        </div>
    </div>
    <div class="col-12 col-lg-6 col-xl-5 mb-4 mb-lg-0">
        <div class="card border-0 shadow-sm rounded-3 mb-4 overflow-hidden">
            <div class="card-body py-3 px-4">
                <div class="row align-items-center">
                    <div class="col-6">
                        <span class="text-muted small">Invoice No.</span>
                        <div class="fw-semibold">{{ $booking['invoiceno'] ?? '-' }}</div>
                    </div>
                    <div class="col-6 text-end">
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <div class="fw-bold text-primary fs-4">{{ number_format($bookingAmt ?? 0, 2) }} ฿</div>
                            @if (($agentDiscountAmt ?? 0) > 0)
                            <button type="button" class="btn btn-link link-secondary p-0 border-0" data-bs-toggle="collapse" data-bs-target="#walletPaymentDetails" aria-expanded="false" aria-controls="walletPaymentDetails" title="ดูรายละเอียด">
                                <i class="bi bi-info-circle fs-5"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="collapse" id="walletPaymentDetails">
                    <div class="mt-3 pt-3 border-top">
                        <div class="row">
                            <div class="col">
                                Wallet Balance
                            </div>
                            <div class="col-auto text-end">
                                <div class="fw-bold text-success fs-6">{{ number_format($walletBalance, 2) }} ฿</div>
                            </div>
                        </div>
                        <div class="row align-items-center gy-2">
                            <div class="col-6">
                                <span class="text-muted small">ยอดตั๋ว</span>
                            </div>
                            <div class="col-6 text-end">
                                <div class="fw-semibold">{{ number_format($bookingAmt ?? 0, 2) }} ฿</div>
                            </div>

                            <div class="col-6">
                                <span class="text-danger small">
                                    Discount
                                    @if (($agentDiscountType ?? 'percentage') === 'amount')
                                    {{ number_format($agentDiscount ?? 0, 2) }} ฿
                                    @else
                                    {{ $agentDiscount ?? 0 }}%
                                    @endif
                                </span>
                            </div>
                            <div class="col-6 text-end">
                                <div class="fw-bold text-danger">-{{ number_format($agentDiscountAmt ?? 0, 2) }} ฿</div>
                            </div>

                            <div class="col-6">Use Wallet</div>
                            <div class="col-6 text-end">
                                <div class="fw-bold text-primary">{{ number_format($useWalletAmt ?? 0, 2) }} ฿</div>
                            </div>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row">
                    <div class="col text-center">
                        <form action="{{ route('checkout.wallet.store', ['booking_id' => $booking['id']]) }}" method="POST">
                            @csrf
                            <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
                            <input type="hidden" name="sales_partner_id" value="{{ $salesPartner['id'] }}">
                            <input type="hidden" name="amount" value="{{ $useWalletAmt }}">
                            @if ($walletBalance >= $useWalletAmt)
                            <button type="submit" class="btn btn-success">Confirm</button>
                            @elseif (!empty($topupUrl))
                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#walletTopupModal">
                                Top up & Confirm
                            </button>
                            @else
                            <button type="button" class="btn btn-danger" disabled>Insufficient wallet</button>
                            @endif

                            <a href="{{ route('checkout.cash.index', ['booking_id' => $booking['id']]) }}" class="btn btn-secondary">Back</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6 col-xl-5">
        <x-payment.booking-summary :booking="$booking" />
    </div>
</div>

@if (!empty($topupUrl))
<div class="modal fade" id="walletTopupModal" tabindex="-1" aria-labelledby="walletTopupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="walletTopupModalLabel">Wallet Top up</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe
                    id="wallet-topup-iframe"
                    title="Wallet Top up"
                    src="about:blank"
                    data-src="{{ $topupUrl }}"
                    style="width: 100%; height: min(75vh, 720px); border: 0;"
                ></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="wallet-topup-done-btn">
                    Done — Refresh balance
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const modalEl = document.getElementById('walletTopupModal');
    const iframe = document.getElementById('wallet-topup-iframe');
    const doneBtn = document.getElementById('wallet-topup-done-btn');
    if (!modalEl || !iframe) return;

    modalEl.addEventListener('show.bs.modal', () => {
        const src = iframe.dataset.src;
        if (!src) return;
        iframe.setAttribute('src', src);
    });

    doneBtn?.addEventListener('click', () => {
        window.location.reload();
    });
})();
</script>
@endif
@endsection
