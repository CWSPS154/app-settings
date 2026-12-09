<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

use CWSPS154\AppSettings\Models\AppSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('get_settings')) {
    /**
     * Read a setting by "tab.field" (nested fields use more dots), or every setting.
     *
     * A saved value wins. If nothing is saved, or the saved value is empty, the
     * value from config('app-settings.defaults') is used, then $default.
     */
    function get_settings(?string $key = null, mixed $default = null): mixed
    {
        $settingsData = Arr::undot(config('app-settings.defaults', []));

        if (Schema::hasTable('app_settings')) {
            try {
                $settings = Cache::remember('settings_data.all', 60 * 60, function () {
                    return AppSettings::all();
                });

                foreach ($settings as $setting) {
                    $value = $setting->value ?? $setting->default;

                    if ($value === null) {
                        continue;
                    }

                    data_set($settingsData, $setting->tab.'.'.$setting->key, $value);
                }
            } catch (\Exception $e) {
                return $default;
            }
        }

        if ($key) {
            return data_get($settingsData, $key, $default);
        }

        return $settingsData;
    }
}
