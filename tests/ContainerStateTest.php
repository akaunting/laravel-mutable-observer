<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Proxy;
use Akaunting\MutableObserver\Tests\Fixtures\EventRecorder;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\UserObserver;
use UnexpectedValueException;

/**
 * Muting and unmuting must leave the container exactly as it was found.
 */
class ContainerStateTest extends TestCase
{
    public function testObserverWithConstructorDependenciesCanBeMuted(): void
    {
        UserObserver::mute();

        $this->assertInstanceOf(Proxy::class, $this->app->make(UserObserver::class));
    }

    public function testUnmuteWithoutMuteChangesNothing(): void
    {
        UserObserver::unmute();

        $this->assertFalse($this->app->isShared(UserObserver::class));
        $this->assertNotSame(
            $this->app->make(UserObserver::class),
            $this->app->make(UserObserver::class)
        );
    }

    public function testUnmuteDoesNotTurnTheObserverIntoASingleton(): void
    {
        UserObserver::mute();
        UserObserver::unmute();

        $this->assertFalse($this->app->isShared(UserObserver::class));
        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
    }

    public function testUnmuteRestoresTheSameSingletonInstance(): void
    {
        $this->app->singleton(UserObserver::class);
        $original = $this->app->make(UserObserver::class);

        UserObserver::mute();
        UserObserver::unmute();

        $this->assertSame($original, $this->app->make(UserObserver::class));
    }

    public function testUnmuteRestoresACustomBinding(): void
    {
        $resolutions = 0;

        $this->app->bind(UserObserver::class, function ($app) use (&$resolutions) {
            $resolutions++;

            return new UserObserver($app->make(EventRecorder::class));
        });

        UserObserver::mute();
        UserObserver::unmute();

        $before = $resolutions;
        $this->app->make(UserObserver::class);

        $this->assertSame($before + 1, $resolutions);
    }

    public function testMutingTwiceDoesNotWrapAProxyInAProxy(): void
    {
        UserObserver::mute('creating');
        UserObserver::mute('created');

        $proxy = $this->app->make(UserObserver::class);

        $this->assertInstanceOf(Proxy::class, $proxy);
        $this->assertInstanceOf(UserObserver::class, $proxy->getTarget());

        UserObserver::unmute();

        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
    }

    public function testMutingFailsClearlyWhenTheContainerDoesNotResolveAnObject(): void
    {
        $this->app->bind(UserObserver::class, fn () => 'not an observer');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('resolved [' . UserObserver::class . '] to string');

        UserObserver::mute();
    }
}
