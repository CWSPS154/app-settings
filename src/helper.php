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
                // Cache plain arrays: Laravel 13 refuses to unserialize cached models.
                $settings = Cache::remember('app_settings.all', 60 * 60, function () {
                    return AppSettings::query()
                        ->get(['tab', 'key', 'value', 'default'])
                        ->map(fn (AppSettings $setting) => $setting->only(['tab', 'key', 'value', 'default']))
                        ->all();
                });

                foreach ($settings as $setting) {
                    $value = $setting['value'] ?? $setting['default'];

                    if ($value === null) {
                        continue;
                    }

                    data_set($settingsData, $setting['tab'].'.'.$setting['key'], $value);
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

if (! function_exists('set_settings')) {
    /**
     * Save a setting by "tab.field", or several at once:
     * set_settings(['app.app_name' => 'Acme', 'app.support_email' => 'help@acme.test']).
     */
    function set_settings(string|array $key, mixed $value = null): void
    {
        $values = is_array($key) ? $key : [$key => $value];

        foreach ($values as $path => $fieldValue) {
            if (! is_string($path) || ! str_contains($path, '.')) {
                throw new InvalidArgumentException("Setting keys look like \"tab.field\", \"{$path}\" given.");
            }

            [$tab, $field] = explode('.', $path, 2);

            AppSettings::store($tab, $field, $fieldValue);
        }
    }
}
