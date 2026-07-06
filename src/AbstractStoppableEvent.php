<?php

declare(strict_types=1);

namespace PhpPico\Event;

use Override;
use Psr\EventDispatcher\StoppableEventInterface;

abstract class AbstractStoppableEvent implements StoppableEventInterface
{
    protected bool $stopped = false;

    /**
     * Stop the event, preventing it from propagating to other event listeners.
     *
     * @return void
     */
    public function stop(): void
    {
        $this->stopped = true;
    }

    #[Override]
    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
