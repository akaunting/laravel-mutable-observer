<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures\Observers;

class AfterCommitPropertyObserver extends RecordingObserver
{
    public bool $afterCommit = true;
}
