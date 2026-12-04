<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

/**
 * Which events of one observer are muted.
 *
 * Either a list of muted events, or "every event" with a list of exceptions,
 * so that mute() followed by unmute('created') means "all but created".
 * Event names are compared case-insensitively, like PHP method names.
 *
 * Immutable: every change returns a new state.
 */
final class MuteState
{
    public const WILDCARD = '*';

    /**
     * @param bool               $all    Whether every event is muted
     * @param array<int, string> $events The muted events when not all are muted (lower case)
     * @param array<int, string> $except The events left unmuted when all are muted (lower case)
     */
    private function __construct(
        private readonly bool $all,
        private readonly array $events,
        private readonly array $except
    ) {
    }

    /**
     * A state in which nothing is muted.
     */
    public static function none(): self
    {
        return new self(false, [], []);
    }

    /**
     * A state in which every event is muted.
     */
    public static function all(): self
    {
        return new self(true, [], []);
    }

    /**
     * Mute the given events in addition to those already muted.
     *
     * @param array<int, string> $events The events to mute; '*' mutes all of them
     */
    public function mute(array $events): self
    {
        $events = self::normalize($events);

        if (in_array(self::WILDCARD, $events, true)) {
            return self::all();
        }

        if ($this->all) {
            return new self(true, [], array_values(array_diff($this->except, $events)));
        }

        return new self(false, self::unique([...$this->events, ...$events]), []);
    }

    /**
     * Unmute the given events, keeping the others muted.
     *
     * @param array<int, string> $events The events to unmute; '*' unmutes all of them
     */
    public function unmute(array $events): self
    {
        $events = self::normalize($events);

        if (in_array(self::WILDCARD, $events, true)) {
            return self::none();
        }

        if ($this->all) {
            return new self(true, [], self::unique([...$this->except, ...$events]));
        }

        return new self(false, array_values(array_diff($this->events, $events)), []);
    }

    /**
     * Whether calls to the given event are swallowed.
     */
    public function isMuted(string $event): bool
    {
        $event = strtolower($event);

        if ($this->all) {
            return !in_array($event, $this->except, true);
        }

        return in_array($event, $this->events, true);
    }

    /**
     * Whether nothing is muted.
     */
    public function isEmpty(): bool
    {
        return !$this->all && $this->events === [];
    }

    /**
     * Whether every event is muted, apart from the exceptions.
     */
    public function mutesAll(): bool
    {
        return $this->all;
    }

    /**
     * The muted events, when not all events are muted (lower case).
     *
     * @return array<int, string>
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    /**
     * The events left unmuted, when all other events are muted (lower case).
     *
     * @return array<int, string>
     */
    public function getExceptions(): array
    {
        return $this->except;
    }

    /**
     * @param array<int, string> $events
     *
     * @return array<int, string>
     */
    private static function normalize(array $events): array
    {
        return self::unique(array_map(strtolower(...), $events));
    }

    /**
     * @param array<int, string> $events
     *
     * @return array<int, string>
     */
    private static function unique(array $events): array
    {
        return array_values(array_unique($events));
    }
}
