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

    .credit-rebate-banner {
        background: linear-gradient(135deg, rgba(25, 135, 84, 0.08) 0%, rgba(25, 135, 84, 0.14) 100%);
        border: 1px solid rgba(25, 135, 84, 0.2);
        border-radius: 0.75rem;
        padding: 0.875rem 1rem;
    }

    .credit-rebate-banner .rebate-icon {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 0.625rem;
        background: rgba(25, 135, 84, 0.15);
        color: #198754;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        flex-shrink: 0;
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
                        Credit
                        <span id="credit-refresh-status" class="text-muted small ms-1"></span>
                    </div>
                    <div class="col-auto text-end">
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <div id="credit-available-amount" class="fw-bold text-success fs-4" data-credit-available="{{ $creditAvailable }}">
                                {{ number_format($creditAvailable, 2) }} ฿
                            </div>
                            <button type="button" id="credit-refresh-btn" class="btn btn-link link-secondary p-0 border-0" title="Refresh credit">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <hr>
                <div class="row align-items-center">
                    <div class="col-6">
                        <span class="text-muted small">Invoice No.</span>
                        <div class="fw-semibold">{{ $booking['invoiceno'] ?? '-' }}</div>
                    </div>
                    <div class="col-6 text-end">
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <div class="fw-bold text-primary fs-4">{{ number_format($useCreditAmt ?? 0, 2) }} ฿</div>
                            @if (false)
                            <button type="button" class="btn btn-link link-secondary p-0 border-0" data-bs-toggle="collapse" data-bs-target="#creditPaymentDetails" aria-expanded="false" aria-controls="creditPaymentDetails" title="ดูรายละเอียด">
                                <i class="bi bi-info-circle fs-5"></i>
                            </button>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="collapse" id="creditPaymentDetails">
                    <div class="mt-3 pt-3 border-top">
                        <div class="row align-items-center gy-2">
                            <div class="col-6">
                                <span class="text-muted small">ยอดตั๋ว</span>
                            </div>
                            <div class="col-6 text-end">
                                <div class="fw-semibold">{{ number_format($bookingAmt ?? 0, 2) }} ฿</div>
                            </div>

                            @if (($discountAmt ?? 0) > 0)
                            <div class="col-6">
                                <span class="text-danger small">
                                    Discount
                                    @if (($discountType ?? 'percentage') === 'amount')
                                    {{ number_format($discount ?? 0, 2) }} ฿
                                    @else
                                    {{ $discount ?? 0 }}%
                                    @endif
                                </span>
                            </div>
                            <div class="col-6 text-end">
                                <div class="fw-bold text-danger">-{{ number_format($discountAmt, 2) }} ฿</div>
                            </div>
                            @endif

                            <div class="col-6">Use Credit</div>
                            <div class="col-6 text-end">
                                <div class="fw-bold text-primary">{{ number_format($useCreditAmt ?? 0, 2) }} ฿</div>
                            </div>

                            @if (($discountAmt ?? 0) > 0)
                            <div class="credit-rebate-banner mt-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="rebate-icon">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </span>
                                    <div class="flex-grow-1">
                                        <div class="text-muted small mb-1">เครดิตคืนหลังชำระ</div>
                                        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2">
                                            <span class="text-body">คุณจะได้รับเครดิตคืน</span>
                                            <span class="fw-bold text-success fs-5 mb-0">+{{ number_format($discountAmt, 2) }} ฿</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                        </div>
                    </div>
                </div>


                <hr>
                <div class="row">
                    <div class="col text-center">
                        <form action="{{ route('checkout.credit.store', ['booking_id' => $booking['id']]) }}" method="POST" id="credit-payment-form">
                            @csrf
                            <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
                            <input type="hidden" name="sales_partner_id" value="{{ $salesPartner['id'] }}">
                            <input type="hidden" name="amount" value="{{ $useCreditAmt }}">
                            <button type="submit" id="credit-confirm-btn" class="btn btn-success" @disabled($creditAvailable < $useCreditAmt)>
                                Confirm
                            </button>
                            <button type="button" id="credit-insufficient-btn" class="btn btn-danger" disabled @style(['display: none'=> $creditAvailable >= $useCreditAmt])>
                                Insufficient credit
                            </button>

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

<script>
    (() => {
        const salesPartnerId = @json($salesPartner['id']);
        const useCreditAmt = {
            {
                (float) $useCreditAmt
            }
        };
        const balanceUrl = @json(route('checkout.credit.balance'));
        const pollMs = 10000;

        const amountEl = document.getElementById('credit-available-amount');
        const statusEl = document.getElementById('credit-refresh-status');
        const refreshBtn = document.getElementById('credit-refresh-btn');
        const confirmBtn = document.getElementById('credit-confirm-btn');
        const insufficientBtn = document.getElementById('credit-insufficient-btn');
        const refreshIcon = refreshBtn ? .querySelector('i');

        let timer = null;
        let loading = false;

        const formatMoney = (value) =>
            Number(value).toLocaleString('en-US', {
                minimumFractionDigits: 2
                , maximumFractionDigits: 2
            });

        const setButtons = (creditAvailable) => {
            const enough = creditAvailable >= useCreditAmt;
            if (confirmBtn) {
                confirmBtn.disabled = !enough;
                confirmBtn.style.display = enough ? '' : 'none';
            }
            if (insufficientBtn) {
                insufficientBtn.style.display = enough ? 'none' : '';
            }
        };

        const updateCredit = (creditAvailable) => {
            if (!amountEl) return;
            const prev = Number(amountEl.dataset.creditAvailable || 0);
            amountEl.dataset.creditAvailable = String(creditAvailable);
            amountEl.textContent = `${formatMoney(creditAvailable)} ฿`;
            setButtons(creditAvailable);

            if (prev !== creditAvailable) {
                amountEl.classList.remove('text-success');
                amountEl.classList.add('text-primary');
                setTimeout(() => {
                    amountEl.classList.remove('text-primary');
                    amountEl.classList.add('text-success');
                }, 600);
            }
        };

        const fetchCredit = async (manual = false) => {
            if (loading) return;
            loading = true;
            if (statusEl) statusEl.textContent = manual ? 'updating...' : '';
            if (refreshIcon) refreshIcon.classList.add('spin-credit');

            try {
                const url = `${balanceUrl}?sales_partner_id=${encodeURIComponent(salesPartnerId)}`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                    , credentials: 'same-origin'
                , });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Failed to refresh credit');
                }
                updateCredit(Number(json.data.credit_available || 0));
                if (statusEl) {
                    const now = new Date();
                    statusEl.textContent = `updated ${now.toLocaleTimeString()}`;
                }
            } catch (e) {
                if (statusEl) statusEl.textContent = 'update failed';
                console.error(e);
            } finally {
                loading = false;
                if (refreshIcon) refreshIcon.classList.remove('spin-credit');
            }
        };

        refreshBtn ? .addEventListener('click', () => fetchCredit(true));
        timer = setInterval(() => fetchCredit(false), pollMs);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) fetchCredit(false);
        });
    })();

</script>

<style>
    @keyframes spin-credit {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    .spin-credit {
        display: inline-block;
        animation: spin-credit 0.8s linear infinite;
    }

</style>
@endsection
