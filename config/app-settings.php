<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

return [
    'settings-page' => \CWSPS154\AppSettings\Page\AppSettings::class,

    /*
     * Values returned by get_settings() and shown in the settings form until
     * someone saves a value. Use "tab.field" keys, for example:
     *
     * 'app.app_name' => env('APP_NAME'),
     * 'app.support_email' => 'support@example.com',
     */
    'defaults' => [],
];
