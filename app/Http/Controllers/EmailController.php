<?php

namespace App\Http\Controllers;

use App\Mail\BookingCustomMail;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailController extends Controller
{


    /**
     * Internal api
     */

    public function sendCustomBooking(Request $request)
    {
        $bookingId = $request->booking_id;
        $email = $request->email;
        $message = $request->message;

        //dd($message);

        $booking = Booking::whereId($bookingId)->with(['agent', 'bookingSubRoutes', 'bookingCustomers'])->first();

        Mail::to($email)->send(new BookingCustomMail($email, $booking, $message));

        return response()->json([
            'message' => 'sent success',
            'data' => [],
        ], 200);
    }
}
