<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Tests\Fixtures\Models\User;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AfterCommitPropertyObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\UserObserver;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class WithoutEventsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        User::observe(UserObserver::class);
    }

    public function testItMutesEveryEventDuringTheCallback(): void
    {
        UserObserver::withoutEvents(fn () => User::create(['name' => 'Jane']));

        $this->assertSame([], $this->recorder()->calls);
        $this->assertFalse(UserObserver::isMuted());
    }

    public function testItMutesOnlyTheGivenEvents(): void
    {
        UserObserver::withoutEvents(fn () => User::create(['name' => 'Jane']), 'creating');

        $this->assertSame(['UserObserver@created'], $this->recorder()->calls);
    }

    public function testEventsFireAgainAfterTheCallback(): void
    {
        UserObserver::withoutEvents(fn () => User::create(['name' => 'Jane']));

        User::create(['name' => 'John']);

        $this->assertSame([
            'UserObserver@creating',
            'UserObserver@created',
        ], $this->recorder()->calls);
        $this->assertFalse($this->app->isShared(UserObserver::class));
    }

    public function testItReturnsTheCallbackResult(): void
    {
        $user = UserObserver::withoutEvents(fn () => User::create(['name' => 'Jane']));

        $this->assertInstanceOf(User::class, $user);
        $this->assertSame('Jane', $user->name);
    }

    public function testItRestoresTheStateWhenTheCallbackThrows(): void
    {
        try {
            UserObserver::withoutEvents(function (): void {
                throw new RuntimeException('Import failed');
            });
            $this->fail('The exception was swallowed.');
        } catch (RuntimeException $e) {
            $this->assertSame('Import failed', $e->getMessage());
        }

        $this->assertFalse(UserObserver::isMuted());
    }

    public function testItKeepsWhatWasMutedBefore(): void
    {
        UserObserver::mute('updated');

        UserObserver::withoutEvents(fn () => User::create(['name' => 'Jane']), 'created');

        $this->assertTrue(UserObserver::isMuted('updated'));
        $this->assertFalse(UserObserver::isMuted('created'));
    }

    public function testCallsCanBeNested(): void
    {
        UserObserver::withoutEvents(function (): void {
            UserObserver::withoutEvents(function (): void {
                $this->assertTrue(UserObserver::isMuted('creating'));
                $this->assertTrue(UserObserver::isMuted('created'));
            }, 'created');

            $this->assertTrue(UserObserver::isMuted('creating'));
            $this->assertFalse(UserObserver::isMuted('created'));
        }, 'creating');

        $this->assertFalse(UserObserver::isMuted());
    }

    public function testItRestoresTheStateEvenWhenTheCallbackUnmutes(): void
    {
        UserObserver::mute('updated');

        UserObserver::withoutEvents(fn () => UserObserver::unmute());

        $this->assertTrue(UserObserver::isMuted('updated'));
        $this->assertFalse(UserObserver::isMuted('created'));
    }

    public function testAnUnknownEventThrowsBeforeTheCallbackRuns(): void
    {
        $ran = false;

        try {
            UserObserver::withoutEvents(function () use (&$ran): void {
                $ran = true;
            }, 'craeted');
        } catch (InvalidArgumentException) {
        }

        $this->assertFalse($ran);
        $this->assertFalse(UserObserver::isMuted());
    }

    public function testUnmutedEventsOfAnAfterCommitObserverStillWaitForTheCommit(): void
    {
        User::observe(AfterCommitPropertyObserver::class);

        AfterCommitPropertyObserver::withoutEvents(function (): void {
            DB::transaction(function (): void {
                User::create(['name' => 'Jane']);

                $this->assertFalse($this->recorder()->has('AfterCommitPropertyObserver@created'));
            });
        }, 'updated');

        $this->assertTrue($this->recorder()->has('AfterCommitPropertyObserver@created'));
    }
}
