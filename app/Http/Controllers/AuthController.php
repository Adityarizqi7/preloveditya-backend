<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SigninRequest;
use App\Mail\SendOtpEmail;
use App\Models\Otp;
use App\Models\RefreshToken;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountHistoryService;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    protected $accountHistoryService;

    public function __construct(AccountHistoryService $accountHistoryService)
    {
        $this->accountHistoryService = $accountHistoryService;
    }
    
    public function register(RegisterRequest $register_request, AuthService $authService, OtpService $otpService)
    {
        $user = User::create($register_request->validated());

        $roleName = $register_request->boolean('is_buyer') ? 'buyer' : 'user';
        
        if ($roleName === 'buyer') {
            $user->buyerProfile()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        } else {
            $user->sellerProfile()->create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }
                    
        $role = Role::where('slug', $roleName)->first();
        if (!$role) {
            throw new \Exception("Role {$roleName} tidak ditemukan");
        }

        $user->roles()->attach($role->id);

        // generate OTP
        $otp = $otpService->generate($user, 'email_verification');

        // kirim OTP ke email
        // Mail::to($user->email)->queue(new SendOtpEmail($otp));
        Mail::to($user->email)->send(new SendOtpEmail($otp));

        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            ...$tokens
        ], 'Pendataran Pengguna Berhasil, Silahkan Verifikasi Email Anda dengan OTP', 200);
    }

    public function signin(SigninRequest $signin_request, AuthService $authService)
    {
        $user = User::where('email', $signin_request->email)->first();

        if (!$user || !Hash::check($signin_request->password, $user->password)) {
            return ApiResponseService::error(
                'Kredensial Andal Salah',
                null,
                401
            );
        }

        if (!$user->email_verified_at) {
            return ApiResponseService::error(
                'Email belum diverifikasi, Silahkan Aktivasi Email anda terlebih dahulu!',
                null,
                403
            );
        }

        $user->last_signin = now();
        $user->last_visit = now();
        $user->last_page_visited = '/signin';
        $user->save();
        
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

        return ApiResponseService::success([
            'token' => $tokens
        ]);
    }

    public function logout(Request $request) {
        auth_user()->currentAccessToken()->delete();

        RefreshToken::where('user_id', $request->user()->id)->delete();

        return ApiResponseService::success([], 'Anda Telah Keluar', 200);
    }

    public function verifyOtp(Request $request, OtpService $otpService) {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6'
        ]);

        $user = User::where('email', $request->email)->firstOrFail();

        $otpService->verify($user, $request->otp, 'email_verification');

        $user->email_verified_at = now();
        $user->active_status = true;
        $user->save();

        // Otp::where('user_id', $user->id)->delete();

        return ApiResponseService::success([], 'Email Anda berhasil diverifikasi, Silahkan Masuk.', 200);
    }

    public function resendOtp(Request $request, OtpService $otpService) {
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

        $otp = $otpService->generate($user, 'email_verification');

        Mail::to($user->email)->send(new SendOtpEmail($otp));

        return ApiResponseService::success([], 'OTP berhasil dikirim ulang, Silahkan Cek Email Anda.', 200);
    }

    public function changePassword(ChangePasswordRequest $request) {
        $user = auth_user();

        if (!Hash::check($request->current_password, $user->password)) {
            return ApiResponseService::error(
                'Password lama yang anda masukkan salah',
                null,
                422
            );
        }

        $this->accountHistoryService->logPasswordChange(
            $user,
            $user->password
        );

        $user->password = Hash::make($request->new_password);
        $user->save();

        $user->tokens()->delete();

        return ApiResponseService::success([], 'Password berhasil diubah', 200);
    }

    public function requestChangeEmail(Request $request, OtpService $otpService)
    {
        $request->validate([
            'new_email' => 'required|email|unique:users,email'
        ]);

        $user = auth_user();

        if ($user->email === $request->new_email) {
            return ApiResponseService::error(
                'Email baru tidak boleh sama dengan email lama',
                null,
                422
            );
        }

        if (!$otpService->canResend($user, 'change_email', $request->new_email)) {
            return ApiResponseService::error(
                'Tunggu 60 detik sebelum kirim ulang OTP',
                null,
                429
            );
        }

        Otp::where('user_id', $user->id)
            ->where('type', 'change_email')
            ->delete();

        $otp = $otpService->generate($user, 'change_email');

        $user->update([
            'email_pending' => $request->new_email,
        ]);

        Mail::to($request->new_email)->send(new SendOtpEmail($otp));

        return ApiResponseService::success([], 'OTP telah dikirim ke email baru Anda', 200);
    }

    public function verifyChangeEmail(Request $request, OtpService $otpService)
    {
        try {
            $request->validate([
                'otp' => 'required|digits:6'
            ]);

            $user = auth_user();
            $otpService->verify($user, $request->otp, 'change_email');

            // log email lama
            $this->accountHistoryService->logEmailChange(
                $user,
                $user->email,
                $user->email_pending
            );
    
            $user->update([
                'email' => $user->email_pending,
                'email_pending' => null,
            ]);
    
            return ApiResponseService::success([], 'Email berhasil diubah', 200);

        } catch (\Exception $e) {
            return ApiResponseService::error($e->getMessage(), null, 422);
        }

    }
}
