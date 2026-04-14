<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AccountHistory extends Model
{
    protected $table = 'account_histories';

    protected $fillable = [
        'id',
        'user_id',
        'type',
        'old_email',
        'old_password',
        'ip_address',
        'user_agent',
        'changed_at',
        'changed_by',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
        });
    }
}
