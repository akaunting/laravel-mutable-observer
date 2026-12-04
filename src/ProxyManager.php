<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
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
     * Mute the given events of an observer, replacing any events muted before.
     *
     * @param class-string       $class  The observer class
     * @param array<int, string> $events The events to mute, or ['*'] for all of them
     *
     * @throws UnexpectedValueException When the container does not resolve the class to an object
     */
    public function mute(string $class, array $events): void
    {
        if (!$this->isMuted($class)) {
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

        $this->app->instance($class, $this->makeProxy($this->originals[$class], $events));
    }

    /**
     * Unmute every event of an observer. Does nothing if it is not muted.
     *
     * @param class-string $class The observer class
     */
    public function unmute(string $class): void
    {
        if (!$this->isMuted($class)) {
            return;
        }

        if ($this->wasShared[$class]) {
            $this->app->instance($class, $this->originals[$class]);
        } else {
            $this->app->forgetInstance($class);
        }

        unset($this->originals[$class], $this->wasShared[$class]);
    }

    /**
     * Whether any event of the observer is muted.
     *
     * @param class-string $class The observer class
     */
    public function isMuted(string $class): bool
    {
        return array_key_exists($class, $this->originals);
    }

    /**
     * @param array<int, string> $events
     */
    private function makeProxy(object $target, array $events): Proxy
    {
        if ($target instanceof ShouldHandleEventsAfterCommit) {
            return new AfterCommitProxy($target, $events);
        }

        return new Proxy($target, $events);
    }
}
