<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\AfterCommitProxy;
use Akaunting\MutableObserver\Proxy;
use Akaunting\MutableObserver\ProxyManager;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AfterCommitInterfaceObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AfterCommitPropertyObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\UserObserver;

class ProxyManagerTest extends TestCase
{
    private function manager(): ProxyManager
    {
        return $this->app->make(ProxyManager::class);
    }

    public function testMuteBindsAProxyForTheObserver(): void
    {
        $this->manager()->mute(UserObserver::class, ['created']);

        $proxy = $this->app->make(UserObserver::class);

        $this->assertInstanceOf(Proxy::class, $proxy);
        $this->assertSame(['created'], $proxy->getState()->getEvents());
    }

    public function testMuteAddsToThePreviouslyMutedEvents(): void
    {
        $this->manager()->mute(UserObserver::class, ['created']);
        $this->manager()->mute(UserObserver::class, ['updated', 'deleted']);

        $this->assertSame(
            ['created', 'updated', 'deleted'],
            $this->app->make(UserObserver::class)->getState()->getEvents()
        );
    }

    public function testMutingNoEventsDoesNotBindAProxy(): void
    {
        $this->manager()->mute(UserObserver::class, []);

        $this->assertFalse($this->manager()->isMuted(UserObserver::class));
        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
    }

    public function testUnmutingNoEventsChangesNothing(): void
    {
        $this->manager()->mute(UserObserver::class, ['created']);
        $this->manager()->unmute(UserObserver::class, []);

        $this->assertTrue($this->manager()->isMuted(UserObserver::class, 'created'));
    }

    public function testUnmutingEventsOfAnObserverThatIsNotMutedDoesNothing(): void
    {
        $this->manager()->unmute(UserObserver::class, ['created']);

        $this->assertFalse($this->manager()->isMuted(UserObserver::class));
        $this->assertFalse($this->app->isShared(UserObserver::class));
    }

    public function testUnmuteAllRestoresEveryObserver(): void
    {
        $this->manager()->mute(UserObserver::class, ['*']);
        $this->manager()->mute(AfterCommitPropertyObserver::class, ['created']);

        $this->manager()->unmuteAll();

        $this->assertFalse($this->manager()->isMuted(UserObserver::class));
        $this->assertFalse($this->manager()->isMuted(AfterCommitPropertyObserver::class));
        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
        $this->assertInstanceOf(AfterCommitPropertyObserver::class, $this->app->make(AfterCommitPropertyObserver::class));
    }

    public function testUnmuteRemovesTheProxy(): void
    {
        $this->manager()->mute(UserObserver::class, ['*']);
        $this->manager()->unmute(UserObserver::class);

        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
    }

    public function testIsMutedReportsTheObserverState(): void
    {
        $this->assertFalse($this->manager()->isMuted(UserObserver::class));

        $this->manager()->mute(UserObserver::class, ['*']);
        $this->assertTrue($this->manager()->isMuted(UserObserver::class));

        $this->manager()->unmute(UserObserver::class);
        $this->assertFalse($this->manager()->isMuted(UserObserver::class));
    }

    public function testAfterCommitInterfaceObserversGetAnAfterCommitProxy(): void
    {
        $this->manager()->mute(AfterCommitInterfaceObserver::class, ['created']);

        $this->assertInstanceOf(AfterCommitProxy::class, $this->app->make(AfterCommitInterfaceObserver::class));
    }

    public function testOtherObserversGetAPlainProxy(): void
    {
        $this->manager()->mute(AfterCommitPropertyObserver::class, ['created']);

        $proxy = $this->app->make(AfterCommitPropertyObserver::class);

        $this->assertNotInstanceOf(AfterCommitProxy::class, $proxy);
        $this->assertTrue($proxy->afterCommit);
    }
}
