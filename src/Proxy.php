<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

use BadMethodCallException;

/**
 * Stands in for an observer while some of its events are muted.
 *
 * Calls to muted events are swallowed; everything else, including property
 * access, is forwarded to the real observer, so Laravel's event dispatcher
 * sees the same `afterCommit` setting it would see on the observer itself.
 */
class Proxy
{
    /**
     * @param object    $target The real observer
     * @param MuteState $state  Which events are muted
     */
    public function __construct(
        private readonly object $target,
        private readonly MuteState $state
    ) {
    }

    /**
     * Forward a call to the observer, unless the event is muted.
     *
     * @param array<int, mixed> $arguments
     *
     * @throws BadMethodCallException
     */
    public function __call(string $name, array $arguments): mixed
    {
        if ($this->state->isMuted($name)) {
            return null;
        }

        if (method_exists($this->target, $name)) {
            return $this->target->$name(...$arguments);
        }

        throw new BadMethodCallException(sprintf(
            'Unknown method [%s@%s]',
            get_class($this->target),
            $name
        ));
    }

    public function __get(string $name): mixed
    {
        return $this->target->$name;
    }

    public function __set(string $name, mixed $value): void
    {
        $this->target->$name = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->target->$name);
    }

    /**
     * The real observer behind this proxy.
     */
    public function getTarget(): object
    {
        return $this->target;
    }

    /**
     * Which events this proxy swallows.
     */
    public function getState(): MuteState
    {
        return $this->state;
    }
}
