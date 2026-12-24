<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    /**
     * Retrieve a setting value by key, transparently decrypting if encrypted.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $record = static::query()->where('key', $key)->first();
        } catch (Throwable) {
            return $default;
        }

        if (! $record || $record->value === null || $record->value === '') {
            return $default;
        }

        if ($record->is_encrypted) {
            try {
                return Crypt::decryptString($record->value);
            } catch (DecryptException) {
                return $default;
            }
        }

        return $record->value;
    }

    /**
     * Store or update a setting value, transparently encrypting if requested.
     */
    public static function setValue(string $key, mixed $value, string $group = 'general', bool $isEncrypted = false): self
    {
        $stored = null;

        if ($value !== null && $value !== '') {
            $stringValue = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            $stored = $isEncrypted ? Crypt::encryptString($stringValue) : $stringValue;
        }

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $stored,
                'is_encrypted' => $isEncrypted,
            ]
        );
    }

    /**
     * Convenience helper for checking whether the AI Assistant is enabled.
     */
    public static function aiEnabled(): bool
    {
        $raw = static::getValue('ai_enabled', '1');

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Return a safe masked preview of a secret key (never exposing the full secret).
     */
    public static function maskSecret(?string $secret): ?string
    {
        if ($secret === null || $secret === '') {
            return null;
        }

        $len = strlen($secret);
        if ($len <= 8) {
            return str_repeat('•', 8);
        }

        $prefix = substr($secret, 0, min(7, $len - 4));
        $suffix = substr($secret, -4);

        return $prefix.'••••••••••'.$suffix;
    }
}
