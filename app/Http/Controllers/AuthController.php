<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\OtpService;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SigninRequest;
use App\Mail\SendOtpEmail;
// use App\Models\Otp;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Services\ApiResponseService;

class AuthController extends Controller
{
    public function register(RegisterRequest $register_request, AuthService $authService, OtpService $otpService)
    {
        $user = User::create($register_request->validated());

        // generate OTP
        $otp = $otpService->generate($user);

        // kirim OTP ke email
        // Mail::to($user->email)->queue(new SendOtpEmail($otp));
        Mail::to($user->email)->send(new SendOtpEmail($otp));

        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            ...$tokens
        ], 'Pendataran Pengguna Berhasil, Silahkan Verifikasi Email Anda dengan OTP', 200);
    }

    public function signin(SigninRequest $signin_request, AuthService $authService, Request $request)
    {
        $user = User::where('email', $signin_request->email)->first();

        if (!$user || !Hash::check($signin_request->password, $user->password)) {
            return ApiResponseService::error(
                'Kredensial Andal Salah',
                null,
                401
            );
        }

        $user->update([
            'last_signin' => now(),
            'last_visit' => now(),
            'last_page_visited' => $request->page_url
        ]);
        $user->tokens()->delete();
        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            $tokens
        ], 'Berhasil Masuk', 200);
    }

    public function refresh(Request $request, AuthService $authService) {
        $hashed = hash('sha256', $request->refresh_token);

        $refreshToken = RefreshToken::where('token', $hashed)->first();

        if (!$refreshToken || $refreshToken->expires_at < now()) {
            return response()->json(['message' => 'Invalid refresh token'], 401);
        }

        $user = $refreshToken->user;
        $refreshToken->delete();
        $tokens = $authService->generateTokens($user);

        return response()->json($tokens);
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();

        RefreshToken::where('user_id', $request->user()->id)->delete();

        return ApiResponseService::success([], 'Anda Telah Keluar', 200);
    }

    public function verifyOtp(Request $request, OtpService $otpService) {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6'
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        $otpService->verify($user, $request->otp);

        $user->email_verified_at = now();
        $user->active_status = true;
        $user->save();

        // Otp::where('user_id', $user->id)->delete();

        return ApiResponseService::success([], 'Email Anda berhasil diverifikasi, Silahkan Masuk.', 200);
    }

    public function resendOtp(Request $request, OtpService $otpService)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        // pakai canResend
        if (!$otpService->canResend($user)) {
            return ApiResponseService::error(
                'Tunggu 60 detik sebelum kirim ulang OTP',
                null,
                429
            );
        }

        $otp = $otpService->generate($user);

        Mail::to($user->email)->queue(new SendOtpEmail($otp));

        return ApiResponseService::success([], 'OTP berhasil dikirim ulang', 200);
    }
}
