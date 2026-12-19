<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IbRate extends Model
{
    protected $table = 'ib_rates';

    protected $fillable = [
        'level_1',
        'level_2',
        'level_3',
        'level_4',
        'level_5',
        'level_6',
        'level_7',
        'level_8',
        'level_9',
        'level_10',
    ];

    protected $attributes = [
        'level_1' => 0.00,
        'level_2' => 0.00,
        'level_3' => 0.00,
        'level_4' => 0.00,
        'level_5' => 0.00,
        'level_6' => 0.00,
        'level_7' => 0.00,
        'level_8' => 0.00,
        'level_9' => 0.00,
        'level_10' => 0.00,
    ];

    protected $casts = [
        'level_1' => 'float',
        'level_2' => 'float',
        'level_3' => 'float',
        'level_4' => 'float',
        'level_5' => 'float',
        'level_6' => 'float',
        'level_7' => 'float',
        'level_8' => 'float',
        'level_9' => 'float',
        'level_10' => 'float',
    ];

    /**
     * Get or create the active IB rates configuration row.
     */
    public static function getActiveSetting(): self
    {
        $setting = static::first();
        if (! $setting) {
            $defaults = [];
            for ($i = 1; $i <= 10; $i++) {
                $defaults["level_{$i}"] = 0.00;
            }
            $setting = static::create($defaults);
        }

        return $setting;
    }

    /**
     * Get all 10 level rates keyed by level (1..10).
     *
     * @return array<int, float>
     */
    public static function getLevelRates(): array
    {
        $setting = static::getActiveSetting();
        $rates = [];
        for ($i = 1; $i <= 10; $i++) {
            $rates[$i] = (float) ($setting->{"level_{$i}"} ?? 0.00);
        }

        return $rates;
    }

    /**
     * Get the single common IB level rate (%) applied across all 10 active IB levels.
     */
    public static function getCommonLevelRate(): float
    {
        $setting = static::getActiveSetting();

        return (float) ($setting->level_1 ?? 0.00);
    }
}
