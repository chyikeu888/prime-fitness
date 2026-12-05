<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SheetSyncSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('sheet_sync_settings')) {
                return $default;
            }
            $row = static::where('key', $key)->first();
            return $row !== null && $row->value !== null && $row->value !== '' ? $row->value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );
    }

    public static function getConfig(string $key, mixed $fallback = null): mixed
    {
        $configDefault = config("services.google_sheets.{$key}", $fallback);
        return static::getValue($key, $configDefault);
    }
}
