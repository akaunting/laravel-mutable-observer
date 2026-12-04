<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Traits;

use Akaunting\MutableObserver\ProxyManager;

/**
 * Adds mute() and unmute() to an observer class.
 */
trait Mutable
{
    /**
     * Mutes every event of the observer.
     */
    public const WILDCARD_EVENT = '*';

    /**
     * Mute the given events of this observer, replacing any events muted before.
     *
     * @param string|array<int, string>|null $events The events to mute, or null for all of them
     */
    public static function mute(string|array|null $events = null): void
    {
        app(ProxyManager::class)->mute(static::class, static::normalizeEvents($events));
    }

    /**
     * Unmute every event of this observer.
     */
    public static function unmute(): void
    {
        app(ProxyManager::class)->unmute(static::class);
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
