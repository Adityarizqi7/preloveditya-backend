<?php

namespace App\Services;

use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Str;

class OtpService
{
    public function generate(User $user, string $type = 'email_verification')
    {
        // 🔥 hapus OTP lama untuk type yang sama
        Otp::where('user_id', $user->id)
            ->where('type', $type)
            ->delete();

        $otp = rand(100000, 999999);

        Otp::create([
            'user_id' => $user->id,
            'type' => $type,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now(),
        ]);

        return $otp;
    }

    public function verify($user, $otp, string $type = 'email_verification')
    {
        $record = Otp::where('user_id', $user->id)
            ->byType($type)
            ->active()
            ->latest()
            ->first();

        if (!$record) {
            throw new \Exception('OTP tidak ditemukan');
        }

        if ($record->isMaxAttempt()) {
            throw new \Exception('Terlalu banyak percobaan');
        }

        if ($record->isExpired()) {
            throw new \Exception('OTP sudah kadaluarsa');
        }

        if (!Hash::check($otp, $record->otp)) {
            $record->incrementAttempt();
            throw new \Exception('OTP salah');
        }

        $record->markAsUsed();

        return true;
    }

    public function canResend(User $user, string $type = 'change_email', ?string $newEmail = null): bool
    {
        $otp = Otp::where('user_id', $user->id)
            ->where('type', $type)
            ->latest()
            ->first();

        if (!$otp) {
            return true;
        }

        if ($newEmail && $user->email_pending !== $newEmail) {
            return true;
        }

        if (!$otp->last_sent_at) {
            return true;
        }

        return now()->diffInSeconds($otp->last_sent_at) >= 60;
    }
}