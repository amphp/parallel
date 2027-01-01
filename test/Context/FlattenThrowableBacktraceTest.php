<?php declare(strict_types=1);

namespace Amp\Parallel\Test\Context;

use PHPUnit\Framework\TestCase;
use function Amp\Parallel\Context\flattenThrowableBacktrace;

class FlattenThrowableBacktraceTest extends TestCase
{
    public function testPreservesArgumentKeys(): void
    {
        $this->iniSet('zend.exception_ignore_args', '0');
        $create = static fn (...$args) => new \Exception();
        $trace = flattenThrowableBacktrace($create(42, enabled: true));

        self::assertSame(['42', 'enabled' => 'true'], $trace[0]['args']);
    }

    public function testIgnoredArgumentsProduceAnEmptyList(): void
    {
        $this->iniSet('zend.exception_ignore_args', '1');
        $create = static fn (...$args) => new \Exception();
        $trace = flattenThrowableBacktrace($create(42));

        self::assertSame([], $trace[0]['args']);
    }
}
