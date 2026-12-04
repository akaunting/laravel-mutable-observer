<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Tests\Fixtures\Models\Post;
use Akaunting\MutableObserver\Tests\Fixtures\Models\User;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AuditObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\PostObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\UserObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

/**
 * End-to-end tests: real models, observers registered through Eloquent,
 * events fired by real database writes.
 */
class EloquentIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        User::observe(UserObserver::class);
    }

    public function testObserverFiresWhenNotMuted(): void
    {
        $user = User::create(['name' => 'Jane']);
        $user->update(['name' => 'John']);
        $user->delete();

        $this->assertSame([
            'UserObserver@creating',
            'UserObserver@created',
            'UserObserver@updating',
            'UserObserver@updated',
            'UserObserver@deleting',
            'UserObserver@deleted',
        ], $this->recorder()->calls);
    }

    public function testMuteSilencesEveryEvent(): void
    {
        UserObserver::mute();

        $user = User::create(['name' => 'Jane']);
        $user->update(['name' => 'John']);
        $user->delete();

        $this->assertSame([], $this->recorder()->calls);
    }

    public function testMuteSilencesOnlyTheGivenEvent(): void
    {
        UserObserver::mute('creating');

        User::create(['name' => 'Jane']);

        $this->assertSame(['UserObserver@created'], $this->recorder()->calls);
    }

    public function testMuteSilencesTheGivenEvents(): void
    {
        UserObserver::mute(['creating', 'updated']);

        $user = User::create(['name' => 'Jane']);
        $user->update(['name' => 'John']);

        $this->assertSame([
            'UserObserver@created',
            'UserObserver@updating',
        ], $this->recorder()->calls);
    }

    public function testUnmuteRestoresEveryEvent(): void
    {
        UserObserver::mute();
        User::create(['name' => 'Jane']);

        UserObserver::unmute();
        User::create(['name' => 'John']);

        $this->assertSame([
            'UserObserver@creating',
            'UserObserver@created',
        ], $this->recorder()->calls);
    }

    public function testMutingOneObserverLeavesOtherObserversOfTheModelAlone(): void
    {
        User::observe(AuditObserver::class);

        UserObserver::mute();
        User::create(['name' => 'Jane']);

        $this->assertSame([
            'AuditObserver@creating',
            'AuditObserver@created',
        ], $this->recorder()->calls);
    }

    public function testObserverRegisteredThroughTheObservedByAttributeCanBeMuted(): void
    {
        if (!class_exists(ObservedBy::class)) {
            $this->markTestSkipped('The #[ObservedBy] attribute was added in Laravel 10.44.');
        }

        PostObserver::mute('created');

        Post::create(['title' => 'Hello']);

        $this->assertSame(['PostObserver@creating'], $this->recorder()->calls);
    }
}
