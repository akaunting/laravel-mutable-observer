<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * Swaps observers for proxies in the container, and puts them back.
 *
 * Laravel resolves an observer from the container every time one of its events
 * fires, so binding a proxy under the observer's class is enough to intercept
 * its events. The manager remembers what the container held before, so that
 * unmuting leaves the container exactly as it found it.
 */
final class ProxyManager
{
    /**
     * What is muted, for every muted observer class.
     *
     * @var array<class-string, MuteState>
     */
    private array $states = [];

    /**
     * The real observers of the currently muted classes.
     *
     * @var array<class-string, object>
     */
    private array $originals = [];

    /**
     * Whether each muted class was shared (a singleton or an instance) before it was muted.
     *
     * @var array<class-string, bool>
     */
    private array $wasShared = [];

    public function __construct(
        private readonly Container $app
    ) {
    }

    /**
     * Mute the given events of an observer, in addition to those already muted.
     *
     * @param class-string       $class  The observer class
     * @param array<int, string> $events The events to mute, or ['*'] for all of them
     *
     * @throws InvalidArgumentException When the observer has no method for one of the events
     * @throws UnexpectedValueException When the container does not resolve the class to an object
     */
    public function mute(string $class, array $events): void
    {
        $this->assertEventsExist($class, $events);

        if ($events === []) {
            return;
        }

        $this->apply($class, $this->stateOf($class)->mute($events));
    }

    /**
     * Unmute the given events of an observer, or all of them.
     *
     * Once no event is muted any more, the container is restored. Does nothing
     * if the observer is not muted.
     *
     * @param class-string            $class  The observer class
     * @param array<int, string>|null $events The events to unmute, or null for all of them
     *
     * @throws InvalidArgumentException When the observer has no method for one of the events
     */
    public function unmute(string $class, ?array $events = null): void
    {
        if ($events === null) {
            $this->restore($class);

            return;
        }

        $this->assertEventsExist($class, $events);

        if ($events === [] || !$this->isMuted($class)) {
            return;
        }

        $this->apply($class, $this->stateOf($class)->unmute($events));
    }

    /**
     * Unmute every muted observer and restore the container.
     */
    public function unmuteAll(): void
    {
        foreach (array_keys($this->states) as $class) {
            $this->restore($class);
        }
    }

    /**
     * Whether any event of the observer is muted, or whether the given event is.
     *
     * @param class-string $class The observer class
     *
     * @throws InvalidArgumentException When the observer has no method for the event
     */
    public function isMuted(string $class, ?string $event = null): bool
    {
        if ($event === null) {
            return array_key_exists($class, $this->states);
        }

        $this->assertEventsExist($class, [$event]);

        return $this->stateOf($class)->isMuted($event);
    }

    /**
     * Run the callback with the given events muted, then put back what was muted before.
     *
     * @template TReturn
     *
     * @param class-string            $class    The observer class
     * @param callable(): TReturn     $callback
     * @param array<int, string>|null $events   The events to mute, or null for all of them
     *
     * @return TReturn
     *
     * @throws InvalidArgumentException When the observer has no method for one of the events
     */
    public function withoutEvents(string $class, callable $callback, ?array $events = null): mixed
    {
        $events ??= [MuteState::WILDCARD];

        $this->assertEventsExist($class, $events);

        $previous = $this->states[$class] ?? MuteState::none();

        $this->mute($class, $events);

        try {
            return $callback();
        } finally {
            $this->apply($class, $previous);
        }
    }

    /**
     * What is muted for the observer.
     *
     * @param class-string $class The observer class
     */
    public function stateOf(string $class): MuteState
    {
        return $this->states[$class] ?? MuteState::none();
    }

    /**
     * Bind a proxy for the given state, or restore the container if nothing is muted.
     *
     * @param class-string $class
     *
     * @throws UnexpectedValueException When the container does not resolve the class to an object
     */
    private function apply(string $class, MuteState $state): void
    {
        if ($state->isEmpty()) {
            $this->restore($class);

            return;
        }

        if (!array_key_exists($class, $this->originals)) {
            $this->remember($class);
        }

        $this->states[$class] = $state;

        $this->app->instance($class, $this->makeProxy($this->originals[$class], $state));
    }

    /**
     * Resolve the real observer and note how the container held it.
     *
     * @param class-string $class
     *
     * @throws UnexpectedValueException When the container does not resolve the class to an object
     */
    private function remember(string $class): void
    {
        $shared = $this->app->isShared($class);
        $original = $this->app->make($class);

        if (!is_object($original)) {
            throw new UnexpectedValueException(sprintf(
                'The container resolved [%s] to %s, not to an observer object.',
                $class,
                get_debug_type($original)
            ));
        }

        $this->wasShared[$class] = $shared;
        $this->originals[$class] = $original;
    }

    /**
     * Put back what the container held before the observer was muted.
     *
     * @param class-string $class
     */
    private function restore(string $class): void
    {
        if (!array_key_exists($class, $this->originals)) {
            return;
        }

        if ($this->wasShared[$class]) {
            $this->app->instance($class, $this->originals[$class]);
        } else {
            $this->app->forgetInstance($class);
        }

        unset($this->states[$class], $this->originals[$class], $this->wasShared[$class]);
    }

    /**
     * Catch typos: every event must be a method of the observer.
     *
     * @param class-string       $class
     * @param array<int, string> $events
     *
     * @throws InvalidArgumentException
     */
    private function assertEventsExist(string $class, array $events): void
    {
        foreach ($events as $event) {
            if ($event !== MuteState::WILDCARD && !method_exists($class, $event)) {
                throw new InvalidArgumentException(sprintf(
                    'Observer [%s] has no [%s] method, so there is no such event to mute or unmute.',
                    $class,
                    $event
                ));
            }
        }
    }

    private function makeProxy(object $target, MuteState $state): Proxy
    {
        if ($target instanceof ShouldHandleEventsAfterCommit) {
            return new AfterCommitProxy($target, $state);
        }

        return new Proxy($target, $state);
    }
}
