<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
    ];

    public static function getValue(
        string $key,
        mixed $default = null
    ): mixed {

        $setting = static::query()
            ->where('key', $key)
            ->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'integer' =>
                (int) $setting->value,

            'float' =>
                (float) $setting->value,

            'boolean' =>
                filter_var(
                    $setting->value,
                    FILTER_VALIDATE_BOOL
                ),

            default =>
                $setting->value,
        };
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $type = 'string',
        string $group = 'general',
        ?string $label = null,
        ?string $description = null,
    ): static {

        return static::updateOrCreate(
            [
                'key' => $key,
            ],
            [
                'value' => (string) $value,
                'type' => $type,
                'group' => $group,
                'label' => $label,
                'description' => $description,
            ]
        );
    }
}