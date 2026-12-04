<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\MuteState;
use PHPUnit\Framework\TestCase;

class MuteStateTest extends TestCase
{
    public function testNoneMutesNothing(): void
    {
        $state = MuteState::none();

        $this->assertTrue($state->isEmpty());
        $this->assertFalse($state->mutesAll());
        $this->assertFalse($state->isMuted('created'));
    }

    public function testAllMutesEverything(): void
    {
        $state = MuteState::all();

        $this->assertFalse($state->isEmpty());
        $this->assertTrue($state->mutesAll());
        $this->assertTrue($state->isMuted('created'));
        $this->assertTrue($state->isMuted('anything'));
    }

    public function testMuteAddsEvents(): void
    {
        $state = MuteState::none()->mute(['created'])->mute(['updated']);

        $this->assertSame(['created', 'updated'], $state->getEvents());
        $this->assertTrue($state->isMuted('created'));
        $this->assertTrue($state->isMuted('updated'));
        $this->assertFalse($state->isMuted('deleted'));
    }

    public function testMuteIgnoresDuplicates(): void
    {
        $state = MuteState::none()->mute(['created', 'created'])->mute(['Created']);

        $this->assertSame(['created'], $state->getEvents());
    }

    public function testMuteWithTheWildcardMutesEverythingAndDropsExceptions(): void
    {
        $state = MuteState::all()->unmute(['created'])->mute(['*']);

        $this->assertTrue($state->mutesAll());
        $this->assertSame([], $state->getExceptions());
        $this->assertTrue($state->isMuted('created'));
    }

    public function testMuteWhileAllAreMutedRemovesTheException(): void
    {
        $state = MuteState::all()->unmute(['created', 'updated'])->mute(['created']);

        $this->assertSame(['updated'], $state->getExceptions());
        $this->assertTrue($state->isMuted('created'));
        $this->assertFalse($state->isMuted('updated'));
    }

    public function testUnmuteRemovesEvents(): void
    {
        $state = MuteState::none()->mute(['created', 'updated'])->unmute(['created']);

        $this->assertSame(['updated'], $state->getEvents());
        $this->assertFalse($state->isMuted('created'));
        $this->assertTrue($state->isMuted('updated'));
    }

    public function testUnmutingTheLastEventLeavesNothingMuted(): void
    {
        $state = MuteState::none()->mute(['created'])->unmute(['created']);

        $this->assertTrue($state->isEmpty());
    }

    public function testUnmuteWhileAllAreMutedAddsAnException(): void
    {
        $state = MuteState::all()->unmute(['created']);

        $this->assertTrue($state->mutesAll());
        $this->assertFalse($state->isEmpty());
        $this->assertSame(['created'], $state->getExceptions());
        $this->assertFalse($state->isMuted('created'));
        $this->assertTrue($state->isMuted('updated'));
    }

    public function testUnmuteWithTheWildcardUnmutesEverything(): void
    {
        $state = MuteState::none()->mute(['created'])->unmute(['*']);

        $this->assertTrue($state->isEmpty());
    }

    public function testEventNamesAreCaseInsensitive(): void
    {
        $state = MuteState::none()->mute(['forceDeleted']);

        $this->assertSame(['forcedeleted'], $state->getEvents());
        $this->assertTrue($state->isMuted('forceDeleted'));
        $this->assertTrue($state->isMuted('FORCEDELETED'));

        $this->assertTrue($state->unmute(['ForceDeleted'])->isEmpty());
    }

    public function testStatesAreImmutable(): void
    {
        $state = MuteState::none();

        $state->mute(['created']);

        $this->assertTrue($state->isEmpty());
    }
}
