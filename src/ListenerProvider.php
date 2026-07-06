<?php

declare(strict_types=1);

namespace PhpPico\Event;

use Override;
use Psr\EventDispatcher\ListenerProviderInterface;

final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<class-string, list<callable>> */
    protected array $registry = [];

    /**
     * @return iterable<callable>
     *
     * @mago-expect analysis:incompatible-return-type
     */
    #[Override]
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->registry as $eventFqn => $handlers) {
            if ($event instanceof $eventFqn) {
                yield from $handlers;
            }
        }
    }

    /**
     * Listen for an event.
     *
     * @template T
     * @param class-string<T> $event The event class.
     * @param callable(T): void $handler The handler function which is invoked when `$event` occurs.
     *
     * @return void
     */
    public function listen(string $event, callable $handler): void
    {
        $this->registry[$event][] = $handler;

        ksort($this->registry);
    }
}
