<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Catalog\BrowseVenuesController;
use App\Http\Controllers\Api\Catalog\ListCitiesController;
use App\Http\Controllers\Api\Catalog\ShowAvailabilityController;
use App\Http\Controllers\Api\Catalog\ViewVenueController;
use App\Http\Controllers\Api\ListSportTypesController;
use App\Http\Controllers\Api\Owner\Closures\CreateClosureController;
use App\Http\Controllers\Api\Owner\Closures\DeleteClosureController;
use App\Http\Controllers\Api\Owner\Closures\ListClosuresController;
use App\Http\Controllers\Api\Owner\Courts\CreateCourtController;
use App\Http\Controllers\Api\Owner\Courts\DeleteCourtController;
use App\Http\Controllers\Api\Owner\Courts\ListCourtsController;
use App\Http\Controllers\Api\Owner\Courts\ShowCourtController;
use App\Http\Controllers\Api\Owner\Courts\UpdateCourtController;
use App\Http\Controllers\Api\Owner\PriceRules\CreatePriceRuleController;
use App\Http\Controllers\Api\Owner\PriceRules\DeletePriceRuleController;
use App\Http\Controllers\Api\Owner\PriceRules\ListPriceRulesController;
use App\Http\Controllers\Api\Owner\PriceRules\UpdatePriceRuleController;
use App\Http\Controllers\Api\Owner\Venues\CreateVenueController;
use App\Http\Controllers\Api\Owner\Venues\DeleteVenueController;
use App\Http\Controllers\Api\Owner\Venues\ListVenuesController;
use App\Http\Controllers\Api\Owner\Venues\ShowVenueController;
use App\Http\Controllers\Api\Owner\Venues\UpdateVenueController;
use App\Http\Controllers\Api\Owner\Bookings\ListVenueBookingsController;
use App\Http\Controllers\Api\Owner\Bookings\RejectPaymentController;
use App\Http\Controllers\Api\Owner\Bookings\VerifyPaymentController;
use App\Http\Controllers\Api\Profile\MeController;
use App\Http\Controllers\Api\Profile\UpdatePasswordController;
use App\Http\Controllers\Api\Profile\UpdateProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Customer\CreateBookingController;
use App\Http\Controllers\Api\Customer\ListBookingsController;
use App\Http\Controllers\Api\Customer\ShowBookingController;
use App\Http\Controllers\Api\Customer\UploadPaymentProofController;
use App\Http\Controllers\Api\ShowPaymentProofController;
use App\Http\Controllers\Api\Customer\CancelBookingController;
use App\Http\Controllers\Api\Owner\Bookings\CancelVenueBookingController;
use App\Http\Controllers\Api\Owner\Reports\ShowMonthlyReportController;
use App\Http\Controllers\Api\Owner\Reports\ShowSummaryController;
use App\Http\Controllers\Api\Catalog\ListVenueReviewsController;
use App\Http\Controllers\Api\Customer\CreateReviewController;
use App\Http\Controllers\Api\Customer\DeleteReviewController;
use App\Http\Controllers\Api\Customer\ShowBookingReviewController;
use App\Http\Controllers\Api\Customer\UpdateReviewController;
use App\Http\Controllers\Api\Customer\AddFavoriteController;
use App\Http\Controllers\Api\Customer\ListFavoritesController;
use App\Http\Controllers\Api\Customer\RemoveFavoriteController;
use App\Http\Controllers\Api\Customer\ShowFavoriteController;


Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => config('app.name'),
        'timezone' => config('app.timezone'),
        'time' => now()->toIso8601String(),
    ]);
});

Route::get('/sport-types', ListSportTypesController::class);

Route::get('/venues', BrowseVenuesController::class);
Route::get('/venues/{venue}', ViewVenueController::class)->whereNumber('venue');
Route::get('/venues/{venue}/reviews', ListVenueReviewsController::class)->whereNumber('venue');
Route::get('/cities', ListCitiesController::class);
Route::get('/courts/{court}/availability', ShowAvailabilityController::class)->whereNumber('court');

