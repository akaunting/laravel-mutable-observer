<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Traits;

use Akaunting\MutableObserver\ProxyManager;

/**
 * Lets an observer's events be muted and unmuted.
 *
 * Event names are the observer's method names (created, updating, ...), and
 * are matched case-insensitively. Naming an event the observer has no method
 * for throws an InvalidArgumentException, to catch typos.
 */
trait Mutable
{
    /**
     * Mutes every event of the observer.
     */
    public const WILDCARD_EVENT = '*';

    /**
     * Mute the given events of this observer, in addition to those already muted.
     *
     * @param string|array<int, string>|null $events The events to mute, or null for all of them
     */
    public static function mute(string|array|null $events = null): void
    {
        app(ProxyManager::class)->mute(static::class, static::normalizeEvents($events));
    }

    /**
     * Unmute the given events of this observer, or all of them.
     *
     * @param string|array<int, string>|null $events The events to unmute, or null for all of them
     */
    public static function unmute(string|array|null $events = null): void
    {
        app(ProxyManager::class)->unmute(
            static::class,
            $events === null ? null : static::normalizeEvents($events)
        );
    }

    /**
     * Whether any event of this observer is muted, or whether the given event is.
     */
    public static function isMuted(?string $event = null): bool
    {
        return app(ProxyManager::class)->isMuted(static::class, $event);
    }

    /**
     * Run the callback with the given events muted, then put back what was muted before,
     * even when the callback throws.
     *
     * @template TReturn
     *
     * @param callable(): TReturn            $callback
     * @param string|array<int, string>|null $events   The events to mute, or null for all of them
     *
     * @return TReturn
     */
    public static function withoutEvents(callable $callback, string|array|null $events = null): mixed
    {
        return app(ProxyManager::class)->withoutEvents(
            static::class,
            $callback,
            $events === null ? null : static::normalizeEvents($events)
        );
    }

    /**
     * @param string|array<int, string>|null $events
     *
     * @return array<int, string>
     */
    protected static function normalizeEvents(string|array|null $events): array
    {
        if ($events === null) {
            return [self::WILDCARD_EVENT];
        }

        return array_values((array) $events);
    }
}
