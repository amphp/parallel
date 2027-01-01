<?php declare(strict_types=1);

namespace Amp\Parallel\Test\Worker;

use Amp\Parallel\Context\ProcessContextFactory;
use Amp\Parallel\Worker\ContextWorkerFactory;
use Amp\Parallel\Worker\Internal\ContextWorker;
use Amp\Parallel\Worker\Worker;

class ProcessWorkerTest extends AbstractWorkerTest
{
    public function testReleasesContextWithoutCycleCollection(): void
    {
        $context = (new ProcessContextFactory())->start(ContextWorkerFactory::SCRIPT_PATH);
        $reference = \WeakReference::create($context);
        $worker = new ContextWorker($context);
        $worker->shutdown();
        unset($worker, $context);

        self::assertNull($reference->get());
    }

    protected function createWorker(?string $autoloadPath = null): Worker
    {
        $factory = new ContextWorkerFactory(
            bootstrapPath: $autoloadPath,
            contextFactory: new ProcessContextFactory(),
        );

        return $factory->create();
    }
}
