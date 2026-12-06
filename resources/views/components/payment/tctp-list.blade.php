@props([
    'isfreecredit' => 'N',
    'bg' => '',
    'fee' => [],
    'channels' => null,
])

@php
    $enabledChannels = collect($channels ?? ['CC', 'GCARD', 'DPAY', 'THQR', 'GQR'])
        ->map(fn ($c) => strtoupper((string) $c))
        ->all();
    $firstChecked = collect(['CC', 'GCARD', 'DPAY', 'THQR', 'GQR'])
        ->first(fn ($c) => in_array($c, $enabledChannels, true));
@endphp

<style>
    .tctp-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .tctp-option {
        display: block;
        cursor: pointer;
        margin: 0;
    }

    .tctp-option input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .tctp-option-card {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 0.9rem 1rem;
        border: 1.5px solid #e9ecef;
        border-radius: 0.85rem;
        background: #fff;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease, transform 0.15s ease;
    }

    .tctp-option:hover .tctp-option-card {
        border-color: #b6d4fe;
        background: #f8fbff;
    }

    .tctp-option input:checked + .tctp-option-card {
        border-color: #0d6efd;
        background: linear-gradient(180deg, #f5f9ff 0%, #eef5ff 100%);
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
    }

    .tctp-option-check {
        width: 1.25rem;
        height: 1.25rem;
        border-radius: 50%;
        border: 2px solid #ced4da;
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: border-color 0.2s ease, background 0.2s ease;
    }

    .tctp-option-check::after {
        content: '';
        width: 0.5rem;
        height: 0.5rem;
        border-radius: 50%;
        background: transparent;
        transition: background 0.2s ease;
    }

    .tctp-option input:checked + .tctp-option-card .tctp-option-check {
        border-color: #0d6efd;
        background: #0d6efd;
    }

    .tctp-option input:checked + .tctp-option-card .tctp-option-check::after {
        background: #fff;
    }

    .tctp-option-body {
        flex: 1;
        min-width: 0;
    }

    .tctp-option-title {
        font-weight: 700;
        color: #212529;
        margin-bottom: 0.15rem;
        font-size: 0.95rem;
    }

    .tctp-option-desc {
        color: #6c757d;
        font-size: 0.78rem;
        margin-bottom: 0.45rem;
    }

    .tctp-option-brands {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem 0.55rem;
    }

    .tctp-option-brands img {
        height: 1.4rem;
        width: auto;
        max-width: 4.5rem;
        object-fit: contain;
        background: #fff;
        border: 1px solid #eef0f2;
        border-radius: 0.35rem;
        padding: 0.15rem 0.3rem;
    }

    .tctp-option-brands img.brand-wide {
        height: 1.25rem;
        max-width: 5.5rem;
    }
</style>

<div class="tctp-list">
    @if (in_array('CC', $enabledChannels, true))
    <label class="tctp-option" for="payment-method-1">
        <input class="payment-methods" type="radio" data-type="_2c2p" data-fee="Y" name="payment_method" id="payment-method-1" value="CC" @checked($firstChecked === 'CC')>
        <div class="tctp-option-card">
            <span class="tctp-option-check" aria-hidden="true"></span>
            <div class="tctp-option-body">
                <div class="tctp-option-title">Credit / Debit Card</div>
                <div class="tctp-option-desc">Pay with credit or debit card</div>
                <div class="tctp-option-brands">
                    <img src="{{ asset('icon-payment/visa_icon.svg') }}" alt="VISA" title="VISA">
                    <img src="{{ asset('icon-payment/mastercard_icon.svg') }}" alt="MasterCard" title="MasterCard">
                    <img src="{{ asset('icon-payment/jcb_icon.svg') }}" alt="JCB" title="JCB">
                </div>
            </div>
        </div>
    </label>
    @endif

    @if (in_array('GCARD', $enabledChannels, true))
    <label class="tctp-option" for="payment-method-2">
        <input class="payment-methods" type="radio" data-type="_2c2p" name="payment_method" id="payment-method-2" value="GCARD" @checked($firstChecked === 'GCARD')>
        <div class="tctp-option-card">
            <span class="tctp-option-check" aria-hidden="true"></span>
            <div class="tctp-option-body">
                <div class="tctp-option-title">Global Card</div>
                <div class="tctp-option-desc">International cards · UnionPay / Diners</div>
                <div class="tctp-option-brands">
                    <img src="{{ asset('icon-payment/unionpay_icon.svg') }}" alt="UnionPay" title="UnionPay">
                    <img src="{{ asset('icon-payment/diners_icon.svg') }}" alt="Diners" title="Diners">
                </div>
            </div>
        </div>
    </label>
    @endif

    @if (in_array('DPAY', $enabledChannels, true))
    <label class="tctp-option" for="payment-method-3">
        <input class="payment-methods" type="radio" data-type="_2c2p" name="payment_method" id="payment-method-3" value="DPAY" @checked($firstChecked === 'DPAY')>
        <div class="tctp-option-card">
            <span class="tctp-option-check" aria-hidden="true"></span>
            <div class="tctp-option-body">
                <div class="tctp-option-title">Digital Payment</div>
                <div class="tctp-option-desc">Pay with popular wallets and apps</div>
                <div class="tctp-option-brands">
                    <img src="{{ asset('icon-payment/alipay_icon.svg') }}" alt="Alipay" title="Alipay">
                    <img src="{{ asset('icon-payment/wechatpay_icon.svg') }}" alt="WeChat Pay" title="WeChat Pay">
                    <img src="{{ asset('icon-payment/linepay_icon.svg') }}" class="brand-wide" alt="LINE Pay" title="LINE Pay">
                    <img src="{{ asset('icon-payment/truemoney_wallet_icon.svg') }}" alt="TrueMoney" title="TrueMoney">
                </div>
            </div>
        </div>
    </label>
    @endif

    @if (in_array('THQR', $enabledChannels, true))
    <label class="tctp-option" for="payment-method-4">
        <input class="payment-methods" type="radio" data-type="_2c2p" name="payment_method" id="payment-method-4" value="THQR" @checked($firstChecked === 'THQR')>
        <div class="tctp-option-card">
            <span class="tctp-option-check" aria-hidden="true"></span>
            <div class="tctp-option-body">
                <div class="tctp-option-title">Thai QR Payment</div>
                <div class="tctp-option-desc">Scan PromptPay QR</div>
                <div class="tctp-option-brands">
                    <img src="{{ asset('icon-payment/promptpay_icon.svg') }}" class="brand-wide" alt="PromptPay" title="PromptPay">
                </div>
            </div>
        </div>
    </label>
    @endif

    @if (in_array('GQR', $enabledChannels, true))
    <label class="tctp-option" for="payment-method-5">
        <input class="payment-methods" type="radio" data-type="_2c2p" name="payment_method" id="payment-method-5" value="GQR" @checked($firstChecked === 'GQR')>
        <div class="tctp-option-card">
            <span class="tctp-option-check" aria-hidden="true"></span>
            <div class="tctp-option-body">
                <div class="tctp-option-title">QR Payment</div>
                <div class="tctp-option-desc">Pay with international card QR</div>
                <div class="tctp-option-brands">
                    <img src="{{ asset('icon-payment/visa_qr_icon.svg') }}" class="brand-wide" alt="Visa QR" title="Visa QR">
                    <img src="{{ asset('icon-payment/mastercard_qr_icon.svg') }}" class="brand-wide" alt="Mastercard QR" title="Mastercard QR">
                    <img src="{{ asset('icon-payment/unionpay_qr_icon.svg') }}" class="brand-wide" alt="UnionPay QR" title="UnionPay QR">
                </div>
            </div>
        </div>
    </label>
    @endif
</div>
