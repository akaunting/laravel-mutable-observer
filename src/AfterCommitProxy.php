<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Proxy for an observer that implements ShouldHandleEventsAfterCommit.
 *
 * Laravel's event dispatcher checks that interface with `instanceof`, which a
 * plain proxy cannot pass on, so this proxy implements it itself.
 */
final class AfterCommitProxy extends Proxy implements ShouldHandleEventsAfterCommit
{
}
