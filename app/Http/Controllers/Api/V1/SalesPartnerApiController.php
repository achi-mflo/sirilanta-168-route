<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SalesPartner;
use Illuminate\Http\Request;

class SalesPartnerApiController extends Controller
{
    //

    public function getAgentAccount(Request $request, $salesPartnerId)
    {
        $agent = $request->user();
        //$salesPartnerId = $request->sales_partner_id;
        $salesPartner = SalesPartner::where('id', $salesPartnerId)->with('agentAccount')->first();

        if (!$salesPartner) {
            return response()->json([
                'success' => false,
                'message' => 'Sales partner not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Sales partner found',
            'data' => $salesPartner
        ], 200);
    }


    public function withdrawCredit(Request $request)
    {
        $agent = $request->user();
        $salesPartnerId = $request->sales_partner_id;
        $amount = $request->amount;
        $bookingId = $request->booking_id;

        $booking = Booking::where('id', $bookingId)->first();
        $salesPartner = SalesPartner::where('id', $salesPartnerId)->with('agentAccount')->first();

        if (!$booking || !$salesPartner || !$salesPartner->agentAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Sales partner account or booking not found',
            ], 404);
        }

        $bookingNo = $booking->bookingno;
        $agentAccount = $salesPartner->agentAccount;
        $agentAccount->credit_balance += $amount;
        $agentAccount->transections()->create([
            'type' => 'withdraw',
            'amount' => $amount,
            'description' => sprintf('Withdraw credit %s by Invoice No %s', $amount, $bookingNo),
            'image_path' => null,
            'isapproved' => true,
            'booking_id' => $bookingId,
            'user_id' => $booking->user_id
        ]);
        $agentAccount->save();

        $discount = (float) ($salesPartner->discount ?? 0);
        $discountType = $salesPartner->discount_type ?? 'percentage';
        $refundAmount = $this->calculateDiscountAmount((float) $amount, $discount, $discountType);

        if ($refundAmount > 0) {
            $description = sprintf(
                'Commission %s (%s: %s) by Invoice No %s',
                $refundAmount,
                $discountType,
                $discountType === 'amount' ? $discount : $discount . '%',
                $bookingNo
            );
            $agentAccount->transections()->create([
                'type' => 'commission',
                'amount' => $refundAmount,
                'description' => $description,
                'image_path' => null,
                'isapproved' => true,
                'booking_id' => $bookingId,
                'user_id' => $booking->user_id
            ]);
            $agentAccount->credit_balance -= $refundAmount;
            $agentAccount->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Credit withdrawn successfully',
            'data' => [
                'booking_id' => $bookingId,
                'invoiceno' => $bookingNo,
                'amount' => (float) $amount,
                'discount' => $discount,
                'discount_type' => $discountType,
                'refund_amount' => $refundAmount,
                'net_credit_used' => (float) $amount - $refundAmount,
                'credit_balance' => (float) $agentAccount->credit_balance,
            ],
        ], 200);
    }


    public function withdrawWallet(Request $request)
    {
        $agent = $request->user();
        $salesPartnerId = $request->sales_partner_id;
        $bookingId = $request->booking_id;
        $amount = $request->amount;

        $salesPartner = SalesPartner::where('id', $salesPartnerId)->with('agentAccount')->first();
        $booking = Booking::where('id', $bookingId)->first();

        if (!$booking || !$salesPartner || !$salesPartner->agentAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Sales partner account or booking not found',
            ], 404);
        }

        if ($booking->status != 'DR') {
            return response()->json([
                'success' => true,
                'message' => 'Booking already paid',
                'data' => $booking
            ], 200);
        }

        $bookingNo = $booking->bookingno;
        $agentAccount = $salesPartner->agentAccount;
        $agentAccount->wallet_balance -= $amount;

        $description = sprintf('Withdraw wallet %s by Invoice No %s', $amount, $bookingNo);
        $agentAccount->transections()->create([
            'type' => 'withdraw',
            'amount' => $amount,
            'description' => $description,
            'image_path' => null,
            'isapproved' => true
        ]);
        $agentAccount->save();

        return response()->json([
            'success' => true,
            'message' => 'Wallet withdrawn successfully'
        ], 200);
    }

    /**
     * Calculate discount/refund amount by sales partner discount type.
     * - percentage|percent: amount * discount / 100
     * - amount: fixed discount value
     */
    private function calculateDiscountAmount(float $amount, float $discount, ?string $discountType): float
    {
        if ($discount <= 0 || $amount <= 0) {
            return 0;
        }

        $type = strtolower((string) $discountType);

        if (in_array($type, ['percentage', 'percent'], true)) {
            $refundAmount = $amount * $discount / 100;
        } elseif ($type === 'amount') {
            $refundAmount = $discount;
        } else {
            // Fallback to percentage for unknown/legacy values
            $refundAmount = $amount * $discount / 100;
        }

        // Refund cannot exceed withdrawn amount
        return round(min($refundAmount, $amount), 2);
    }
}
