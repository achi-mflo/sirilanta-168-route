<?php

namespace App\Http\Controllers;

use App\Helpers\UtilHelper;
use App\Mail\BookingConfirmedMail;
use App\Mail\BookingCustomMail;
use App\Models\Agent;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\AgentService;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $station_from = request()->station_from;
        $station_to = request()->station_to;

        $ticketno = request()->ticketno;
        $bookingno = request()->bookingno;

        $date_type = request()->date_type;
        $daterange = request()->daterange;

        $status = request()->status;
        $searchText = request()->search_text;

        $paymentno = request()->paymentno;
        $customername = request()->customername;
        $email = request()->email;
        $bookChannel = request()->book_channel;
        $tripType = request()->trip_type;

        $agent_id = request()->agent_id;

        //dd($request->filled('status'));


        $query = DB::table('bookings as b')
            ->join('booking_sub_routes as br', 'b.id', '=', 'br.booking_id')
            ->join('sub_routes as sr', 'br.sub_route_id', '=', 'sr.id')
            ->leftJoin('routes as r', 'sr.route_id', '=', 'r.id')
            ->join('stations as sf', 'r.depart_station_id', '=', 'sf.id')
            ->join('stations as st', 'r.dest_station_id', '=', 'st.id')
            ->join('booking_customers as bc', function ($join) {
                $join->on('b.id', '=', 'bc.booking_id')
                    ->where('bc.isdefault', '=', 'Y');
            })
            ->join('customers as c', 'bc.customer_id', '=', 'c.id')
            ->leftJoin('agents as ag', 'b.agent_id', '=', 'ag.id')
            ->select(
                'b.id',
                'b.created_at',
                'b.bookingno',
                'br.ticketno',
                DB::raw('(b.adult_passenger+b.child_passenger+b.infant_passenger) as total_passenger'),
                'b.adult_passenger',
                'b.child_passenger',
                'b.infant_passenger',
                'b.trip_type',
                'br.type',
                'b.amend',
                DB::raw('concat(sf.nickname,"-",st.nickname) as route'),
                'br.traveldate',
                'b.ispayment',
                'b.book_channel',
                'c.fullname as customer_name',
                'c.email',
                'sr.depart_time',
                'sr.arrival_time',
                'b.totalamt',
                'b.subtotal',
                'b.nettamt',
                'b.status',
                'b.ispremiumflex',
                'b.isemailsent',
                'b.referenceno',
                'ag.name as agent_name',
                'ag.code as agent_code',
                'b.agent_id',
                'ag.logo as agent_logo'
            );

        $startDate = Carbon::now()->subDays(6)->startOfDay();
        $endDate = Carbon::now()->endOfDay();
        $orderColumn = 'b.created_at';

        if (!empty($daterange)) {
            $daterangeConvert = UtilHelper::parseDateRange($daterange);
            $startDate = Carbon::parse($daterangeConvert[0])->startOfDay();
            $endDate = Carbon::parse($daterangeConvert[1])->endOfDay();
        }

        // Search text looks up invoice, ticket, name, and email across all dates.
        if ($request->filled('search_text')) {
            $text = $request->search_text;
            $query->where(function ($q) use ($text) {
                $q->where('br.ticketno', 'like', '%' . $text . '%')
                    ->orWhere('b.bookingno', 'like', '%' . $text . '%')
                    ->orWhere('c.fullname', 'like', '%' . $text . '%')
                    ->orWhere('c.email', 'like', '%' . $text . '%');
            });
        } else {
            if ($request->filled('station_from')) {
                $query->where('sf.id', $request->station_from);
            }
            if ($request->filled('station_to')) {
                $query->where('st.id', $request->station_to);
            }

            if ($request->filled('ticketno')) {
                $query->where('br.ticketno', 'like', '%' . $request->ticketno . '%');
            }
            if ($request->filled('bookingno')) {
                $query->where('b.bookingno', 'like', '%' . $request->bookingno . '%');
            }
            if ($request->filled('customername')) {
                $query->where('c.fullname', 'like', '%' . $request->customername . '%');
            }
            if ($request->filled('email')) {
                $query->where('c.email', $request->email);
            }
            if ($request->filled('book_channel')) {
                $query->where('b.book_channel', $request->book_channel);
            }
            if ($request->filled('trip_type')) {
                $query->where('b.trip_type', $request->trip_type);
            }
            if ($request->filled('agent_id')) {
                $query->where('b.agent_id', $request->agent_id);
            }
            if ($request->filled('status')) {
                $query->where('b.status', $request->status);
            } else {
                $query->whereNotIn('b.status', ['delete', 'void', 'VO', 'EXPIRED']);
            }

            if (!empty($daterange) && $date_type != 'booking_date') {
                $query->whereBetween('br.traveldate', [
                    $startDate->format('Y-m-d'),
                    $endDate->format('Y-m-d')
                ]);
                $orderColumn = 'br.traveldate';
            } else {
                $query->whereBetween('b.created_at', [$startDate, $endDate]);
                $orderColumn = 'b.created_at';
            }
        }

        $bookings = $query->orderBy($orderColumn, 'DESC')->get();
        $bookings = json_decode(json_encode($bookings), true);

        $sections = [];
        $tripTypes = $this->bookingService->getTripType();
        $bookChannels  = $this->bookingService->getBookingChannel();
        $bookingStatus = $this->bookingService->status();

        $agents = Agent::where('type', 'API')->get();

        if (request()->ispdf == 'Y') {
            $pdf = Pdf::loadView('pages.booking.pdf.booking', [
                'bookings' => $bookings,
                'daterange' => $daterange,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'date_type' => $date_type == 'booking_date' ? 'Booking Date' : 'Travel Date'
            ])
                ->setOption([
                    'dpi' => 150,
                ])
                ->setPaper('A4', 'landscape'); // ✅ ใช้ A4 แนวนอน

            return $pdf->stream('booking_list.pdf');
        }

        //dd($bookings);
        return view('pages.booking.index', [
            'title' => 'Booking Management',
            'bookings' => $bookings,
            'sections' => $sections,
            'station_from' => $station_from,
            'station_to' => $station_to,
            'bookingno' => $bookingno,
            'ticketno' => $ticketno,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'bookingStatus' => $bookingStatus,
            'tripTypes' => $tripTypes,
            'bookChannels' => $bookChannels,
            'customername' => $customername,
            'paymentno' => $paymentno,
            'email' => $email,
            'bookChannel' => $bookChannel,
            'tripType' => $tripType,
            'agents' => $agents,
            'agent_id' => $agent_id,
            'searchText' => $searchText,
            'todayDate' => Carbon::now()->format('Y-m-d'),
            'tmrDate' => Carbon::now()->addDay()->format('Y-m-d'),
            'date_type' => $date_type
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $booking = Booking::whereId($id)->with(['agent', 'bookingSubRoutes', 'bookingCustomers'])->first();
        $typeView = request()->v;

        if ($typeView == 'modal') {
            return view('pages.booking.modal.show', [
                'title' => '',
                'booking' => $booking,

            ]);
        }

        //Mail::to('athiwat.wir@gmail.com')->send(new BookingCustomMail($booking, 'athiwat.wir@gmail.com'));
        // Mail::to('athiwat.wir@gmail.com')->send(new BookingConfirmedMail($booking));
        //dd($booking);
        return view('pages.booking.show', [
            'title' => '',
            'booking' => $booking,
            'breadcrumbs' => [
                'Booking Management' => route('booking.index'),
                'Booking Details' => ''
            ]
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
