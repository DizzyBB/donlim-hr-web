<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'label',
        'value',
        'is_secret',
        'type',
    ];

    protected $casts = [
        'is_secret' => 'boolean',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return $default;
            }

            $record = Cache::remember("sys_setting:{$key}", 300, fn () => self::where('key', $key)->first());
            if (! $record || $record->value === null || $record->value === '') {
                return $default;
            }

            if ($record->is_secret) {
                try {
                    return Crypt::decryptString($record->value);
                } catch (Throwable) {
                    return $record->value;
                }
            }

            return $record->value;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $group = 'general',
        ?string $label = null,
        bool $isSecret = false,
        string $type = 'string',
    ): void {
        $storedValue = $value;
        if ($isSecret && filled($value)) {
            $storedValue = Crypt::encryptString((string) $value);
        } elseif ($value === '' || $value === null) {
            $storedValue = null;
        } else {
            $storedValue = (string) $value;
        }

        self::updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'label' => $label ?? $key,
                'value' => $storedValue,
                'is_secret' => $isSecret,
                'type' => $type,
            ]
        );

        Cache::forget("sys_setting:{$key}");
    }

    public static function hasSecret(string $key): bool
    {
        return filled(self::getValue($key));
    }
}
