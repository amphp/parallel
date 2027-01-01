<?php declare(strict_types=1);

namespace Amp\Parallel\Worker\Internal;

use Amp\Cancellation;
use Amp\DeferredFuture;
use Amp\ForbidCloning;
use Amp\ForbidSerialization;
use Amp\Pipeline\ConcurrentIterator;
use Amp\Sync\Channel;
use Amp\Sync\ChannelException;

/**
 * @template-covariant TReceive
 * @template TSend
 * @implements Channel<TReceive, TSend>
 *
 * @internal
 */
final class JobChannel implements Channel
{
    use ForbidCloning;
    use ForbidSerialization;

    private ?DeferredFuture $onClose = null;
    private bool $closed = false;

    public function __construct(
        private readonly string $id,
        private readonly Channel $channel,
        private readonly ConcurrentIterator $iterator,
    ) {
    }

    public function __destruct()
    {
        $this->close();
    }

    #[\Override]
    public function send(mixed $data): void
    {
        if ($this->closed) {
            throw new ChannelException('Channel has already been closed.');
        }

        $this->channel->send(new JobMessage($this->id, $data));
    }

    #[\Override]
    public function receive(?Cancellation $cancellation = null): mixed
    {
        if (!$this->iterator->continue($cancellation)) {
            $this->close();
            throw new ChannelException('Channel source closed unexpectedly');
        }

        return $this->iterator->getValue();
    }

    #[\Override]
    public function close(): void
    {
        $this->iterator->dispose();

        if (!$this->closed) {
            $this->closed = true;
            $this->onClose?->complete();
        }
    }

    #[\Override]
    public function isClosed(): bool
    {
        return $this->channel->isClosed() || $this->closed;
    }

    #[\Override]
    public function onClose(\Closure $onClose): void
    {
        if (!$this->onClose) {
            $this->onClose = new DeferredFuture();
            if ($this->closed) {
                $this->onClose->complete();
            }
        }

        $this->onClose->getFuture()->finally($onClose);
    }
}
