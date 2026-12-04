<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AttendanceSetting extends Model
{
    protected $table = 'attendance_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function weekendOff(): bool
    {
        try {
            if (! Schema::hasTable('attendance_settings')) {
                return true;
            }

            $setting = static::where('key', 'weekend_off')->first();

            return $setting ? ($setting->value === '1' || $setting->value === 'true') : true;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function setWeekendOff(bool $enabled): void
    {
        static::updateOrCreate(
            ['key' => 'weekend_off'],
            ['value' => $enabled ? '1' : '0']
        );
    }
}
