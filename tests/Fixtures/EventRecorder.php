<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures;

/**
 * Collects observer calls so tests can assert what fired, and in which order.
 */
class EventRecorder
{
    /**
     * @var list<string>
     */
    public array $calls = [];

    public function record(object $observer, string $event): void
    {
        $this->calls[] = class_basename($observer) . '@' . $event;
    }

    public function has(string $call): bool
    {
        return in_array($call, $this->calls, true);
    }
}
