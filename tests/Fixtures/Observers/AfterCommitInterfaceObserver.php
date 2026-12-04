<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class AfterCommitInterfaceObserver extends RecordingObserver implements ShouldHandleEventsAfterCommit
{
}
