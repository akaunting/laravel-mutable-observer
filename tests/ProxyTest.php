<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests;

use Akaunting\MutableObserver\MuteState;
use Akaunting\MutableObserver\Proxy;
use BadMethodCallException;

class ProxyTest extends TestCase
{
    public function testItSwallowsCloakedEvents(): void
    {
        $target = new ProxyTarget();

        $actual = (new Proxy($target, MuteState::none()->mute(['cloaked'])))->cloaked();

        $this->assertNull($actual);
    }

    public function testItPassesUncloakedEventsToTheObserver(): void
    {
        $target = new ProxyTarget();

        $actual = (new Proxy($target, MuteState::none()->mute(['cloaked'])))->uncloaked();

        $this->assertSame('uncloaked', $actual);
    }

    public function testItSwallowsAllEvents(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute(['*']));

        $this->assertNull($proxy->cloaked());
        $this->assertNull($proxy->uncloaked());
    }

    public function testItRaisesAnExceptionForUnknownMethods(): void
    {
        $target = new ProxyTarget();

        $this->expectException(BadMethodCallException::class);

        (new Proxy($target, MuteState::none()->mute(['cloaked'])))->unknown();
    }

    public function testItPassesArgumentsToTargetMethod(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute(['cloaked']));

        $result = $proxy->withArguments('test', 123);

        $this->assertSame('test-123', $result);
    }

    public function testItSwallowsMethodsWithArguments(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute(['withArguments']));

        $result = $proxy->withArguments('test', 123);

        $this->assertNull($result);
    }

    public function testItWorksWithEmptyEventArray(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute([]));

        $this->assertSame('cloaked', $proxy->cloaked());
        $this->assertSame('uncloaked', $proxy->uncloaked());
    }

    public function testItMatchesEventNamesCaseInsensitively(): void
    {
        $proxy = new Proxy(new ProxyTarget(), MuteState::none()->mute(['CLOAKED']));

        $this->assertNull($proxy->cloaked());
        $this->assertNull($proxy->Cloaked());
        $this->assertSame('uncloaked', $proxy->uncloaked());
    }

    public function testItForwardsPropertyReads(): void
    {
        $proxy = new Proxy(new ProxyTarget(), MuteState::none()->mute(['*']));

        $this->assertTrue(isset($proxy->flag));
        $this->assertFalse(isset($proxy->missing));
        $this->assertSame('original', $proxy->flag);
    }

    public function testItForwardsPropertyWrites(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute(['*']));

        $proxy->flag = 'changed';

        $this->assertSame('changed', $target->flag);
    }

    public function testItExposesItsTargetAndState(): void
    {
        $target = new ProxyTarget();
        $proxy = new Proxy($target, MuteState::none()->mute(['cloaked']));

        $this->assertSame($target, $proxy->getTarget());
        $this->assertTrue($proxy->getState()->isMuted('cloaked'));
        $this->assertFalse($proxy->getState()->isMuted('uncloaked'));
    }
}

class ProxyTarget
{
    public string $flag = 'original';

    public function uncloaked(): string
    {
        return 'uncloaked';
    }

    public function cloaked(): string
    {
        return 'cloaked';
    }

    public function withArguments(string $arg1, int $arg2): string
    {
        return $arg1 . '-' . $arg2;
    }
}
