<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

use CWSPS154\AppSettings\Models\AppSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('get_settings')) {
    function get_settings($key = null)
    {
        $settingsData = [];

        if (Schema::hasTable('app_settings')) {
            try {
                // Cache plain arrays: Laravel 13 refuses to unserialize cached models.
                $settings = Cache::remember('app_settings.all', 60 * 60, function () {
                    return AppSettings::query()
                        ->get(['tab', 'key', 'value', 'default'])
                        ->map(fn (AppSettings $setting) => $setting->only(['tab', 'key', 'value', 'default']))
                        ->all();
                });

                foreach ($settings as $setting) {
                    $value = $setting['value'] ?? $setting['default'];

                    $keys = explode('.', $setting['key']);
                    $current = &$settingsData[$setting['tab']];
                    foreach ($keys as $k) {
                        if (! isset($current[$k])) {
                            $current[$k] = [];
                        }
                        $current = &$current[$k];
                    }
                    $current = $value;
                }
            } catch (\Exception $e) {
                return null;
            }
        }
        if ($key) {
            return data_get($settingsData, $key);
        }

        return $settingsData;
    }
}
