<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Provider;
use Akaunting\MutableObserver\ProxyManager;

class ProviderTest extends TestCase
{
    public function testProviderRegistersProxyManagerAsSingleton(): void
    {
        $this->assertInstanceOf(ProxyManager::class, $this->app->make(ProxyManager::class));
        $this->assertSame($this->app->make(ProxyManager::class), $this->app->make(ProxyManager::class));
    }

    public function testProviderIsDeferredUntilTheManagerIsNeeded(): void
    {
        $provider = new Provider($this->app);

        $this->assertTrue($provider->isDeferred());
        $this->assertSame([ProxyManager::class], $provider->provides());
    }
}
