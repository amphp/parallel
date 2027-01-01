<?php declare(strict_types=1);

namespace Amp\Parallel\Test\Ipc;

use Amp\CancelledException;
use Amp\DeferredCancellation;
use Amp\Parallel\Ipc\SocketIpcHub;
use Amp\PHPUnit\AsyncTestCase;
use Amp\Socket;
use Amp\Socket\ServerSocket;
use Amp\TimeoutCancellation;
use Revolt\EventLoop;
use function Amp\async;

class SocketIpcHubTest extends AsyncTestCase
{
    private ServerSocket $server;
    private SocketIpcHub $ipcHub;

    public function setUp(): void
    {
        parent::setUp();

        $this->server = Socket\listen('127.0.0.1:0');
        $this->ipcHub = new SocketIpcHub($this->server);
    }

    public function testAcceptAfterCancel(): void
    {
        $key = $this->ipcHub->generateKey();

        $deferredCancellation = new DeferredCancellation();
        EventLoop::delay(0.1, static fn () => $deferredCancellation->cancel());

        try {
            $this->ipcHub->accept($key, $deferredCancellation->getCancellation());
            self::fail('Expecting accept to have been cancelled');
        } catch (CancelledException) {
            // Expected accept to be cancelled.
        }

        $key = $this->ipcHub->generateKey();

        async(function () use ($key): void {
            $client = Socket\connect($this->server->getAddress());
            $client->write($key);
        });

        $client = $this->ipcHub->accept($key, new TimeoutCancellation(1));

        self::assertSame($this->server->getAddress()->toString(), $client->getLocalAddress()->toString());
    }

    public function testCloseWithPendingAccept(): void
    {
        EventLoop::defer($this->ipcHub->close(...));

        $this->expectException(Socket\SocketException::class);
        $this->expectExceptionMessage('closed before');
        $this->ipcHub->accept($this->ipcHub->generateKey());
    }

    public function testCloseAfterServerClosedWithPendingAccept(): void
    {
        EventLoop::defer($this->server->close(...));

        try {
            $this->ipcHub->accept($this->ipcHub->generateKey());
            self::fail('Expected the pending accept to fail');
        } catch (Socket\SocketException $exception) {
            self::assertStringContainsString('closed before', $exception->getMessage());
        }

        $this->ipcHub->close();
    }

    public function testCancelledAcceptAndCloseServer(): void
    {
        $deferredCancellation = new DeferredCancellation();
        $future = async(fn () => $this->ipcHub->accept(
            $this->ipcHub->generateKey(),
            $deferredCancellation->getCancellation(),
        ));

        async(function () use ($deferredCancellation): void {
            $this->server->close();
            $deferredCancellation->cancel();
        });

        $this->expectException(Socket\SocketException::class);
        $this->expectExceptionMessage('closed before');

        $future->await();
    }
}
