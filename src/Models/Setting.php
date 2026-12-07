<?php

namespace Paparee\Rakaca\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan Rakaca yang diatur operator dari panel, disimpan sebagai key-value.
 *
 * Tidak ada service atau registry terpisah: pemakai memanggil `get`/`put`/`bool`
 * dengan key miliknya sendiri.
 */
class Setting extends Model
{
    use HasUuids;

    protected $table = 'rakaca_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = static::get($key);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOL);
    }

    public static function whatsappVerificationRequired(): bool
    {
        return static::bool('require_whatsapp_verification');
    }
}
