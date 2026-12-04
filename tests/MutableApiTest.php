<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Tests\Fixtures\Models\User;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\UserObserver;
use InvalidArgumentException;

/**
 * The trait's API, exercised through real model events.
 */
class MutableApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        User::observe(UserObserver::class);
    }

    public function testMuteIsCumulative(): void
    {
        UserObserver::mute('creating');
        UserObserver::mute('created');

        User::create(['name' => 'Jane']);

        $this->assertSame([], $this->recorder()->calls);
    }

    public function testUnmuteOneEventOfAFullyMutedObserver(): void
    {
        UserObserver::mute();
        UserObserver::unmute('created');

        $user = User::create(['name' => 'Jane']);
        $user->update(['name' => 'John']);

        $this->assertSame(['UserObserver@created'], $this->recorder()->calls);
    }

    public function testUnmuteSomeOfTheMutedEvents(): void
    {
        UserObserver::mute(['creating', 'created']);
        UserObserver::unmute('creating');

        User::create(['name' => 'Jane']);

        $this->assertSame(['UserObserver@creating'], $this->recorder()->calls);
    }

    public function testUnmutingTheLastMutedEventRestoresTheContainer(): void
    {
        UserObserver::mute(['creating', 'created']);
        UserObserver::unmute(['creating', 'created']);

        $this->assertFalse(UserObserver::isMuted());
        $this->assertFalse($this->app->isShared(UserObserver::class));
        $this->assertInstanceOf(UserObserver::class, $this->app->make(UserObserver::class));
    }

    public function testIsMuted(): void
    {
        $this->assertFalse(UserObserver::isMuted());
        $this->assertFalse(UserObserver::isMuted('created'));

        UserObserver::mute('created');

        $this->assertTrue(UserObserver::isMuted());
        $this->assertTrue(UserObserver::isMuted('created'));
        $this->assertFalse(UserObserver::isMuted('updated'));

        UserObserver::mute();
        UserObserver::unmute('updated');

        $this->assertTrue(UserObserver::isMuted('created'));
        $this->assertFalse(UserObserver::isMuted('updated'));
    }

    public function testEventNamesAreCaseInsensitive(): void
    {
        UserObserver::mute('CREATED');

        User::create(['name' => 'Jane']);

        $this->assertSame(['UserObserver@creating'], $this->recorder()->calls);
        $this->assertTrue(UserObserver::isMuted('Created'));
    }

    public function testMutingAnUnknownEventThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('has no [craeted] method');

        UserObserver::mute('craeted');
    }

    public function testUnmutingAnUnknownEventThrows(): void
    {
        UserObserver::mute();

        $this->expectException(InvalidArgumentException::class);

        UserObserver::unmute(['created', 'craeted']);
    }

    public function testAskingAboutAnUnknownEventThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UserObserver::isMuted('craeted');
    }

    public function testAnUnknownEventMutesNothing(): void
    {
        try {
            UserObserver::mute(['created', 'craeted']);
        } catch (InvalidArgumentException) {
        }

        $this->assertFalse(UserObserver::isMuted());
    }
}
