<?php

namespace App\Http\Controllers\Payment;

use App\Exceptions\TwoC2PException;
use App\Http\Controllers\Controller;
use App\Models\SalesPartner;
use App\Services\Payment\PaymentMethodSettingService;
use App\Services\Payment\PaymentOrchestrator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HostedPaymentController extends Controller
{
    public function __construct(
        private PaymentOrchestrator $orchestrator,
        private PaymentMethodSettingService $methodSettings
    ) {}

    public function index(Request $request, string $invoiceno)
    {
        try {
            $found = $this->orchestrator->findBookingOrFail($invoiceno);
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }

        $booking = $this->bookingArray($found['booking'], $found['payment_condition'], $found['reject_reason']);
        $paymentCondition = $request->query('payment_condition') ?: $found['payment_condition'];
        $fee = $this->orchestrator->feePercent();
        $channels = $this->methodSettings->enabledChannelCodes();

        if ($paymentCondition === 'credit-card') {
            if (!$this->methodSettings->isMethodEnabled('credit-card')) {
                return view('pages.checkout.reject', compact('booking'));
            }

            return view('pages.checkout.index', compact('booking', 'fee', 'channels'));
        }

        if ($paymentCondition === 'credit-card-cash') {
            return redirect()->route('checkout.cash.index', ['booking_id' => $booking['id']]);
        }

        if ($paymentCondition === 'wallet') {
            if (!$this->methodSettings->isMethodEnabled('wallet')) {
                return view('pages.checkout.reject', compact('booking'));
            }

            return redirect()->route('checkout.wallet.index', ['booking_id' => $booking['id']]);
        }

        if ($paymentCondition === 'credit') {
            if (!$this->methodSettings->isMethodEnabled('credit')) {
                return view('pages.checkout.reject', compact('booking'));
            }

            return redirect()->route('checkout.credit.index', ['booking_id' => $booking['id']]);
        }

        return view('pages.checkout.reject', compact('booking'));
    }

    public function pay(Request $request)
    {
        $invoiceno = (string) $request->input('invoiceno');
        $paymentMethod = strtoupper((string) $request->input('payment_method', 'CC'));

        try {
            if ($request->filled('return_url')) {
                $this->orchestrator->validateReturnUrl($request->input('return_url'));
            }

            $result = $this->orchestrator->initiate($invoiceno, [
                'method' => 'credit-card',
                'payment_channel' => $paymentMethod,
                'return_url' => $request->input('return_url'),
            ]);

            if (($result['type'] ?? '') === 'redirect' && !empty($result['payment_url'])) {
                return redirect()->away($result['payment_url']);
            }

            return redirect()->back()->with('error', 'Unable to start payment');
        } catch (TwoC2PException $e) {
            Log::warning('Hosted payment 2C2P failed', [
                'invoiceNo' => $invoiceno,
                'message' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function walletIndex(Request $request)
    {
        $booking = $this->loadBookingArray((string) $request->booking_id);
        $salesPartner = SalesPartner::with('agentAccount')->find($booking['sales_partner_id']);
        if (!$salesPartner) {
            abort(404, 'Sales partner not found');
        }

        $walletBalance = (float) ($salesPartner->agentAccount->wallet_balance ?? 0);
        $bookingAmt = (float) $booking['totalamt'];
        $agentDiscount = (float) ($salesPartner->discount ?? 0);
        $salesPartnerId = $salesPartner->id;
        $agentDiscountType = $salesPartner->discount_type ?? 'percentage';
        $agentDiscountAmt = $this->discountAmt($bookingAmt, $agentDiscount, $agentDiscountType);
        $useWalletAmt = round($bookingAmt - $agentDiscountAmt, 2);

        $topupBase = rtrim((string) config('payment.topup_url'), '/');
        $topupUrl = $topupBase
            ? $topupBase . '/agent-account/' . $salesPartnerId . '/top-up?embed=1&amount=' . urlencode((string) max($useWalletAmt - $walletBalance, 0))
            : null;

        $salesPartnerArr = $salesPartner->toArray();

        return view('pages.checkout.wallet.index', [
            'booking' => $booking,
            'salesPartner' => $salesPartnerArr,
            'walletBalance' => $walletBalance,
            'bookingAmt' => $bookingAmt,
            'agentDiscount' => $agentDiscount,
            'agentDiscountType' => $agentDiscountType,
            'agentDiscountAmt' => $agentDiscountAmt,
            'useWalletAmt' => $useWalletAmt,
            'salesPartnerId' => $salesPartnerId,
            'topupUrl' => $topupUrl,
        ]);
    }

    public function walletStore(Request $request)
    {
        try {
            $booking = $this->loadBookingArray((string) $request->booking_id);
            $result = $this->orchestrator->initiate($booking['invoiceno'], ['method' => 'wallet']);

            if (($result['status'] ?? '') === 'CO' && !empty($result['qrcode_url'])) {
                return redirect()->away($result['qrcode_url']);
            }

            return redirect()->back()->with('error', 'Payment failed');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function creditIndex(Request $request)
    {
        $booking = $this->loadBookingArray((string) $request->booking_id);
        $salesPartner = SalesPartner::with('agentAccount')->find($booking['sales_partner_id']);
        if (!$salesPartner || !$salesPartner->agentAccount) {
            abort(404, 'Sales partner not found');
        }

        $bookingAmt = (float) $booking['totalamt'];
        $discount = (float) ($salesPartner->discount ?? 0);
        $discountType = $salesPartner->discount_type ?? 'percentage';
        $discountAmt = $this->discountAmt($bookingAmt, $discount, $discountType);
        $useCreditAmt = round($bookingAmt, 2);
        $creditBalance = (float) ($salesPartner->agentAccount->credit_balance ?? 0);
        $creditLimit = (float) ($salesPartner->agentAccount->credit_limit ?? 0);
        $creditAvailable = round($creditLimit - $creditBalance, 2);

        return view('pages.checkout.credit.index', [
            'booking' => $booking,
            'salesPartner' => $salesPartner->toArray(),
            'creditBalance' => $creditBalance,
            'creditLimit' => $creditLimit,
            'creditAvailable' => $creditAvailable,
            'bookingAmt' => $bookingAmt,
            'discount' => $discount,
            'discountType' => $discountType,
            'discountAmt' => $discountAmt,
            'useCreditAmt' => $useCreditAmt,
        ]);
    }

    public function creditStore(Request $request)
    {
        try {
            $booking = $this->loadBookingArray((string) $request->booking_id);
            $result = $this->orchestrator->initiate($booking['invoiceno'], ['method' => 'credit']);

            if (($result['status'] ?? '') === 'CO' && !empty($result['qrcode_url'])) {
                return redirect()->away($result['qrcode_url']);
            }

            return redirect()->back()->with('error', 'Payment failed');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cashIndex(Request $request)
    {
        $booking = $this->loadBookingArray((string) $request->booking_id);
        $allowCash = $this->methodSettings->isMethodEnabled('cash');
        $allowCard = $this->methodSettings->isMethodEnabled('credit-card');

        return view('pages.checkout.cash.index', compact('booking', 'allowCash', 'allowCard'));
    }

    public function cashCreate(Request $request)
    {
        $booking = $this->loadBookingArray((string) $request->booking_id);

        return view('pages.checkout.cash.create', compact('booking'));
    }

    public function creditBalance(Request $request)
    {
        $salesPartnerId = $request->query('sales_partner_id');
        if (empty($salesPartnerId)) {
            return response()->json([
                'success' => false,
                'message' => 'sales_partner_id is required',
            ], 422);
        }

        $salesPartner = SalesPartner::with('agentAccount')->find($salesPartnerId);
        if (!$salesPartner || !$salesPartner->agentAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Sales partner not found',
            ], 404);
        }

        $creditBalance = (float) ($salesPartner->agentAccount->credit_balance ?? 0);
        $creditLimit = (float) ($salesPartner->agentAccount->credit_limit ?? 0);

        return response()->json([
            'success' => true,
            'data' => [
                'credit_balance' => $creditBalance,
                'credit_limit' => $creditLimit,
                'credit_available' => round($creditLimit - $creditBalance, 2),
            ],
        ]);
    }

    public function cashStore(Request $request)
    {
        try {
            $booking = $this->loadBookingArray((string) $request->booking_id);
            $result = $this->orchestrator->initiate($booking['invoiceno'], [
                'method' => 'cash',
                'amount' => $request->input('amount', $booking['totalamt']),
            ]);

            if (($result['status'] ?? '') === 'CO' && !empty($result['qrcode_url'])) {
                return redirect()->away($result['qrcode_url']);
            }

            return redirect()->back()->with('error', 'Payment failed');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function loadBookingArray(string $idOrInvoice): array
    {
        $found = $this->orchestrator->findBookingOrFail($idOrInvoice);

        return $this->bookingArray($found['booking'], $found['payment_condition'], $found['reject_reason']);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingArray($booking, string $paymentCondition, ?string $rejectReason): array
    {
        return [
            'id' => $booking->id,
            'invoiceno' => $booking->bookingno,
            'bookingno' => $booking->bookingno,
            'totalamt' => (float) $booking->totalamt,
            'status' => $booking->status,
            'ispayment' => $booking->ispayment,
            'agent_id' => $booking->agent_id,
            'sales_partner_id' => $booking->sales_partner_id,
            'user_name' => $booking->user->name ?? '',
            'payment_condition' => $paymentCondition,
            'reject_reason' => $rejectReason,
            'departdate' => optional($booking->departdate)->format('Y-m-d'),
            'adult_passenger' => $booking->adult_passenger,
            'child_passenger' => $booking->child_passenger,
            'infant_passenger' => $booking->infant_passenger,
        ];
    }

    private function discountAmt(float $bookingAmt, float $discount, ?string $discountType): float
    {
        if ($discount <= 0) {
            return 0;
        }

        if ($discountType === 'amount') {
            return round(min($discount, $bookingAmt), 2);
        }

        return round($bookingAmt * $discount / 100, 2);
    }
}
