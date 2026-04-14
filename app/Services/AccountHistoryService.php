<?php

namespace App\Services;

use App\Models\AccountHistory;

class AccountHistoryService
{
    public function logEmailChange($user, $oldEmail)
    {
        AccountHistory::create([
            'user_id' => $user->id,
            'type' => 'email',
            'old_email' => $oldEmail,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'changed_by' => $user->id
        ]);
    }

    public function logPasswordChange($user, $oldPasswordHash)
    {
        AccountHistory::create([
            'user_id' => $user->id,
            'type' => 'password',
            'old_password' => $oldPasswordHash,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'changed_by' => $user->id
        ]);
    }
}