<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'credential_id', 'public_key_pem', 'algorithm', 'sign_count', 'transports', 'last_used_at'])]
class Passkey extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'algorithm' => 'integer',
            'sign_count' => 'integer',
            'transports' => 'array',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * User who owns this biometric credential.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
