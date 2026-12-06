<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Ticket Payment</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/payment/style.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .payment-security-header {
            background: #fff;
            border-bottom: 1px solid #e9ecef;
            padding: 0.85rem 0;
            margin-bottom: 0.5rem;
        }

        .payment-security-header .brand-lock {
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 0.65rem;
            background: rgba(25, 135, 84, 0.1);
            color: #198754;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .payment-security-header .partner-logos {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.45rem 0.65rem;
        }

        .payment-security-header .partner-logos img {
            height: 1.75rem;
            width: auto;
            max-width: 4.75rem;
            object-fit: contain;
            background: #fff;
            border: 1px solid #eef0f2;
            border-radius: 0.4rem;
            padding: 0.2rem 0.35rem;
        }

        .payment-security-header .partner-logos img.logo-2c2p {
            height: 1.9rem;
            max-width: 5.5rem;
            padding: 0;
            border: 0;
            background: transparent;
        }

        .payment-security-footer {
            border-top: 1px solid #e9ecef;
            background: #fff;
            margin-top: 2rem;
            padding: 1.75rem 0 2rem;
        }

        .payment-security-footer .security-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.65rem;
            background: rgba(25, 135, 84, 0.1);
            color: #198754;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .payment-security-footer .standard-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.75rem;
            border: 1px solid #e9ecef;
            border-radius: 2rem;
            background: #f8f9fa;
            color: #495057;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .payment-security-footer .standard-badge i {
            color: #198754;
        }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <header class="payment-security-header">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="brand-lock">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>
                    <div>
                        <div class="fw-bold lh-1">Secure Checkout</div>
                        <div class="text-muted small">Powered by 2C2P Payment Gateway</div>
                    </div>
                </div>

                <div class="partner-logos" aria-label="Trusted payment partners">
                    <img src="{{ asset('icon-payment/2c2p_logo.svg') }}" class="logo-2c2p" alt="2C2P" title="2C2P">
                    <img src="{{ asset('icon-payment/visa_icon.svg') }}" alt="Visa" title="Visa">
                    <img src="{{ asset('icon-payment/mastercard_icon.svg') }}" alt="Mastercard" title="Mastercard">
                    <img src="{{ asset('icon-payment/jcb_icon.svg') }}" alt="JCB" title="JCB">
                    <img src="{{ asset('icon-payment/ssl_secure_badge.svg') }}" alt="SSL Secure" title="SSL Secure">
                    <img src="{{ asset('icon-payment/pci_dss_badge.svg') }}" alt="PCI DSS" title="PCI DSS">
                </div>
            </div>
        </div>
    </header>

    <div class="container flex-grow-1">
        <main>
            @yield('content')
        </main>
    </div>

    <footer class="payment-security-footer">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-10 col-xl-9">
                    <div class="d-flex flex-column flex-md-row align-items-md-start gap-3 mb-3">
                        <span class="security-icon">
                            <i class="bi bi-shield-lock-fill"></i>
                        </span>
                        <div>
                            <div class="fw-bold mb-1">Secure Payment</div>
                            <p class="text-muted small mb-0">
                                Your payment is processed through an encrypted connection.
                                Card details are handled by a certified payment gateway and are never stored on this website.
                            </p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="standard-badge">
                            <i class="bi bi-lock-fill"></i> SSL / TLS Encryption
                        </span>
                        <span class="standard-badge">
                            <i class="bi bi-patch-check-fill"></i> PCI DSS Compliant
                        </span>
                        <span class="standard-badge">
                            <i class="bi bi-credit-card-2-front-fill"></i> 2C2P Secure Gateway
                        </span>
                        <span class="standard-badge">
                            <i class="bi bi-shield-check"></i> 3-D Secure Supported
                        </span>
                    </div>

                    <p class="text-muted small mb-0">
                        By continuing, you agree that transactions are protected under international payment security standards.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
