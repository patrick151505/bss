<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A browser where the user logged in with their password and chose a PIN.
 * Holds only hashes: the device token (SHA-256) and the PIN (bcrypt, like a password).
 */
class TrustedDevice extends Model
{
    protected $table = 'eb_trusted_devices';

    protected $fillable = ['user_id', 'token_hash', 'pin_hash', 'label', 'ip', 'failed_attempts', 'last_used_at', 'expires_at'];

    protected $hidden = ['token_hash', 'pin_hash'];

    protected $casts = [
        'last_used_at'    => 'datetime',
        'expires_at'      => 'datetime',
        'failed_attempts' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Devices still trusted (not past their end date). */
    public function scopeValid(Builder $q): Builder
    {
        return $q->where('expires_at', '>', now());
    }
}
