<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\SequenceNumberHelper;
use App\Models\AgentSubRoute;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;
use App\Http\Resources\StationResource;
use App\Models\Payment;
use App\Helpers\RoutePriceHelper;
use App\Jobs\ExpireBookingJob;
use App\Jobs\SendNewBookingNotificationJob;
use App\Jobs\SendNewHotBookingNotificationJob;
use App\Models\Agent;
use App\Services\AgentService;
use Illuminate\Support\Facades\Mail;
use App\Mail\BookingConfirmedMail;
use App\Models\AgentAccount;
use App\Models\SalesPartner;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class BookingApiController extends Controller
{

    public function index(Request $request)
    {
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        $agent = $request->user();

        $bookings = Booking::select(['id', 'departdate', 'created_at', 'adult_passenger', 'child_passenger', 'infant_passenger', 'totalamt', 'subtotal', 'discount', 'status', 'bookingno as invoiceno', 'ticketno'])
            ->where('agent_id', $agent->id)
            ->where('departdate', '>=', $startDate)
            ->where('departdate', '<=', $endDate)
            ->get()->toArray();

        return response()->json([
            'success' => true,
            'message' => '',
            'data' => $bookings
        ], 201);
    }

    public function create(Request $request)
    {
        try {
            // Validation rules
            $validator = Validator::make($request->all(), [
                'departdate' => 'required|date|after_or_equal:today',
                'adult_passenger' => 'required|integer|min:1|max:20',
                'child_passenger' => 'integer|min:0|max:20',
                'infant_passenger' => 'integer|min:0|max:20',
                'user_id' => 'nullable|integer',
                //'totalamt' => 'required|numeric|min:0',
                //'subtotal' => 'nullable|numeric|min:0',
                'discount' => 'nullable|numeric|min:0',
                'trip_type' => 'nullable|in:O,R,M',
                'note' => 'nullable|string',
                'book_channel' => 'nullable|string|max:45',
                'ispremiumflex' => 'nullable|in:Y,N',
                'promotion_id' => 'nullable|string|size:36',
                'api_merchant_id' => 'nullable|string|size:36',
                'referenceno' => 'nullable|string|max:100',

                // Customer data validation
                'customers' => 'required|array|min:1',
                'customers.*.fullname' => 'required|string|max:100',
                'customers.*.type' => 'nullable|string|max:45',
                'customers.*.passportno' => 'nullable|string|max:45',
                'customers.*.email' => 'nullable|email|max:45',
                'customers.*.mobile' => 'nullable|string|max:45',
                'customers.*.fulladdress' => 'nullable|string|max:255',
                'customers.*.mobile_code' => 'nullable|string|max:10',
                'customers.*.country' => 'nullable|string|max:100',
                'customers.*.title' => 'nullable|string|max:10',
                'customers.*.mobile_th' => 'nullable|string|max:45',
                'customers.*.birth_day' => 'nullable|date',
                'customers.*.isdefault' => 'nullable|in:Y,N',
                'customers.*.other_contact' => 'nullable|string|max:255',
                'routes' => 'required|array|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'code' => 'BK-E-1001',
                    'message' => 'Invalid booking data',
                    'errors' => $validator->errors()
                ], 400);
            }

            $totalamt = 0;
            $passenger = $request->adult_passenger ?? 1;
            $childPassenger = $request->child_passenger ?? 0;
            $infantPassenger = $request->infant_passenger ?? 0;
            $discount = $request->discount ?? 0;
            $agent = $request->user();

            // Start database transaction
            DB::beginTransaction();

            // Generate booking ID and booking number
            $bookingId = Str::uuid()->toString();
            $bookingNo = SequenceNumberHelper::getDocumentno('booking');
            $tripType = $request->trip_type ?? 'O';
            $expiresAt = Carbon::now()->addMinutes(15);

            // Prepare booking data
            $bookingData = [
                'id' => $bookingId,
                'departdate' => $request->departdate,
                'adult_passenger' => $passenger,
                'child_passenger' => $childPassenger,
                'infant_passenger' => $infantPassenger,
                'user_id' => $request->user_id ?? null,
                'totalamt' => 0,
                'subtotal' => 0,
                'discount' => $discount,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
                'ispayment' => 'N',
                'trip_type' => $tripType,
                'note' => $request->note,
                'status' => 'DR', // Draft status
                'bookingno' => $bookingNo,
                'book_channel' => $request->book_channel ?? 'API',
                'ispremiumflex' => $request->ispremiumflex ?? 'N',
                //'promotion_id' => $request->promotion_id,
                'isconflict' => 'N',
                'amend' => 0,
                //'api_merchant_id' => $request->api_merchant_id,
                'isemailsent' => 'N',
                'referenceno' => $request->referenceno ?? null,
                'agent_id' => $agent->id,
                'aff_id' => $request->aff_id ?? null,
                'expires_at' => $expiresAt
            ];

            //Sales Partner
            if (!empty($request->user_id)) {
                $_user = User::whereId($request->user_id)->first();

                if (!empty($_user->sales_partner_id)) {
                    $bookingData['sales_partner_id'] = $_user->sales_partner_id;
                }
            }

            // Insert booking
            DB::table('bookings')->insert($bookingData);

            //job process
            ExpireBookingJob::dispatch($bookingId)
                ->delay($expiresAt);

            // Process customers
            $customers = $request->customers;
            $customerIds = [];

            foreach ($customers as $index => $customerData) {
                $customerId = Str::uuid()->toString();
                $customerIds[] = $customerId;

                // Prepare customer data
                $customer = [
                    'id' => $customerId,
                    'fullname' => $customerData['fullname'],
                    'type' => $customerData['type'] ?? 'ADULT',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'passportno' => $customerData['passportno'] ?? null,
                    'email' => $customerData['email'] ?? null,
                    'mobile' => $customerData['mobile'] ?? null,
                    'fulladdress' => $customerData['fulladdress'] ?? null,
                    'mobile_code' => $customerData['mobile_code'] ?? null,
                    'country' => $customerData['country'] ?? null,
                    'title' => $customerData['title'] ?? null,
                    'mobile_th' => $customerData['mobile_th'] ?? null,
                    'birth_day' => $customerData['birth_day'] ?? null,
                    'other_contact' => $customerData['other_contact'] ?? null
                ];

                // Insert customer
                DB::table('customers')->insert($customer);

                // Create booking_customer relationship
                $bookingCustomerId = Str::uuid()->toString();
                $bookingCustomer = [
                    'id' => $bookingCustomerId,
                    'booking_id' => $bookingId,
                    'customer_id' => $customerId,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'isdefault' => ($index === 0) ? 'Y' : ($customerData['isdefault'] ?? 'N') // First customer is default
                ];

                DB::table('booking_customers')->insert($bookingCustomer);
            }


            //Process routes
            $routes = $request->routes;

            $discount = 0;

            foreach ($routes as $index => $routeData) {
                //check real price
                $agentSubRoute = AgentSubRoute::where('agent_id', $agent->id)->where('sub_route_id', $routeData['id'])->first();

                if ($agentSubRoute) {
                    $prices = RoutePriceHelper::agentSubRouteTicketPrice($agentSubRoute->id);

                    $discount = $prices['regular_discount'];
                }

                $bookingRouteId = Str::uuid()->toString();
                $type = $tripType;
                if ($tripType != 'O') {
                    $type .= $index;
                }

                $_price = $routeData['price'] ?? 1;
                $_child = $routeData['child_price'] ?? 0;
                $_infant = $routeData['infant_price'] ?? 0;

                $_data = [
                    'id' => $bookingRouteId,
                    'sub_route_id' => $routeData['id'],
                    'type' => $type,
                    'traveldate' => $routeData['traveldate'],
                    'price' => $routeData['price'] ?? 0,
                    'infant_price' => $routeData['infant_price'] ?? 0,
                    'child_price' => $routeData['child_price'] ?? 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'booking_id' => $bookingId
                ];

                $totalamt += ($_price);
                $totalamt += ($_child);
                $totalamt += ($_infant);

                DB::table('booking_sub_routes')->insert($_data);
            }

            // Commit transaction
            DB::commit();

            //update booking
            $agentService = new AgentService($agent->id);
            $booking = Booking::whereId($bookingId)->first();
            $booking->discount = $discount;
            $booking->subtotal = 0;
            $booking->totalamt = $totalamt;
            $booking->nettamt = $agentService->getNettPrice($totalamt, $agent->id);
            $booking->save();

            //Fee calculate
            $processingFee = 0;
            $serviceFee = 0;

            $payment = Payment::create([
                'payment_method' => 'CASH',
                'totalamt' => $booking->totalamt,
                'amount' => $booking->totalamt,
                'feeamt' => $processingFee,
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'docdate' => Carbon::now()->format('Y-m-d'),
                'paymentno' => SequenceNumberHelper::getDocumentno('payment'),
                'status' => 'DR'
            ]);

            // Prepare response data
            $responseData = [
                'booking_id' => $bookingId,
                'invoiceno' => $bookingNo,
                'status' => 'DR',
                'total_passengers' => $request->adult_passenger + ($request->child_passenger ?? 0) + ($request->infant_passenger ?? 0),
                'created_at' => now()->utc()->toIso8601String(),
                'expires_at' => $expiresAt->utc()->toIso8601String(),
                'qrcode_url' => sprintf('%s/b/%s', $agent->site_url, $bookingNo),

            ];

            return response()->json([
                'success' => true,
                'code' => 'BK-S-0001',
                'message' => 'Booking created successfully, please request to complete payment.',
                'data' => $responseData
            ], 201);
        } catch (Exception $e) {
            // Rollback transaction on error
            DB::rollback();

            return response()->json([
                'success' => false,
                'code' => 'BK-E-1001',
                'message' => 'Failed to create booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get booking by ID
     *
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $invoiceno)
    {
        $agent = $request->user();

        try {
            $booking = Booking::where('bookingno', $invoiceno)->with([
                'bookingCustomers',
                'bookingSubRoutes',
                'payments',
                'user'
            ])->first();

            if (!$booking) {
                $booking = Booking::whereId($invoiceno)->with([
                    'bookingCustomers',
                    'bookingSubRoutes',
                    'payments',
                    'user'
                ])->first();

                if (!$booking) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Booking not found'
                    ], 404);
                }
            }

            $paymentResult = $this->resolvePaymentCondition($booking);

            $bookingData = [
                'id' => $booking->id,
                'departdate' => Carbon::parse($booking->departdate)->format('Y-m-d'),
                'adult_passenger' => $booking->adult_passenger,
                'child_passenger' => $booking->child_passenger,
                'infant_passenger' => $booking->infant_passenger,
                'totalamt' => $booking->totalamt,
                'subtotal' => $booking->subtotal,
                'discount' => $booking->discount,
                'ispayment' => $booking->ispayment,
                'trip_type' => $booking->trip_type,
                'note' => $booking->note,
                'status' => $booking->status,
                'invoiceno' => $booking->bookingno,
                'referenceno' => $booking->referenceno,
                'complete_date' => Carbon::parse($booking->complete_date)->format('Y-m-d H:i'),
                'cancel_date' => Carbon::parse($booking->cancel_date)->format('Y-m-d H:i'),
                'reason' => $booking->reason,
                'qrcode_url' => sprintf('%s/b/%s', $agent->site_url ?? '', $booking->bookingno),
                'agent_id' => $booking->agent_id ?? '',
                'sales_partner_id' => $booking->sales_partner_id ?? '',
                'user_id' => $booking->user_id ?? '',
                'user_name' => $booking->user->name ?? '',
                'payment_condition' => $paymentResult['payment_condition'],
                'reject_reason' => $paymentResult['reject_reason'],

                'customers' => [],
                'routes' => []
            ];

            foreach ($booking->bookingCustomers as $customer) {
                $bookingData['customers'][] = [
                    'id' => $customer->id,
                    'fullname' => $customer->fullname,
                    'type' => $customer->type,
                    'passportno' => $customer->passportno,
                    'email' => $customer->email,
                    'mobile' => $customer->mobile,
                    'mobile_th' => $customer->mobile_th,
                    'other_contact' => $customer->other_contact,
                    'country' => $customer->country,
                ];
            }

            foreach ($booking->bookingSubRoutes as $subRoute) {
                $bookingData['routes'][] = [
                    'id' => $subRoute->id,
                    'departure_time' => Carbon::parse($subRoute->depart_time)->format('H:i'),
                    'arrival_time' => Carbon::parse($subRoute->arrival_time)->format('H:i'),
                    'departure_timezone' => $subRoute->origin_timezone,
                    'arrival_timezone' => $subRoute->destination_timezone,
                    'boat_type' => $subRoute->boat_type,
                    'departure_station' => StationResource::collection([$subRoute->route->departStation])[0],
                    'destination_station' => StationResource::collection([$subRoute->route->destStation])[0],
                    'ticketno' => $subRoute->pivot->ticketno,
                ];
            }

            foreach ($booking->payments as $payment) {
                $bookingData['payments'][] = [
                    'id' => $payment->id,
                    'payment_method' => $payment->payment_method,
                    'totalamt' => $payment->totalamt,

                ];
            }

            return response()->json([
                'success' => true,
                'code' => 'BK-S-0004',
                'message' => 'Booking detail retrieved successfully',
                'data' => $bookingData
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => '',
                'message' => 'Failed to retrieve booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update booking status
     *
     * @param Request $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function complete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'invoiceno' => 'required|string',
            'payment_method' => 'required|string',
            'note' => 'nullable|string',
            'referenceno' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'code' => 'PM-E-1005',
                'message' => 'Invalid data',
                'errors' => $validator->errors(),
            ], 400);
        }

        $agent = $request->user();
        if ($request->filled('agent_id')) {
            $agent = Agent::find($request->agent_id);
            if (!$agent) {
                return response()->json([
                    'success' => false,
                    'code' => 'PM-E-1006',
                    'message' => 'Agent not found',
                ], 404);
            }
        }

        $booking = Booking::where('bookingno', $request->invoiceno)
            ->where('status', '!=', 'VO')
            ->where('agent_id', $agent->id)
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'code' => 'BK-E-1003',
                'message' => 'Booking not found',
            ], 404);
        }

        try {
            $now = Carbon::now();
            $updateData = [
                'status' => 'CO',
                'updated_at' => $now,
                'ispayment' => 'Y',
                'complete_date' => $now,
                'payment_method' => $request->payment_method,
            ];
            if ($request->filled('referenceno')) {
                $updateData['referenceno'] = $request->referenceno;
            }
            if ($request->filled('note')) {
                $updateData['note'] = $request->note;
            }

            $paymentUpdateData = [
                'status' => 'CO',
                'updated_at' => $now,
                'ispaid' => 'Y',
                'payment_date' => $now,
                'payment_method' => $request->payment_method,
                'feeamt' => $request->feeamt ?? 0,
                'discount' => $request->discount ?? 0,
                'totalamt' => $request->paidamt ?? 0,
            ];
            if ($request->filled('referenceno')) {
                $paymentUpdateData['c_referenceno'] = $request->referenceno;
            }

            DB::transaction(function () use ($booking, $updateData, $paymentUpdateData) {
                DB::table('bookings')->where('id', $booking->id)->update($updateData);
                DB::table('payments')->where('booking_id', $booking->id)->update($paymentUpdateData);
            });

            $bookingService = new BookingService();
            //$this->completePayment($booking);


            $ticketno = $bookingService->generateTicket($booking->id);

            $booking->refresh();

            $this->sendCompleteEmail($booking);

            $siteUrl = rtrim($agent->site_url ?? '', '/');

            return response()->json([
                'success' => true,
                'code' => 'PM-S-0001',
                'message' => 'Payment successful',
                'data' => [
                    'ticketno' => $ticketno,
                    'status' => 'CO',
                    'qrcode_url' => $siteUrl ? "{$siteUrl}/b/{$booking->bookingno}" : null,
                ],
            ]);
        } catch (Exception $e) {
            Log::error('Booking complete failed', [
                'invoiceno' => $request->invoiceno,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'code' => 'PM-E-1001',
                'message' => 'Failed to update booking status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function cancel(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'invoiceno' => 'required|string',
                'reason' => 'nullable|string',
            ]);

            $invoiceno = $request->invoiceno;

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = [
                'status' => 'VO',
                'updated_at' => Carbon::now(),
                'ispayment' => 'N',
                'cancel_date' => Carbon::now()
            ];

            if ($request->has('reason')) {
                $updateData['reason'] = $request->reason;
            }

            $updated = DB::table('bookings')
                ->where('bookingno', $invoiceno)
                ->update($updateData);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'code' => 'BK-E-1003',
                    'message' => 'Booking not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'code' => 'BK-S-0003',
                'message' => 'Booking canceled successfully'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => '',
                'message' => 'Failed to cancel booking status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve payment condition by sales partner type and account limits.
     *
     * @param \App\Models\Booking $booking
     * @return array{payment_condition: string, reject_reason: string|null}
     */
    private function resolvePaymentCondition(Booking $booking): array
    {
        $salesPartnerId = $booking->sales_partner_id;
        if (empty($salesPartnerId)) {
            return $this->paymentConditionResult('credit-card');
        }

        $salesPartner = SalesPartner::with('agentAccount')->find($salesPartnerId);
        if (!$salesPartner) {
            return $this->paymentConditionResult('credit-card');
        }

        $type = $salesPartner->type;
        $agentAccount = $salesPartner->agentAccount;

        if ($type === 'agent') {
            if (!$agentAccount) {
                return $this->paymentConditionResult('reject', 'Agent account not found');
            }
            if ($booking->totalamt > (float) $agentAccount->wallet_balance) {
                //return $this->paymentConditionResult('reject', 'Insufficient wallet balance for this booking');
            }
            return $this->paymentConditionResult('wallet');
        }

        if ($type === 'employee') {
            return $this->paymentConditionResult('credit-card-cash');
        }

        if ($type === 'broker') {
            if (!$agentAccount) {
                return $this->paymentConditionResult('reject', 'Agent account not found');
            }
            $creditUsed = (float) ($agentAccount->credit_balance ?? 0);
            $creditLimit = (float) ($agentAccount->credit_limit ?? 0);
            if (($booking->totalamt + $creditUsed) > $creditLimit) {
                return $this->paymentConditionResult('reject', 'Credit limit exceeded for this booking');
            }
            return $this->paymentConditionResult('credit');
        }

        return $this->paymentConditionResult('credit-card');
    }

    /**
     * @return array{payment_condition: string, reject_reason: string|null}
     */
    private function paymentConditionResult(string $condition, ?string $rejectReason = null): array
    {
        return [
            'payment_condition' => $condition,
            'reject_reason' => $condition === 'reject' ? $rejectReason : null,
        ];
    }

    private function sendCompleteEmail(Booking $booking)
    {
        $isSendEmail = env('ENABLE_EMAIL_NOTIFICATION', 'false') == 'true';

        if (!$isSendEmail) {
            return;
        }

        SendNewBookingNotificationJob::dispatch($booking->id);

        //same day
        if ($booking->departdate->isToday()) {
            SendNewHotBookingNotificationJob::dispatch($booking->id);
        }

        //send ticket mail
        $customer = $booking->bookingCustomers->first();
        $subRoute = $booking->bookingSubRoutes->first();
        if (!empty($customer?->email) && !empty($subRoute?->pivot?->ticketno)) {
            $customer_name = $customer->fullname;
            $ticketno = $subRoute->pivot->ticketno;

            $toEmail = $customer->email;

            Mail::to($toEmail)->send(
                new BookingConfirmedMail($customer_name, $ticketno, $booking->bookingno ?? '-')
            );
        }
    }
}
