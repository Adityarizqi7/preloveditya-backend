<?php

namespace App\Services;

use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Str;

class OtpService
{
    public function generate($user)
    {
        $plainOtp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Otp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'otp' => Hash::make($plainOtp),
                'expires_at' => now()->addMinutes(5),
                'last_sent_at' => now(),
                'attempts' => 0
            ]
        );

        return $plainOtp;
    }

    public function verify($user, $otp)
    {
        $record = Otp::where('user_id', $user->id)->first();
        
        if (!$record) {
            throw new \Exception('OTP tidak ditemukan');
        }

        // cek brute force
        if ($record->attempts >= 5) {
            throw new \Exception('Terlalu banyak percobaan');
        }

        // cek expired
        if (now()->gt($record->expires_at)) {
            throw new \Exception('OTP sudah kadaluarsa');
        }

        // 🔥 cek hash
        if (!Hash::check($otp, $record->otp)) {
            $record->increment('attempts');
            throw new \Exception('OTP salah');
        }

        return true;
    }

    public function canResend(User $user): bool
    {
        $otp = Otp::where('user_id', $user->id)->first();

        if (!$otp || !$otp->last_sent_at) {
            return true;
        }

        return now()->diffInSeconds($otp->last_sent_at) >= 60;
    }
}