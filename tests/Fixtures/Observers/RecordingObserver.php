<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures\Observers;

use Akaunting\MutableObserver\Tests\Fixtures\EventRecorder;
use Akaunting\MutableObserver\Traits\Mutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Base fixture: records every model event it receives.
 *
 * The recorder is constructor-injected on purpose, so every observer built on
 * this class can only be resolved through the container.
 */
abstract class RecordingObserver
{
    use Mutable;

    public function __construct(
        protected EventRecorder $recorder
    ) {
    }

    public function creating(Model $model): void
    {
        $this->recorder->record($this, 'creating');
    }

    public function created(Model $model): void
    {
        $this->recorder->record($this, 'created');
    }

    public function updating(Model $model): void
    {
        $this->recorder->record($this, 'updating');
    }

    public function updated(Model $model): void
    {
        $this->recorder->record($this, 'updated');
    }

    public function deleting(Model $model): void
    {
        $this->recorder->record($this, 'deleting');
    }

    public function deleted(Model $model): void
    {
        $this->recorder->record($this, 'deleted');
    }
}
