<?php

/*
 * Copyright CWSPS154. All rights reserved.
 * @auth CWSPS154
 * @link  https://github.com/CWSPS154
 */

declare(strict_types=1);

namespace CWSPS154\AppSettings;

use BackedEnum;
use Closure;
use CWSPS154\AppSettings\Page\AppSettings;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class AppSettingsPlugin implements Plugin
{
    use EvaluatesClosures;

    /**
     * @var bool|Closure|mixed
     */
    protected bool|array $canAccess = true;

    protected bool|array $canAccessAppSectionTab = true;

    public static array $appAdditionalFields = [];

    protected string|UnitEnum|Closure|null $navigationGroup = null;

    protected bool $hasCustomNavigationGroup = false;

    protected string|Closure|null $navigationLabel = null;

    protected string|BackedEnum|Htmlable|Closure|null $navigationIcon = null;

    protected int|Closure|null $navigationSort = null;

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

    /**
     * The plugin registered on the current panel, if any.
     */
    public static function current(): ?static
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel?->hasPlugin(AppSettingsServiceProvider::$name)) {
            return null;
        }

        return $panel->getPlugin(AppSettingsServiceProvider::$name);
    }

    /**
     * Pass null to show the page outside any navigation group.
     */
    public function navigationGroup(string|UnitEnum|Closure|null $group): static
    {
        $this->navigationGroup = $group;
        $this->hasCustomNavigationGroup = true;

        return $this;
    }

    public function hasCustomNavigationGroup(): bool
    {
        return $this->hasCustomNavigationGroup;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->evaluate($this->navigationGroup);
    }

    public function navigationLabel(string|Closure|null $label): static
    {
        $this->navigationLabel = $label;

        return $this;
    }

    public function getNavigationLabel(): ?string
    {
        return $this->evaluate($this->navigationLabel);
    }

    public function navigationIcon(string|BackedEnum|Htmlable|Closure|null $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    public function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return $this->evaluate($this->navigationIcon);
    }

    public function navigationSort(int|Closure|null $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->evaluate($this->navigationSort);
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
