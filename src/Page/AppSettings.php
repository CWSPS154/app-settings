<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

namespace CWSPS154\AppSettings\Page;

use BackedEnum;
use CWSPS154\AppSettings\AppSettingsPlugin;
use CWSPS154\AppSettings\Settings\Forms\AppForm;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class AppSettings extends Page
{
    public ?array $settings = [];

    public function mount(): void
    {
        $this->form->fill(get_settings());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs(static::getTabs())
                    ->persistTabInQueryString(),
            ])
            ->statePath('settings');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions())
                            ->key('form-actions'),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('app-settings::app-settings.save'))
                ->color('primary')
                ->submit('save'),
        ];
    }

    public static function getTabs(): array
    {
        $sortableClasses = [];

        foreach ([AppForm::class, ...static::getTabClasses()] as $class) {
            if (method_exists($class, 'getTab') && method_exists($class, 'getSortOrder')) {
                $sortableClasses[] = $class;
            }
        }

        usort($sortableClasses, fn (string $a, string $b): int => $a::getSortOrder() <=> $b::getSortOrder());

        return array_map(fn (string $class) => $class::getTab(), $sortableClasses);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $tab => $values) {
            $this->processValues($tab, $values);
        }

        Notification::make()
            ->title(__('app-settings::app-settings.save-success'))
            ->success()
            ->send();
    }

    private function processValues(string $tab, mixed $values, string $prefix = ''): void
    {
        if (! is_array($values)) {
            return;
        }

        foreach ($values as $field => $value) {
            $key = $prefix !== '' ? "{$prefix}.{$field}" : (string) $field;

            if (is_array($value)) {
                $this->processValues($tab, $value, $key);

                continue;
            }

            \CWSPS154\AppSettings\Models\AppSettings::updateOrCreate(
                ['tab' => $tab, 'key' => $key],
                ['value' => $value]
            );
            Cache::forget('settings_data.'.$tab.'.'.$key);
            Cache::forget('settings_data.all');
        }
    }

    public static function getNavigationLabel(): string
    {
        return AppSettingsPlugin::current()?->getNavigationLabel()
            ?? __('app-settings::app-settings.app.settings');
    }

    public function getTitle(): string|Htmlable
    {
        return __('app-settings::app-settings.app.settings');
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return AppSettingsPlugin::current()?->getNavigationIcon()
            ?? 'heroicon-o-cog-8-tooth';
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $plugin = AppSettingsPlugin::current();

        if ($plugin?->hasCustomNavigationGroup()) {
            return $plugin->getNavigationGroup();
        }

        return __('app-settings::app-settings.system');
    }

    public static function getNavigationSort(): ?int
    {
        return AppSettingsPlugin::current()?->getNavigationSort() ?? 100;
    }

    public static function canAccess(): bool
    {
        $access = AppSettingsPlugin::current()?->getCanAccess() ?? false;

        if (is_array($access) && isset($access['ability'], $access['arguments'])) {
            return Gate::allows($access['ability'], $access['arguments']);
        }

        return (bool) $access;
    }

    /**
     * Tab classes in the app's Filament\Settings\Forms namespace.
     *
     * Reads app/Filament/Settings/Forms directly, so a new tab shows up without
     * running "composer dump-autoload". Classes from the Composer classmap are
     * included too, for tabs that live outside app/.
     *
     * @return array<class-string>
     */
    protected static function getTabClasses(): array
    {
        $classes = [];
        $directory = app_path('Filament/Settings/Forms');

        if (File::isDirectory($directory)) {
            foreach (File::allFiles($directory) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $classes[] = app()->getNamespace().'Filament\\Settings\\Forms\\'
                    .str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            }
        }

        $classMapPath = base_path('vendor/composer/autoload_classmap.php');

        if (File::exists($classMapPath)) {
            foreach (array_keys(require $classMapPath) as $class) {
                if (str_contains($class, 'Filament\\Settings\\Forms\\')) {
                    $classes[] = $class;
                }
            }
        }

        return array_values(array_filter(array_unique($classes), 'class_exists'));
    }
}
