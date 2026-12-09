<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\AppSettings;

use Closure;
use CWSPS154\AppSettings\Page\AppSettings;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;

class AppSettingsPlugin implements Plugin
{
    use EvaluatesClosures;

    /**
     * @var bool|Closure|mixed
     */
    protected bool|array $canAccess = true;

    protected bool|array $canAccessAppSectionTab = true;

    public static array $appAdditionalFields = [];

    public function getId(): string
    {
        return AppSettingsServiceProvider::$name;
    }

    public function register(Panel $panel): void
    {
        // Closures, so the settings are read when the panel renders rather than
        // when it is registered at boot (which also runs for artisan commands).
        $panel->pages([
            config('app-settings.settings-page', AppSettings::class),
        ])->brandName(fn () => get_settings('app.app_name') ?? config('app.name'))
            ->darkModeBrandLogo(fn () => static::storageUrl(get_settings('app.app_dark_logo')))
            ->brandLogo(fn () => static::storageUrl(get_settings('app.app_logo')))
            ->favicon(fn () => static::storageUrl(get_settings('app.app_favicon')));
    }

    protected static function storageUrl(?string $path): ?string
    {
        return filled($path) ? asset('storage/'.$path) : null;
    }

    public function boot(Panel $panel): void
    {
        // TODO: Implement boot() method.
    }

    public static function make(): static
    {
        return app(static::class);
    }

    private function setAccess(bool|Closure|string $ability, $arguments, &$property): void
    {
        if ($ability instanceof Closure) {
            $property = $this->evaluate($ability);
        } elseif (is_string($ability) && ! is_null($arguments)) {
            $property = [
                'ability' => $ability,
                'arguments' => $arguments,
            ];
        } else {
            $property = (bool) $ability;
        }
    }

    public function canAccess(bool|Closure|string $ability = true, $arguments = null): static
    {
        $this->setAccess($ability, $arguments, $this->canAccess);

        return $this;
    }

    public function getCanAccess(): array|bool
    {
        return $this->canAccess;
    }

    public function canAccessAppSectionTab(bool|Closure|string $ability = true, $arguments = null): static
    {
        $this->setAccess($ability, $arguments, $this->canAccessAppSectionTab);

        return $this;
    }

    public function getCanAccessAppSectionTab(): array|bool
    {
        return $this->canAccessAppSectionTab;
    }

    public function appAdditionalField(array $additionalFields): static
    {
        self::$appAdditionalFields = $additionalFields;

        return $this;
    }
}
