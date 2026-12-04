<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\Tests\Fixtures\Models\User;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AfterCommitInterfaceObserver;
use Akaunting\MutableObserver\Tests\Fixtures\Observers\AfterCommitPropertyObserver;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * An observer that handles events after commit must keep doing so while some
 * of its events are muted: muting one event must not change when the others run.
 */
class AfterCommitTest extends TestCase
{
    /**
     * @return array<string, array{class-string}>
     */
    public static function afterCommitObservers(): array
    {
        return [
            'afterCommit property' => [AfterCommitPropertyObserver::class],
            'ShouldHandleEventsAfterCommit interface' => [AfterCommitInterfaceObserver::class],
        ];
    }

    /**
     * @param class-string<AfterCommitPropertyObserver|AfterCommitInterfaceObserver> $observer
     */
    #[DataProvider('afterCommitObservers')]
    public function testUnmutedEventsStillWaitForTheCommit(string $observer): void
    {
        User::observe($observer);
        $observer::mute('updated');

        $name = class_basename($observer);

        DB::transaction(function () use ($name): void {
            User::create(['name' => 'Jane']);

            $this->assertFalse(
                $this->recorder()->has($name . '@created'),
                'The created event ran before the transaction was committed.'
            );
        });

        $this->assertTrue($this->recorder()->has($name . '@created'));
    }

    /**
     * @param class-string<AfterCommitPropertyObserver|AfterCommitInterfaceObserver> $observer
     */
    #[DataProvider('afterCommitObservers')]
    public function testUnmutedEventsDoNotRunWhenTheTransactionRollsBack(string $observer): void
    {
        User::observe($observer);
        $observer::mute('updated');

        DB::beginTransaction();
        User::create(['name' => 'Jane']);
        DB::rollBack();

        $this->assertFalse($this->recorder()->has(class_basename($observer) . '@created'));
    }

    /**
     * @param class-string<AfterCommitPropertyObserver|AfterCommitInterfaceObserver> $observer
     */
    #[DataProvider('afterCommitObservers')]
    public function testMutedEventsNeverRun(string $observer): void
    {
        User::observe($observer);
        $observer::mute('created');

        DB::transaction(fn () => User::create(['name' => 'Jane']));

        $this->assertFalse($this->recorder()->has(class_basename($observer) . '@created'));
    }
}
