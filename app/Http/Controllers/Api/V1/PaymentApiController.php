<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\TwoC2PException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Payment\PaymentMethodSettingService;
use App\Services\Payment\PaymentOrchestrator;
use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class PaymentApiController extends Controller
{
    public function __construct(
        private PaymentOrchestrator $orchestrator,
        private PaymentMethodSettingService $methodSettings
    ) {}

    public function methods(Request $request)
    {
        $group = $request->query('group'); // method | channel | null
        if ($group !== null && !in_array($group, ['method', 'channel'], true)) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-422',
                'message' => 'group must be method or channel',
            ], 422);
        }

        $availableOnly = filter_var($request->query('available_only', true), FILTER_VALIDATE_BOOLEAN);
        $list = $this->methodSettings->listForApi($group);
        if ($availableOnly) {
            $list = array_values(array_filter($list, fn ($row) => !empty($row['is_enabled'])));
        }

        return response()->json([
            'success' => true,
            'code' => 'PAY-S-0005',
            'message' => 'Payment methods retrieved',
            'data' => [
                'available_payment_methods' => $list,
            ],
        ]);
    }

    public function getPayment(Request $request, $invoiceno)
    {
        try {
            $booking = Booking::where('bookingno', $invoiceno)->with(['payments'])->first();
            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'payment not found',
                ], 404);
            }

            if (empty($booking->payments) || $booking->payments->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'payment not found',
                ], 404);
            }

            $payment = $booking->payments[0];

            return response()->json([
                'success' => true,
                'code' => 'P-S-0004',
                'message' => '',
                'data' => $payment,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => '',
                'message' => 'Failed to retrieve payment info',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function options(Request $request, string $invoiceno)
    {
        try {
            $data = $this->orchestrator->options($invoiceno);

            return response()->json([
                'success' => true,
                'code' => 'PAY-S-0001',
                'message' => 'Payment options retrieved',
                'data' => $data,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-404',
                'message' => $e->getMessage(),
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-500',
                'message' => 'Failed to retrieve payment options',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function initiate(Request $request, string $invoiceno)
    {
        $request->validate([
            'method' => 'required|string|in:credit-card,credit-card-cash,wallet,credit,cash',
            'return_url' => 'nullable|url',
            'payment_channel' => 'nullable|string',
            'amount' => 'nullable|numeric|min:0',
        ]);

        try {
            if ($request->filled('return_url')) {
                $this->orchestrator->validateReturnUrl($request->input('return_url'));
            }

            $data = $this->orchestrator->initiate($invoiceno, [
                'method' => $request->input('method'),
                'return_url' => $request->input('return_url'),
                'payment_channel' => $request->input('payment_channel'),
                'amount' => $request->input('amount'),
            ]);

            return response()->json([
                'success' => true,
                'code' => 'PAY-S-0002',
                'message' => 'Payment initiated',
                'data' => $data,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-422',
                'message' => $e->getMessage(),
            ], 422);
        } catch (TwoC2PException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-2C2P',
                'message' => $e->getMessage(),
                'resp_code' => $e->respCode,
            ], 502);
        } catch (RuntimeException $e) {
            $status = str_contains(strtolower($e->getMessage()), 'not found') ? 404 : 400;

            return response()->json([
                'success' => false,
                'code' => 'PAY-E-400',
                'message' => $e->getMessage(),
            ], $status);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-500',
                'message' => 'Failed to initiate payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function status(Request $request, string $invoiceno)
    {
        try {
            $data = $this->orchestrator->status($invoiceno);

            return response()->json([
                'success' => true,
                'code' => 'PAY-S-0003',
                'message' => 'Payment status retrieved',
                'data' => $data,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-404',
                'message' => $e->getMessage(),
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-500',
                'message' => 'Failed to retrieve payment status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function initiateWalletTopup(Request $request)
    {
        $request->validate([
            'invoiceNo' => 'required|string|max:50',
            'description' => 'required|string|max:250',
            'amount' => 'required|numeric|min:1',
            'payment_type' => 'nullable|in:card,etc,credit,transfer',
            'return_url' => 'nullable|url',
            'account_id' => 'nullable|string',
            'transaction_id' => 'nullable|string',
        ]);

        try {
            if ($request->filled('return_url')) {
                $this->orchestrator->validateReturnUrl($request->input('return_url'));
            }

            $data = $this->orchestrator->initiateWalletTopup([
                'invoiceNo' => $request->input('invoiceNo'),
                'description' => $request->input('description'),
                'amount' => (float) $request->input('amount'),
                'payment_type' => $request->input('payment_type', 'card'),
                'return_url' => $request->input('return_url'),
                'userDefined' => [
                    'account_id' => (string) $request->input('account_id', ''),
                    'transaction_id' => (string) $request->input('transaction_id', ''),
                ],
            ]);

            return response()->json([
                'success' => true,
                'code' => 'PAY-S-0004',
                'message' => 'Wallet top-up payment initiated',
                'data' => $data,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-422',
                'message' => $e->getMessage(),
            ], 422);
        } catch (TwoC2PException $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-2C2P',
                'message' => $e->getMessage(),
                'resp_code' => $e->respCode,
            ], 502);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'PAY-E-500',
                'message' => 'Failed to initiate wallet top-up',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
