<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\AgentRouteController;
use App\Http\Controllers\AgentUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\Payment\HostedPaymentController;
use App\Http\Controllers\Payment\TwoC2PController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodSettingController;
use App\Http\Controllers\PriceStrategyController;
use App\Http\Controllers\PriceStrategyLineController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\RouteScheduleController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StationController;
use App\Http\Controllers\SubRouteController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletsController;
use App\Jobs\SendNewBookingNotificationJob;
use App\Jobs\SendNewHotBookingNotificationJob;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Section;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;



/*
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

*/

Route::get('/test-booking-email', function () {


    //SendNewHotBookingNotificationJob::dispatch('748b1ce2-325c-4306-8a9c-52ca5f9a4f1a');
    //de104bf0-3c49-45c8-ac07-b81d021e6707
    $booking = Booking::whereId('681a98c4-bd7d-445f-9aca-f37576105d64')->with(['agent', 'bookingSubRoutes', 'bookingCustomers'])->first();
    if (!$booking || !$booking->bookingCustomers->first() || !$booking->bookingSubRoutes->first()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Booking not found',
        ], 404);
    }
    $customer_name = $booking->bookingCustomers->first()->fullname;
    $ticketno = $booking->bookingSubRoutes->first()->pivot->ticketno;
    $bookingno = $booking->bookingno;
    Mail::to('89120000088@mail.ru')->send(
        new BookingConfirmedMail($customer_name, $ticketno, $bookingno)
    );

    return response()->json([
        'status' => 'ok',
        'message' => 'New booking notification email dispatched',

    ]);
});


Route::controller(PrintController::class)->group(function () {
    Route::get('/p/ticket/{bookingno}', 'ticket')->name('print.ticket');
    Route::get('/p/detail/{bookingno}', 'detail')->name('print.detail');

    Route::post('/p/report-booking', 'reportBooking')->name('print.reportBooking');
    Route::post('/p/report-account', 'reportAccount')->name('print.reportAccount');
});

/**
 * Hosted payment UI (independent of consumer websites)
 * Replaces ferry-payment app.
 */
Route::controller(HostedPaymentController::class)->group(function () {
    Route::post('/payment/pay', 'pay')->name('checkout.pay');

    Route::get('/payment/wallet', 'walletIndex')->name('checkout.wallet.index');
    Route::post('/payment/wallet', 'walletStore')->name('checkout.wallet.store');

    Route::get('/payment/credit/balance', 'creditBalance')->name('checkout.credit.balance');
    Route::get('/payment/credit', 'creditIndex')->name('checkout.credit.index');
    Route::post('/payment/credit', 'creditStore')->name('checkout.credit.store');

    Route::get('/payment/cash/create', 'cashCreate')->name('checkout.cash.create');
    Route::get('/payment/cash', 'cashIndex')->name('checkout.cash.index');
    Route::post('/payment/cash', 'cashStore')->name('checkout.cash.store');

    // Keep parameterized route last so it does not swallow wallet/credit/cash
    Route::get('/payment/{invoiceno}', 'index')->name('checkout.index');
});

Route::controller(TwoC2PController::class)->prefix('payment/2c2p')->group(function () {
    Route::match(['get', 'post'], '/frontend', 'frontend')->name('checkout.2c2p.frontend');
    Route::post('/backend', 'backend')->name('checkout.2c2p.backend');
});

Route::match(['get', 'post'], '/payment/front-res', [TwoC2PController::class, 'frontend'])
    ->name('checkout.frontRes');
Route::post('/payment/backend-res', [TwoC2PController::class, 'backend'])
    ->name('checkout.backendRes');

Route::middleware('auth')->group(function () {

    Route::get('/', [BookingController::class, 'index']);


    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::controller(PaymentMethodSettingController::class)->prefix('payment-settings')->group(function () {
        Route::get('/', 'index')->name('paymentSettings.index');
        Route::put('/', 'update')->name('paymentSettings.update');
        Route::post('/{code}/change-status', 'changeStatus')->name('paymentSettings.changeStatus');
    });

    Route::controller(StationController::class)->group(function () {
        Route::post('/station/change-status/{station}', 'changeStatus')->name('station.changeStatus');
    });

    Route::controller(SectionController::class)->group(function () {
        Route::post('/section/change-status/{section}', 'changeStatus')->name('section.changeStatus');
    });

    Route::controller(RouteController::class)->group(function () {
        Route::post('/route/change-status/{route}', 'changeStatus')->name('route.changeStatus');
    });

    Route::controller(SubRouteController::class)->group(function () {
        Route::post('/sub-route/change-status/{subRoute}', 'changeStatus')->name('subRoute.changeStatus');

        Route::post('/sub-route/price-strategy/{subRoute}', 'priceStrategy')->name('subRoute.priceStrategy');
    });

    Route::controller(PriceStrategyController::class)->group(function () {
        Route::post('/price-strategy/change-status/{priceStrategy}', 'changeStatus')->name('priceStrategy.changeStatus');
    });

    Route::controller(RouteScheduleController::class)->group(function () {
        Route::get('/route-schedule/processing/{routeSchedule}', 'processing')->name('routeSchedule.processing');
        Route::get('/route-schedule/calendar/{subRoute}', 'calendar')->name('routeSchedule.calendar');

        Route::post('/route-schedule/daily-store/{subRoute}', 'dailyStore')->name('routeSchedule.dailyStore');
        Route::post('/route-schedule/reset-all', 'resetAll')->name('routeSchedule.resetAll');
    });

    Route::controller(DemoController::class)->group(function () {
        Route::get('/demo', 'index')->name('demo.index');
        Route::get('/demo/route', 'route')->name('demo.route');
    });

    Route::controller(TagController::class)->group(function () {
        Route::post('/tag/sort', 'updateSort')->name('tag.updateSort');
    });

    Route::controller(AgentController::class)->group(function () {
        Route::get('/agent/route/{agent}', 'route')->name('agent.route');
        Route::get('/agent/wallet/{agent}', 'wallet')->name('agent.wallet');
        Route::get('/agent/user/{agent}', 'user')->name('agent.user');

        Route::delete('/agent/bulk-delete', 'bulkDelete')->name('agent.bulkDelete');
    });

    Route::controller(WalletsController::class)->group(function () {
        Route::post('/wallet/add-balance/{wallet}', 'addBalance')->name('wallet.addBalance');
    });

    Route::controller(ReportController::class)->group(function () {
        Route::get('/report', 'index')->name('report.index');
        Route::get('/report/booking', 'booking')->name('report.booking');
        Route::post('/report/booking', 'showBooking')->name('report.showBooking');

        Route::get('/report/account', 'account')->name('report.account');
        Route::post('/report/account', 'showAccount')->name('report.showAccount');
    });



    Route::resources([
        'booking' => BookingController::class,
        'station' => StationController::class,
        'section' => SectionController::class,
        'route' => RouteController::class,
        'subRoute' => SubRouteController::class,
        'user' => UserController::class,
        'priceStrategy' => PriceStrategyController::class,
        'priceStrategyLine' => PriceStrategyLineController::class,
        'routeSchedule' => RouteScheduleController::class,
        'agent' => AgentController::class,
        'wallet' => WalletsController::class,
        'agentRoute' => AgentRouteController::class,
        'payment' => PaymentController::class,
        'agentUser' => AgentUserController::class,
        'template' => TemplateController::class,
        'tag' => TagController::class
    ]);
});

require __DIR__ . '/auth.php';
