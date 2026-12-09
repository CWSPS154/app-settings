<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\AppSettings\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSettings extends Model
{
    use HasUuids;

    public const APP_SETTINGS = 'app-settings';

    public const VIEW_EDIT_SETTINGS = 'view-edit-settings';

    public const APP_SECTION_SETTINGS = 'app-section-settings';

    protected $fillable = [
        'tab',
        'key',
        'default',
        'value',
    ];

    /**
     * Save a value under a tab. Arrays are stored one row per nested field,
     * with dotted keys, the same way the settings page stores them.
     */
    public static function store(string $tab, string $key, mixed $value): void
    {
        if (is_array($value)) {
            foreach ($value as $field => $nestedValue) {
                static::store($tab, $key.'.'.$field, $nestedValue);
            }

            return;
        }

        static::query()->updateOrCreate(
            ['tab' => $tab, 'key' => $key],
            ['value' => $value]
        );

        Cache::forget('settings_data.all');
    }
}
