<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = [
        'name',
        'token_hash',
        'is_active',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Generate and store a new API token, returning [model, plainTextToken].
     */
    public static function issue(string $name, ?\DateTimeInterface $expiresAt = null): array
    {
        $plainText = 'spdk_' . Str::random(48);

        $record = static::create([
            'name' => $name,
            'token_hash' => hash('sha256', $plainText),
            'is_active' => true,
            'expires_at' => $expiresAt,
        ]);

        return [$record, $plainText];
    }

    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }
}
