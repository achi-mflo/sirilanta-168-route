<?php

namespace App\Services\Payment;

use App\Exceptions\TwoC2PException;
use App\Jobs\SendNewBookingNotificationJob;
use App\Jobs\SendNewHotBookingNotificationJob;
use App\Mail\BookingConfirmedMail;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\SalesPartner;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use RuntimeException;

class PaymentOrchestrator
{
    public const METHODS = ['credit-card', 'credit-card-cash', 'wallet', 'credit', 'cash'];

    /** @var array<string, string> */
    private array $paymentChannels = [
        'CC' => 'CC',
        'GCARD' => 'GCARD',
        'DPAY' => 'DPAY',
        'THQR' => 'THQR',
        'GQR' => 'CSQR',
    ];

    public function __construct(
        private TwoC2PService $twoC2P,
        private PaymentMethodSettingService $methodSettings
    ) {}

    public function feePercent(): float
    {
        return (float) config('payment.fee_percent', 0.045);
    }

    /**
     * @return array{booking: Booking, payment_condition: string, reject_reason: string|null}
     */
    public function findBookingOrFail(string $invoiceno): array
    {
        $booking = Booking::where('bookingno', $invoiceno)
            ->with(['user', 'agent', 'bookingCustomers', 'bookingSubRoutes'])
            ->first();

        if (!$booking) {
            $booking = Booking::whereId($invoiceno)
                ->with(['user', 'agent', 'bookingCustomers', 'bookingSubRoutes'])
                ->first();
        }

        if (!$booking) {
            throw new RuntimeException('Booking not found');
        }

        $condition = $this->resolvePaymentCondition($booking);

        return [
            'booking' => $booking,
            'payment_condition' => $condition['payment_condition'],
            'reject_reason' => $condition['reject_reason'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function options(string $invoiceno): array
    {
        $found = $this->findBookingOrFail($invoiceno);
        /** @var Booking $booking */
        $booking = $found['booking'];
        $condition = $found['payment_condition'];
        $feePercent = $this->feePercent();
        $feeAmt = round((float) $booking->totalamt * $feePercent, 2);

        $methods = $this->filterEnabledMethods(match ($condition) {
            'credit-card' => ['credit-card'],
            'credit-card-cash' => ['cash', 'credit-card'],
            'wallet' => ['wallet'],
            'credit' => ['credit'],
            'reject' => [],
            default => ['credit-card'],
        });

        $channels = in_array('credit-card', $methods, true)
            ? $this->methodSettings->enabledChannelCodes()
            : [];

        $payload = [
            'invoiceno' => $booking->bookingno,
            'booking_id' => $booking->id,
            'status' => $booking->status,
            'ispayment' => $booking->ispayment,
            'totalamt' => (float) $booking->totalamt,
            'fee_percent' => $feePercent,
            'feeamt' => $feeAmt,
            'amount_with_fee' => round((float) $booking->totalamt + $feeAmt, 2),
            'payment_condition' => $condition,
            'reject_reason' => $found['reject_reason'],
            'allowed_methods' => $methods,
            'available_payment_methods' => $this->methodSettings->describeAvailable($methods, 'method'),
            'available_channels' => $this->methodSettings->describeAvailable($channels, 'channel'),
            'agent_id' => $booking->agent_id,
            'sales_partner_id' => $booking->sales_partner_id,
        ];

        if (!empty($booking->sales_partner_id)) {
            $salesPartner = SalesPartner::with('agentAccount')->find($booking->sales_partner_id);
            if ($salesPartner) {
                $account = $salesPartner->agentAccount;
                $creditBalance = (float) ($account->credit_balance ?? 0);
                $creditLimit = (float) ($account->credit_limit ?? 0);
                $payload['sales_partner'] = [
                    'id' => $salesPartner->id,
                    'type' => $salesPartner->type,
                    'discount' => (float) ($salesPartner->discount ?? 0),
                    'discount_type' => $salesPartner->discount_type ?? 'percentage',
                    'wallet_balance' => (float) ($account->wallet_balance ?? 0),
                    'credit_balance' => $creditBalance,
                    'credit_limit' => $creditLimit,
                    'credit_available' => round($creditLimit - $creditBalance, 2),
                ];
            }
        }

        return $payload;
    }

    /**
     * @param  array{method: string, return_url?: string|null, payment_channel?: string|null, amount?: float|null}  $input
     * @return array<string, mixed>
     */
    public function initiate(string $invoiceno, array $input): array
    {
        $method = strtolower((string) ($input['method'] ?? ''));
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Invalid payment method');
        }

        if (!$this->methodSettings->isMethodEnabled($method)) {
            throw new InvalidArgumentException("Payment method [{$method}] is disabled");
        }

        $found = $this->findBookingOrFail($invoiceno);
        /** @var Booking $booking */
        $booking = $found['booking'];

        if ($booking->status === 'CO' || $booking->ispayment === 'Y') {
            return [
                'status' => 'already_paid',
                'invoiceno' => $booking->bookingno,
                'booking_status' => $booking->status,
                'qrcode_url' => $this->qrcodeUrl($booking),
            ];
        }

        if ($booking->status === 'VO') {
            throw new RuntimeException('Booking is cancelled');
        }

        $condition = $found['payment_condition'];
        $this->assertMethodAllowed($condition, $method);

        if (!empty($input['return_url'])) {
            $this->rememberReturnUrl($booking->bookingno, (string) $input['return_url']);
        }

        return match ($method) {
            'credit-card', 'credit-card-cash' => $this->initiateCard($booking, $input),
            'wallet' => $this->initiateWallet($booking),
            'credit' => $this->initiateCredit($booking),
            'cash' => $this->initiateCash($booking, $input),
            default => throw new InvalidArgumentException('Unsupported method'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function status(string $invoiceno): array
    {
        $found = $this->findBookingOrFail($invoiceno);
        /** @var Booking $booking */
        $booking = $found['booking'];
        $payment = $booking->payments()->orderByDesc('created_at')->first();

        return [
            'invoiceno' => $booking->bookingno,
            'booking_status' => $booking->status,
            'ispayment' => $booking->ispayment,
            'payment_condition' => $found['payment_condition'],
            'reject_reason' => $found['reject_reason'],
            'payment_method' => $booking->payment_method,
            'referenceno' => $booking->referenceno,
            'qrcode_url' => $booking->status === 'CO' ? $this->qrcodeUrl($booking) : null,
            'payment' => $payment ? [
                'status' => $payment->status,
                'ispaid' => $payment->ispaid,
                'payment_method' => $payment->payment_method,
                'totalamt' => $payment->totalamt,
                'feeamt' => $payment->feeamt,
                'discount' => $payment->discount,
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload  2C2P decoded payload
     * @return array<string, mixed>|null
     */
    public function completeFromTwoC2P(array $payload): ?array
    {
        $invoiceNo = (string) ($payload['invoiceNo'] ?? '');
        if ($invoiceNo === '') {
            return null;
        }

        // Wallet top-up sessions are not booking payments
        if (($payload['userDefined1'] ?? '') === 'wallet_topup') {
            return [
                'type' => 'wallet_topup',
                'payload' => $payload,
            ];
        }

        $booking = Booking::where('bookingno', $invoiceNo)->first();
        if (!$booking) {
            return null;
        }

        $bookingAmt = (float) $booking->totalamt;
        $paidAmt = isset($payload['amount']) ? (float) $payload['amount'] : null;
        $feeAmt = null;
        if (isset($payload['userDefined5']) && is_numeric($payload['userDefined5'])) {
            $feeAmt = round((float) $payload['userDefined5'], 2);
        } elseif ($paidAmt !== null && $bookingAmt > 0) {
            $feeAmt = round(max($paidAmt - $bookingAmt, 0), 2);
        }

        $result = $this->completeBooking($booking, [
            'payment_method' => '2c2p',
            'referenceno' => $payload['tranRef'] ?? $payload['referenceNo'] ?? null,
            'paidamt' => $paidAmt,
            'feeamt' => $feeAmt,
            'discount' => 0,
        ]);

        return array_merge(['type' => 'booking'], $result);
    }

    /**
     * @param  array{invoiceNo: string, description: string, amount: float, payment_type?: string, return_url?: string|null, userDefined?: array<string, string>}  $data
     * @return array<string, mixed>
     */
    public function initiateWalletTopup(array $data): array
    {
        $validator = Validator::make($data, [
            'invoiceNo' => 'required|string|max:50',
            'description' => 'required|string|max:250',
            'amount' => 'required|numeric|min:1',
            'payment_type' => 'nullable|in:card,etc,credit,transfer',
            'return_url' => 'nullable|url',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $paymentType = strtolower((string) ($data['payment_type'] ?? 'card'));
        $profile = in_array($paymentType, ['etc', 'transfer'], true)
            ? TwoC2PService::PROFILE_ETC
            : TwoC2PService::PROFILE_CREDIT;

        $channels = $profile === TwoC2PService::PROFILE_ETC
            ? (array) config('twoc2p.etc_payment_channels', [])
            : (array) config('twoc2p.default_payment_channels', ['CC']);

        if (!empty($data['return_url'])) {
            $this->rememberReturnUrl((string) $data['invoiceNo'], (string) $data['return_url']);
        }

        $token = $this->twoC2P->createPaymentToken([
            'invoiceNo' => (string) $data['invoiceNo'],
            'description' => (string) $data['description'],
            'amount' => (float) $data['amount'],
            'currencyCode' => 'THB',
            'paymentChannel' => $channels,
            'merchantProfile' => $profile,
            'frontendReturnUrl' => route('checkout.2c2p.frontend'),
            'backendReturnUrl' => route('checkout.2c2p.backend'),
            'request3DS' => 'Y',
            'userDefined1' => 'wallet_topup',
            'userDefined2' => (string) ($data['userDefined']['account_id'] ?? ''),
            'userDefined3' => (string) ($data['userDefined']['transaction_id'] ?? ''),
            'userDefined4' => $profile,
            'userDefined5' => (string) ($data['userDefined']['extra'] ?? ''),
        ]);

        if (!empty($token['paymentToken'])) {
            $this->twoC2P->rememberPaymentToken(
                (string) $data['invoiceNo'],
                (string) $token['paymentToken'],
                (string) ($data['userDefined']['transaction_id'] ?? '')
            );
        }

        return [
            'type' => 'redirect',
            'payment_url' => $token['webPaymentUrl'],
            'payment_token' => $token['paymentToken'] ?? null,
            'merchant_profile' => $token['merchantProfile'],
            'invoiceNo' => $data['invoiceNo'],
        ];
    }

    public function recallReturnUrl(string $invoiceNo): ?string
    {
        $url = Cache::get($this->returnUrlCacheKey($invoiceNo));

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function validateReturnUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Invalid return_url');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (!in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            throw new InvalidArgumentException('return_url must be http(s)');
        }

        $allowlist = (array) config('payment.return_url_allowlist', []);
        if ($allowlist !== []) {
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $ok = collect($allowlist)->contains(
                fn ($allowed) => strtolower((string) $allowed) === $host
            );
            if (!$ok) {
                throw new InvalidArgumentException('return_url host is not allowed');
            }
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function initiateCard(Booking $booking, array $input): array
    {
        $channelKey = strtoupper((string) ($input['payment_channel'] ?? 'CC'));
        if (!isset($this->paymentChannels[$channelKey])) {
            $channelKey = 'CC';
        }

        if (!$this->methodSettings->isChannelEnabled($channelKey)) {
            $enabledChannels = $this->methodSettings->enabledChannelCodes();
            $channelKey = $enabledChannels[0] ?? null;
            if ($channelKey === null || !isset($this->paymentChannels[$channelKey])) {
                throw new InvalidArgumentException('No enabled 2C2P payment channel');
            }
        }

        $channels = [$this->paymentChannels[$channelKey]];
        $feePercent = $this->feePercent();
        $feeAmt = round((float) $booking->totalamt * $feePercent, 2);
        $totalAmt = round((float) $booking->totalamt + $feeAmt, 2);
        $profile = $this->twoC2P->resolveMerchantProfile($channels);

        try {
            $payment = $this->twoC2P->createPaymentToken([
                'invoiceNo' => $booking->bookingno,
                'description' => sprintf('Booking %s [%s]', $booking->bookingno, $channelKey),
                'amount' => $totalAmt,
                'currencyCode' => 'THB',
                'paymentChannel' => $channels,
                'merchantProfile' => $profile,
                'frontendReturnUrl' => route('checkout.2c2p.frontend'),
                'backendReturnUrl' => route('checkout.2c2p.backend'),
                'request3DS' => 'Y',
                'userDefined1' => (string) $booking->id,
                'userDefined2' => (string) $booking->agent_id,
                'userDefined3' => $channelKey,
                'userDefined4' => $profile,
                'userDefined5' => (string) $feeAmt,
            ]);
        } catch (TwoC2PException $e) {
            Log::warning('2C2P create payment token failed', [
                'invoiceNo' => $booking->bookingno,
                'respCode' => $e->respCode,
                'message' => $e->getMessage(),
            ]);
            throw $e;
        }

        if (!empty($payment['paymentToken'])) {
            $this->twoC2P->rememberPaymentToken(
                (string) $booking->bookingno,
                (string) $payment['paymentToken'],
                (string) $booking->id
            );
        }

        return [
            'type' => 'redirect',
            'method' => 'credit-card',
            'payment_url' => $payment['webPaymentUrl'],
            'payment_token' => $payment['paymentToken'] ?? null,
            'merchant_profile' => $payment['merchantProfile'],
            'amount' => $totalAmt,
            'feeamt' => $feeAmt,
            'invoiceno' => $booking->bookingno,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function initiateWallet(Booking $booking): array
    {
        $salesPartner = SalesPartner::with('agentAccount')->find($booking->sales_partner_id);
        if (!$salesPartner || !$salesPartner->agentAccount) {
            throw new RuntimeException('Sales partner account not found');
        }

        $bookingAmt = (float) $booking->totalamt;
        $discount = (float) ($salesPartner->discount ?? 0);
        $discountType = $salesPartner->discount_type ?? 'percentage';
        $discountAmt = $this->calculateDiscountAmt($bookingAmt, $discount, $discountType);
        $useWalletAmt = round($bookingAmt - $discountAmt, 2);

        $walletBalance = (float) ($salesPartner->agentAccount->wallet_balance ?? 0);
        if ($walletBalance < $useWalletAmt) {
            throw new RuntimeException('Insufficient wallet balance');
        }

        $this->withdrawWallet($salesPartner, $booking, $useWalletAmt);

        $result = $this->completeBooking($booking, [
            'payment_method' => 'wallet',
            'referenceno' => $booking->user->name ?? null,
            'paidamt' => $useWalletAmt,
            'feeamt' => 0,
            'discount' => $discountAmt,
        ]);

        return array_merge(['type' => 'completed', 'method' => 'wallet'], $result);
    }

    /**
     * @return array<string, mixed>
     */
    private function initiateCredit(Booking $booking): array
    {
        $salesPartner = SalesPartner::with('agentAccount')->find($booking->sales_partner_id);
        if (!$salesPartner || !$salesPartner->agentAccount) {
            throw new RuntimeException('Sales partner account not found');
        }

        $bookingAmt = (float) $booking->totalamt;
        $discount = (float) ($salesPartner->discount ?? 0);
        $discountType = $salesPartner->discount_type ?? 'percentage';
        $discountAmt = $this->calculateDiscountAmt($bookingAmt, $discount, $discountType);
        $useCreditAmt = round($bookingAmt, 2);

        $creditBalance = (float) ($salesPartner->agentAccount->credit_balance ?? 0);
        $creditLimit = (float) ($salesPartner->agentAccount->credit_limit ?? 0);
        if (($useCreditAmt + $creditBalance) > $creditLimit) {
            throw new RuntimeException('Credit limit exceeded');
        }

        $result = $this->completeBooking($booking, [
            'payment_method' => 'credit',
            'referenceno' => $booking->user->name ?? null,
            'paidamt' => $useCreditAmt,
            'feeamt' => 0,
            'discount' => $discountAmt,
        ]);

        $this->withdrawCredit($salesPartner, $booking, $useCreditAmt);

        return array_merge(['type' => 'completed', 'method' => 'credit'], $result);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function initiateCash(Booking $booking, array $input): array
    {
        $amount = isset($input['amount'])
            ? (float) $input['amount']
            : (float) $booking->totalamt;

        $result = $this->completeBooking($booking, [
            'payment_method' => 'cash',
            'referenceno' => $booking->user->name ?? null,
            'paidamt' => $amount,
            'feeamt' => 0,
            'discount' => 0,
        ]);

        return array_merge(['type' => 'completed', 'method' => 'cash'], $result);
    }

    /**
     * @param  array{payment_method: string, referenceno?: string|null, paidamt?: float|null, feeamt?: float|null, discount?: float|null}  $data
     * @return array<string, mixed>
     */
    private function completeBooking(Booking $booking, array $data): array
    {
        $lockKey = 'payment:complete:' . $booking->bookingno;

        return Cache::lock($lockKey, 20)->block(10, function () use ($booking, $data) {
            $booking->refresh();

            if ($booking->status === 'CO' || $booking->ispayment === 'Y') {
                return [
                    'status' => 'CO',
                    'invoiceno' => $booking->bookingno,
                    'qrcode_url' => $this->qrcodeUrl($booking),
                    'already_paid' => true,
                ];
            }

            $now = Carbon::now();
            $updateData = [
                'status' => 'CO',
                'updated_at' => $now,
                'ispayment' => 'Y',
                'complete_date' => $now,
                'payment_method' => $data['payment_method'],
            ];
            if (!empty($data['referenceno'])) {
                $updateData['referenceno'] = $data['referenceno'];
            }

            $paymentUpdateData = [
                'status' => 'CO',
                'updated_at' => $now,
                'ispaid' => 'Y',
                'payment_date' => $now,
                'payment_method' => $data['payment_method'],
                'feeamt' => $data['feeamt'] ?? 0,
                'discount' => $data['discount'] ?? 0,
                'totalamt' => $data['paidamt'] ?? 0,
            ];
            if (!empty($data['referenceno'])) {
                $paymentUpdateData['c_referenceno'] = $data['referenceno'];
            }

            DB::transaction(function () use ($booking, $updateData, $paymentUpdateData) {
                DB::table('bookings')->where('id', $booking->id)->update($updateData);
                DB::table('payments')->where('booking_id', $booking->id)->update($paymentUpdateData);
            });

            $bookingService = new BookingService();
            $ticketno = $bookingService->generateTicket($booking->id);
            $booking->refresh();
            $this->sendCompleteEmail($booking);

            return [
                'status' => 'CO',
                'invoiceno' => $booking->bookingno,
                'ticketno' => $ticketno,
                'qrcode_url' => $this->qrcodeUrl($booking),
                'already_paid' => false,
            ];
        });
    }

    private function withdrawWallet(SalesPartner $salesPartner, Booking $booking, float $amount): void
    {
        $agentAccount = $salesPartner->agentAccount;
        $agentAccount->wallet_balance -= $amount;
        $agentAccount->transections()->create([
            'type' => 'withdraw',
            'amount' => $amount,
            'description' => sprintf('Withdraw wallet %s by Invoice No %s', $amount, $booking->bookingno),
            'image_path' => null,
            'isapproved' => true,
        ]);
        $agentAccount->save();
    }

    private function withdrawCredit(SalesPartner $salesPartner, Booking $booking, float $amount): void
    {
        $agentAccount = $salesPartner->agentAccount;
        $agentAccount->credit_balance += $amount;
        $agentAccount->transections()->create([
            'type' => 'withdraw',
            'amount' => $amount,
            'description' => sprintf('Withdraw credit %s by Invoice No %s', $amount, $booking->bookingno),
            'image_path' => null,
            'isapproved' => true,
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
        ]);
        $agentAccount->save();

        $discount = (float) ($salesPartner->discount ?? 0);
        $discountType = $salesPartner->discount_type ?? 'percentage';
        $refundAmount = $this->calculateDiscountAmt($amount, $discount, $discountType);

        if ($refundAmount > 0) {
            $agentAccount->transections()->create([
                'type' => 'commission',
                'amount' => $refundAmount,
                'description' => sprintf(
                    'Commission %s (%s: %s) by Invoice No %s',
                    $refundAmount,
                    $discountType,
                    $discountType === 'amount' ? $discount : $discount . '%',
                    $booking->bookingno
                ),
                'image_path' => null,
                'isapproved' => true,
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
            ]);
            $agentAccount->credit_balance -= $refundAmount;
            $agentAccount->save();
        }
    }

    /**
     * @return array{payment_condition: string, reject_reason: string|null}
     */
    private function resolvePaymentCondition(Booking $booking): array
    {
        $salesPartnerId = $booking->sales_partner_id;
        if (empty($salesPartnerId)) {
            return ['payment_condition' => 'credit-card', 'reject_reason' => null];
        }

        $salesPartner = SalesPartner::with('agentAccount')->find($salesPartnerId);
        if (!$salesPartner) {
            return ['payment_condition' => 'credit-card', 'reject_reason' => null];
        }

        $type = $salesPartner->type;
        $agentAccount = $salesPartner->agentAccount;

        if ($type === 'agent') {
            if (!$agentAccount) {
                return ['payment_condition' => 'reject', 'reject_reason' => 'Agent account not found'];
            }

            return ['payment_condition' => 'wallet', 'reject_reason' => null];
        }

        if ($type === 'employee') {
            return ['payment_condition' => 'credit-card-cash', 'reject_reason' => null];
        }

        if ($type === 'broker') {
            if (!$agentAccount) {
                return ['payment_condition' => 'reject', 'reject_reason' => 'Agent account not found'];
            }
            $creditUsed = (float) ($agentAccount->credit_balance ?? 0);
            $creditLimit = (float) ($agentAccount->credit_limit ?? 0);
            if (((float) $booking->totalamt + $creditUsed) > $creditLimit) {
                return ['payment_condition' => 'reject', 'reject_reason' => 'Credit limit exceeded for this booking'];
            }

            return ['payment_condition' => 'credit', 'reject_reason' => null];
        }

        return ['payment_condition' => 'credit-card', 'reject_reason' => null];
    }

    private function assertMethodAllowed(string $condition, string $method): void
    {
        $allowed = $this->filterEnabledMethods(match ($condition) {
            'credit-card' => ['credit-card'],
            'credit-card-cash' => ['cash', 'credit-card', 'credit-card-cash'],
            'wallet' => ['wallet'],
            'credit' => ['credit'],
            'reject' => [],
            default => ['credit-card'],
        });

        $check = $method === 'credit-card-cash' ? 'credit-card' : $method;
        if (!in_array($check, $allowed, true) && !in_array($method, $allowed, true)) {
            throw new InvalidArgumentException("Payment method [{$method}] is not allowed for condition [{$condition}]");
        }
    }

    /**
     * @param  list<string>  $methods
     * @return list<string>
     */
    private function filterEnabledMethods(array $methods): array
    {
        $enabled = $this->methodSettings->enabledMethodCodes();

        return array_values(array_filter(
            $methods,
            function (string $method) use ($enabled) {
                if ($method === 'credit-card-cash') {
                    return in_array('cash', $enabled, true) || in_array('credit-card', $enabled, true);
                }

                return in_array(strtolower($method), $enabled, true);
            }
        ));
    }

    private function qrcodeUrl(Booking $booking): ?string
    {
        $agent = $booking->agent ?? Agent::find($booking->agent_id);
        $siteUrl = rtrim((string) ($agent->site_url ?? ''), '/');

        return $siteUrl !== '' ? "{$siteUrl}/b/{$booking->bookingno}" : null;
    }

    private function rememberReturnUrl(string $invoiceNo, string $url): void
    {
        $validated = $this->validateReturnUrl($url);
        if ($validated) {
            Cache::put($this->returnUrlCacheKey($invoiceNo), $validated, now()->addHours(6));
        }
    }

    private function returnUrlCacheKey(string $invoiceNo): string
    {
        return 'payment:return_url:' . $invoiceNo;
    }

    private function calculateDiscountAmt(float $bookingAmt, float $discount, ?string $discountType): float
    {
        if ($discount <= 0) {
            return 0;
        }

        $type = strtolower((string) $discountType);
        if (in_array($type, ['amount'], true)) {
            return round(min($discount, $bookingAmt), 2);
        }

        return round($bookingAmt * $discount / 100, 2);
    }

    private function sendCompleteEmail(Booking $booking): void
    {
        if (env('ENABLE_EMAIL_NOTIFICATION', 'false') != 'true') {
            return;
        }

        SendNewBookingNotificationJob::dispatch($booking->id);

        if ($booking->departdate && $booking->departdate->isToday()) {
            SendNewHotBookingNotificationJob::dispatch($booking->id);
        }

        $customer = $booking->bookingCustomers->first();
        $subRoute = $booking->bookingSubRoutes->first();
        if (!empty($customer?->email) && !empty($subRoute?->pivot?->ticketno)) {
            Mail::to($customer->email)->send(
                new BookingConfirmedMail(
                    $customer->fullname,
                    $subRoute->pivot->ticketno,
                    $booking->bookingno ?? '-'
                )
            );
        }
    }
}
