<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

// Route::middleware(['auth:sanctum', 'verified'])->group(function () {
//     Route::get('/profile', function () {
//         return auth()->user();
//     });
// });


// Auth Controller
Route::post('/register', [AuthController::class, 'register']);
Route::post('/signin', [AuthController::class, 'signin']);
Route::post('/refresh-token', [AuthController::class, 'refresh']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
Route::prefix('auth')->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::post('/change-email/request', [AuthController::class, 'requestChangeEmail']);
        Route::post('/change-email/verify', [AuthController::class, 'verifyChangeEmail']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return response()->json([
        'message' => 'Email verified successfully'
    ]);
})->middleware(['auth:sanctum', 'signed'])->name('verification.verify');
Route::post('/email/resend', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return response()->json([
            'message' => 'Email already verified'
        ]);
    }

    $request->user()->sendEmailVerificationNotification();

    return response()->json([
        'message' => 'Verification email sent'
    ]);
})->middleware(['auth:sanctum']);
    
    
// Wilayah
Route::prefix('wilayah')->group(function () {
    Route::get('/provinces', [WilayahController::class, 'provinces']);
    Route::get('/regencies', [WilayahController::class, 'regencies']);
    Route::get('/districts', [WilayahController::class, 'districts']);
    Route::get('/villages', [WilayahController::class, 'villages']);
});
Route::middleware('auth:sanctum')->prefix('addresses')->group(function () {
    Route::get('/address', [AddressController::class, 'index']);
    Route::get('/address/{id}', [AddressController::class, 'show']);
    Route::post('/address', [AddressController::class, 'store']);
    Route::put('/address/{id}', [AddressController::class, 'update']);
    Route::delete('/address/{id}', [AddressController::class, 'destroy']);
    Route::patch('/address/{id}/default', [AddressController::class, 'setDefault']);
});

// Profile
Route::put('/profile/update', [ProfileController::class, 'updateProfile'])->middleware(['auth:sanctum']);