Route::post('/register', RegisterController::class);
Route::post('/login', LoginController::class)->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', LogoutController::class);
    Route::get('/me', MeController::class);
    Route::put('/me', UpdateProfileController::class);
    Route::put('/me/password', UpdatePasswordController::class);

    Route::get('/payments/{payment}/proof', ShowPaymentProofController::class)->whereNumber('payment');

    Route::middleware('role:customer')->group(function () {
        Route::get('/bookings', ListBookingsController::class);
        Route::post('/bookings', CreateBookingController::class);
        Route::get('/bookings/{booking}', ShowBookingController::class)->whereNumber('booking');
        Route::post('/bookings/{booking}/payments', UploadPaymentProofController::class)->whereNumber('booking');
        Route::post('/bookings/{booking}/cancel', CancelBookingController::class)->whereNumber('booking');
        Route::get('/bookings/{booking}/review', ShowBookingReviewController::class)->whereNumber('booking');
        Route::post('/bookings/{booking}/review', CreateReviewController::class)->whereNumber('booking');
        Route::put('/reviews/{review}', UpdateReviewController::class)->whereNumber('review');
        Route::delete('/reviews/{review}', DeleteReviewController::class)->whereNumber('review');
        Route::get('/favorites', ListFavoritesController::class);
        Route::get('/venues/{venue}/favorite', ShowFavoriteController::class)->whereNumber('venue');
        Route::post('/venues/{venue}/favorite', AddFavoriteController::class)->whereNumber('venue');
        Route::delete('/venues/{venue}/favorite', RemoveFavoriteController::class)->whereNumber('venue');
    });
});

Route::middleware(['auth:sanctum', 'role:owner'])->prefix('owner')->group(function () {
    Route::get('/venues', ListVenuesController::class);
    Route::post('/venues', CreateVenueController::class);
    Route::get('/venues/{venue}', ShowVenueController::class)->whereNumber('venue');
    Route::put('/venues/{venue}', UpdateVenueController::class)->whereNumber('venue');
    Route::delete('/venues/{venue}', DeleteVenueController::class)->whereNumber('venue');

    Route::get('/venues/{venue}/courts', ListCourtsController::class)->whereNumber('venue');
    Route::post('/venues/{venue}/courts', CreateCourtController::class)->whereNumber('venue');
    Route::get('/courts/{court}', ShowCourtController::class)->whereNumber('court');
    Route::put('/courts/{court}', UpdateCourtController::class)->whereNumber('court');
    Route::delete('/courts/{court}', DeleteCourtController::class)->whereNumber('court');

    Route::get('/courts/{court}/price-rules', ListPriceRulesController::class)->whereNumber('court');
    Route::post('/courts/{court}/price-rules', CreatePriceRuleController::class)->whereNumber('court');
    Route::put('/price-rules/{rule}', UpdatePriceRuleController::class)->whereNumber('rule');
    Route::delete('/price-rules/{rule}', DeletePriceRuleController::class)->whereNumber('rule');

    Route::get('/courts/{court}/closures', ListClosuresController::class)->whereNumber('court');
    Route::post('/courts/{court}/closures', CreateClosureController::class)->whereNumber('court');
    Route::delete('/closures/{closure}', DeleteClosureController::class)->whereNumber('closure');

    Route::get('/bookings', ListVenueBookingsController::class);
    Route::post('/payments/{payment}/verify', VerifyPaymentController::class)->whereNumber('payment');
    Route::post('/payments/{payment}/reject', RejectPaymentController::class)->whereNumber('payment');

    Route::post('/bookings/{booking}/cancel', CancelVenueBookingController::class)->whereNumber('booking');

    Route::get('/summary', ShowSummaryController::class);
    Route::get('/reports/monthly', ShowMonthlyReportController::class);
});