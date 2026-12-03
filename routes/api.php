<?php

//use App\Http\Controllers\API\Payment\SslCommerzPaymentController;
use App\Http\Controllers\API\Portal\Auth\EmailVerificationController;
use App\Http\Controllers\API\Portal\Auth\LoginController;
use App\Http\Controllers\API\Portal\Auth\PasswordResetController;
use App\Http\Controllers\API\Portal\Auth\ProfileController;
use App\Http\Controllers\API\Portal\Auth\RegisterController;
use App\Http\Controllers\API\Portal\Auth\SocialiteController;
use Illuminate\Support\Facades\Route;

Route::get('/user', [ProfileController::class, 'me'])->middleware('auth:sanctum');

/*----------------- Auth API -----------------*/
Route::prefix('auth')->group(function () {
    // Forgot / reset password (declared before the '/{provider}' catch-all)
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

    Route::get('/{provider}', [SocialiteController::class, 'redirectToProvider']);
    Route::get('/{provider}/callback', [SocialiteController::class, 'handleProviderCallback']);

    Route::post('register', [RegisterController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [LoginController::class, 'login']);
    Route::middleware('auth:sanctum')->post('logout', [LoginController::class, 'logout']);

    // Email verification: the link in the email lands on the guest site, which posts the signed fields here.
    // A signed-in guest can ask for a fresh link. Nothing is blocked for an unverified account (yet).
    Route::post('verify-email', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1');
    Route::middleware('auth:sanctum')->post('email/resend-verification', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1');

    Route::prefix('profile/update')->middleware(['auth:sanctum'])->group(function () {
        Route::post('personal-info', [ProfileController::class, 'updatePersonalInfo']);
        Route::post('preference', [ProfileController::class, 'updatePreferenceInfo']);
        Route::post('photo', [ProfileController::class, 'updatePhoto']);
        Route::post('photo/remove', [ProfileController::class, 'removePhoto']);
    });
});

/*----------------- Auth API -----------------*/

// SSLCOMMERZ Start
//Route::get('/checkout1', [SslCommerzPaymentController::class, 'exampleEasyCheckout']);
// Route::get('/checkout2', [SslCommerzPaymentController::class, 'exampleHostedCheckout']);

//Route::post('/pay', [SslCommerzPaymentController::class, 'index']);
//Route::post('/pay-via-ajax', [SslCommerzPaymentController::class, 'payViaAjax']);

//Route::post('/success', [SslCommerzPaymentController::class, 'success']);
//Route::post('/fail', [SslCommerzPaymentController::class, 'fail']);
//Route::post('/cancel', [SslCommerzPaymentController::class, 'cancel']);

//Route::post('/ipn', [SslCommerzPaymentController::class, 'ipn']);
//Route::post('/ipn', [SslCommerzPaymentController::class, 'ipn']);
//SSLCOMMERZ END

