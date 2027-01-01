<?php declare(strict_types=1);

namespace Amp\Parallel\Test\Worker;

use Amp\Parallel\Worker\Internal\JobChannel;
use Amp\PHPUnit\AsyncTestCase;
use Amp\Pipeline\Queue;
use Amp\Sync\Channel;
use Amp\Sync\ChannelException;
use function Amp\delay;

class JobChannelTest extends AsyncTestCase
{
    public function testCloseNotifiesEarlyAndLateSubscribersOnce(): void
    {
        $channel = new JobChannel('a', $this->createStub(Channel::class), (new Queue())->iterate());
        $calls = [];
        $channel->onClose(static function () use (&$calls): void {
            $calls[] = 'early';
        });

        $channel->close();
        $channel->close();
        $channel->onClose(static function () use (&$calls): void {
            $calls[] = 'late';
        });

        self::assertSame([], $calls);
        delay(0);
        self::assertSame(['early', 'late'], $calls);
    }

    public function testCloseWithoutSubscribers(): void
    {
        $channel = new JobChannel('a', $this->createStub(Channel::class), (new Queue())->iterate());
        $channel->close();
        self::assertTrue($channel->isClosed());

        $channel->onClose($this->createCallback(1));
        delay(0);

        $this->expectException(ChannelException::class);
        $channel->send(42);
    }
}
