<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the proxy manager that mutes and unmutes observers.
 */
final class Provider extends ServiceProvider implements DeferrableProvider
{
    #[\Override]
    public function register(): void
    {
        $this->app->singleton(
            ProxyManager::class,
            static fn (Application $app): ProxyManager => new ProxyManager($app)
        );
    }

    /**
     * @return array<int, class-string>
     */
    #[\Override]
    public function provides(): array
    {
        return [ProxyManager::class];
    }
}
