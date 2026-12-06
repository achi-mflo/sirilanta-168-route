<?php

namespace App\Http\Controllers\Payment;

use App\Exceptions\TwoC2PException;
use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentOrchestrator;
use App\Services\Payment\TwoC2PService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwoC2PController extends Controller
{
    public function __construct(
        private TwoC2PService $twoC2P,
        private PaymentOrchestrator $orchestrator
    ) {}

    public function frontend(Request $request)
    {
        $rawPayload = $request->input('paymentResponse')
            ?? $request->input('payload')
            ?? $request->getContent();

        if (!is_string($rawPayload) || trim($rawPayload) === '') {
            Log::info('2C2P frontend return without payload (likely back/cancel)');

            return $this->browserReturn($this->fallbackRedirectUrl(
                $request->query('invoiceNo') ?: $request->input('invoiceNo'),
                'cancelled'
            ));
        }

        try {
            $payload = $this->twoC2P->decodeRequestPayload($rawPayload);
        } catch (TwoC2PException $e) {
            Log::warning('2C2P frontend decode failed', [
                'message' => $e->getMessage(),
                'payload_preview' => substr($rawPayload, 0, 120),
            ]);

            return $this->browserReturn($this->fallbackRedirectUrl(null, 'error'));
        }

        $invoiceNo = (string) ($payload['invoiceNo'] ?? '');
        $frontendRespCode = (string) ($payload['respCode'] ?? '');

        if ($this->twoC2P->isPaymentCancelledOrFailed($frontendRespCode, $payload['respDesc'] ?? null)) {
            return $this->browserReturn($this->fallbackRedirectUrl($invoiceNo, 'cancelled'));
        }

        try {
            $payload = $this->twoC2P->resolveCompletedPayment(
                $payload,
                isset($payload['userDefined4']) ? (string) $payload['userDefined4'] : null
            );
        } catch (TwoC2PException $e) {
            Log::warning('2C2P frontend resolve failed', [
                'invoiceNo' => $invoiceNo,
                'message' => $e->getMessage(),
            ]);

            return $this->browserReturn($this->fallbackRedirectUrl($invoiceNo, 'error'));
        }

        $respCode = (string) ($payload['respCode'] ?? '');
        $success = $this->isConfirmedPaymentSuccess($payload);
        $cancelled = $this->twoC2P->isPaymentCancelledOrFailed($respCode, $payload['respDesc'] ?? null)
            || !empty($payload['inquiryInconclusive']);

        if ($success) {
            $result = $this->orchestrator->completeFromTwoC2P($payload);

            if (($result['type'] ?? '') === 'wallet_topup') {
                $this->notifyWalletTopupWebhook($payload);

                return $this->browserReturn($this->fallbackRedirectUrl($invoiceNo, 'success'));
            }

            $qrcodeUrl = $result['qrcode_url'] ?? null;
            if (!empty($qrcodeUrl)) {
                return $this->browserReturn($qrcodeUrl);
            }

            return $this->browserReturn($this->fallbackRedirectUrl($invoiceNo, 'success'));
        }

        $status = $cancelled ? 'cancelled' : 'error';

        return $this->browserReturn($this->fallbackRedirectUrl($invoiceNo, $status));
    }

    public function backend(Request $request)
    {
        $rawPayload = $request->input('paymentResponse')
            ?? $request->input('payload')
            ?? $request->getContent();

        try {
            $payload = $this->twoC2P->decodeRequestPayload(
                is_string($rawPayload) ? $rawPayload : null
            );

            if ($this->twoC2P->isPaymentCancelledOrFailed(
                $payload['respCode'] ?? null,
                $payload['respDesc'] ?? null
            )) {
                return response('OK', 200);
            }

            $payload = $this->twoC2P->resolveCompletedPayment(
                $payload,
                isset($payload['userDefined4']) ? (string) $payload['userDefined4'] : null
            );
        } catch (TwoC2PException $e) {
            Log::warning('2C2P backend decode failed', ['message' => $e->getMessage()]);

            return response('ERROR', 400);
        }

        Log::info('2C2P backend notification', [
            'invoiceNo' => $payload['invoiceNo'] ?? null,
            'respCode' => $payload['respCode'] ?? null,
        ]);

        if ($this->isConfirmedPaymentSuccess($payload)) {
            $result = $this->orchestrator->completeFromTwoC2P($payload);
            if (($result['type'] ?? '') === 'wallet_topup') {
                $this->notifyWalletTopupWebhook($payload);
            }
        }

        return response('OK', 200);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notifyWalletTopupWebhook(array $payload): void
    {
        $url = trim((string) config('payment.topup_webhook_url', ''));
        if ($url === '') {
            return;
        }

        try {
            $headers = ['Accept' => 'application/json'];
            $key = trim((string) config('payment.topup_webhook_key', ''));
            if ($key !== '') {
                $headers['X-Webhook-Key'] = $key;
            }

            Http::timeout(10)
                ->withHeaders($headers)
                ->post($url, [
                    'event' => 'wallet_topup.success',
                    'payload' => $payload,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Wallet top-up webhook failed', [
                'url' => $url,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isConfirmedPaymentSuccess(array $payload): bool
    {
        if (!$this->twoC2P->isPaymentSuccessful($payload['respCode'] ?? null)) {
            return false;
        }

        if (!empty($payload['approvedViaFrontend2000']) || !empty($payload['inquiryInconclusive'])) {
            return false;
        }

        $tranRef = trim((string) ($payload['tranRef'] ?? $payload['referenceNo'] ?? ''));
        if ($tranRef === '') {
            Log::warning('2C2P success without tranRef; skipping auto-complete', [
                'invoiceNo' => $payload['invoiceNo'] ?? null,
                'respCode' => $payload['respCode'] ?? null,
            ]);

            return false;
        }

        return true;
    }

    private function browserReturn(string $url)
    {
        return response()
            ->view('payment.2c2p-return', ['redirectUrl' => $url])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    private function fallbackRedirectUrl(?string $invoiceNo, string $status): string
    {
        if ($invoiceNo) {
            $cached = $this->orchestrator->recallReturnUrl($invoiceNo);
            if ($cached) {
                $sep = str_contains($cached, '?') ? '&' : '?';

                return $cached . $sep . 'payment=' . urlencode($status) . '&invoiceno=' . urlencode($invoiceNo);
            }
        }

        $base = (string) config('payment.response_frontend', '');
        if ($base !== '' && $invoiceNo) {
            return rtrim($base, '/') . (str_ends_with($base, '/') ? '' : '/') . $invoiceNo;
        }

        if ($invoiceNo) {
            return route('checkout.index', ['invoiceno' => $invoiceNo, 'payment' => $status]);
        }

        return url('/');
    }
}
