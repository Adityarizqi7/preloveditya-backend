<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Otp extends Model
{
    use HasFactory;

    protected $table = 'otps';

    protected $fillable = [
        'user_id',
        'type',
        'otp',
        'attempts',
        'max_attempts',
        'expires_at',
        'last_sent_at',
        'is_used',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'is_used' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->uuid = (string) Str::uuid();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATION
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('is_used', false);
    }

    public function scopeNotExpired($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER METHOD
    |--------------------------------------------------------------------------
    */

    public function isExpired(): bool
    {
        return now()->gt($this->expires_at);
    }

    public function isMaxAttempt(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function markAsUsed(): void
    {
        $this->update([
            'is_used' => true,
            'attempts' => 0
        ]);
    }

    public function incrementAttempt(): void
    {
        $this->increment('attempts');
    }
}