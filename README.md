
# Filament App Settings

![Logo](screenshorts/code-with-sps-154-app-settings.jpg)

This package will help you to build settings panel with custom forms, which supports all Filament forms components.

## Requirements

| Package | PHP | Laravel | Filament |
| --- | --- | --- | --- |
| 2.x | 8.2+ | 11+ | 4 and 5 |
| 1.x | 8.2+ | 10+ | 3 |

Filament 3 projects should stay on `^1.0`.

## Upgrading from 1.x

- Upgrade your application to Filament 4 or 5 first, then run `composer require cwsps154/app-settings:^2.0`.
- Settings tab classes must use the Filament 4 schema components. In your classes under `app/Filament/Settings/Forms`, replace `use Filament\Forms\Components\Tabs\Tab;` with `use Filament\Schemas\Components\Tabs\Tab;`. Layout components such as `Section` and `Grid` also moved to `Filament\Schemas\Components`.
- In Filament 4, a `Section` or `Grid` no longer spans the full width of a tab by default. Add `->columnSpanFull()` to the sections in your own tabs if they look squashed.
- Uploaded logos and the favicon are now always stored on the `public` disk.
- The package no longer ships a Blade view, so you can delete a published `resources/views/vendor/app-settings` folder.

## Installation

Install Using Composer

```shell
composer require cwsps154/app-settings
```
Run

```shell
php artisan app-settings:install
```

## Usage/Examples

Add this into your Filament `PanelProvider` class `panel()`
```php
use CWSPS154\AppSettings\AppSettingsPlugin;

$panel->plugins([AppSettingsPlugin::make()]);
```

You will get some customization on this
```php
use CWSPS154\AppSettings\AppSettingsPlugin;

AppSettingsPlugin::make()
    ->canAccess(function () {
        return true;
    })
    ->canAccessAppSectionTab(function () {
        return true;
    })
    ->appAdditionalField([])
```
### Navigation

By default the page is called "App Settings" and sits in the "System" navigation group. You can change that on the plugin:

```php
AppSettingsPlugin::make()
    ->navigationGroup('Configuration') // or null to show it outside any group
    ->navigationLabel('Site settings')
    ->navigationIcon('heroicon-o-adjustments-horizontal')
    ->navigationSort(5);
```

Each method also accepts a closure, for example `->navigationGroup(fn () => __('Settings'))`.

Here using `canAccess()` method you can prevent the view and edit access to the page and using `appAdditionalField()` method you can add additional sections to the default app tab which will available after you install this plugin.
Also, you can restrict access to the app section using `canAccessAppSectionTab()`

If you are using `cwsps154/users-roles-permissions` plugin you can use like this

```php
use CWSPS154\AppSettings\Models\AppSettings;
use CWSPS154\AppSettings\AppSettingsPlugin;
use CWSPS154\UsersRolesPermissions\UsersRolesPermissionsServiceProvider;

AppSettingsPlugin::make()
    ->canAccess(
        UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE,
        AppSettings::VIEW_EDIT_SETTINGS
    )->canAccessAppSectionTab(
        UsersRolesPermissionsServiceProvider::HAVE_ACCESS_GATE,
        AppSettings::APP_SECTION_SETTINGS
    ),
```

Run this command to set up the plugin

```shell
php artisan filament:assets
```

```shell
php artisan vendor:publish --tag=app-settings-config
```

which contains these settings

```php
return [
    'settings-page' => \CWSPS154\AppSettings\Page\AppSettings::class,

    'defaults' => [],
];
```

### Default values

Add defaults to `config/app-settings.php`, using `tab.field` keys. They are returned by `get_settings()` and shown in the settings form until someone saves a value. A saved value that is cleared again falls back to the default.

```php
'defaults' => [
    'app.app_name' => env('APP_NAME'),
    'app.support_email' => 'support@example.com',
],
```

You can also pass a fallback for a single call: `get_settings('app.support_email', 'help@example.com')`.

You can create a new tab to these settings using `php artisan make:app-settings-tab` command, which will create a class inside `app/Filament/Settings/Forms` folder. The new tab shows up on the settings page straight away.

```php
<?php

namespace App\Filament\Settings\Forms;

use Filament\Schemas\Components\Tabs\Tab;

class Custom
{
    /**
     * @return Tab
     */
    public static function getTab(): Tab
    {
        return Tab::make('custom')
                    ->label(__('Custom'))
                    ->icon('heroicon-o-computer-desktop')
                    ->schema(self::getFields())
                    ->columns()
                    ->statePath('custom')
                    ->visible(true);
    }

    public static function getFields(): array
    {
        return [];
    }

    public static function getSortOrder(): int
    {
        return 10;
    }
}
```

You can customize the tab sections using the `getTab()`. Please note that you should give a unique name to the tab, statePath. Because, we are using custom helper function `get_settings()` to fetch the settings data. So the these names should be unique.

Using `visible(true)` you can individually control each tab.

`get_settings()` accept the 'tab_name.field_name'.

Example : `get_settings('app.app_logo'))`. This will support nested fields like `Repeater`, these values you can access by dot.

### Changing settings from code

Use `set_settings()` to save a value without the settings page, for example in a seeder or a command. It takes the same `tab.field` keys as `get_settings()` and clears the settings cache.

```php
set_settings('app.app_name', 'Acme');

set_settings([
    'app.support_email' => 'help@acme.test',
    'custom.links' => ['https://acme.test', 'https://docs.acme.test'],
]);
```

`getFields()` returns the array of Filament forms component. You can use all available forms component here.

`getSortOrder()` returns the integer value, using this to sort the tabs in the page.

## Screenshots

![App Screenshot](screenshorts/img.png)


## Thanks

Actually this package I was build after using one already existing Filament plugin which is called Filament General Settings. I found some limitations to that packages, So I created this one.
Thanks
