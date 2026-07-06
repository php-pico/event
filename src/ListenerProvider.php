<?php

declare(strict_types=1);

namespace PhpPico\Event;

use Override;
use Psr\EventDispatcher\ListenerProviderInterface;

final class ListenerProvider implements ListenerProviderInterface
{
    /** @var array<int, array<class-string, list<callable>>> */
    protected array $registry = [];

    /**
     * @return iterable<callable>
     *
     * @mago-expect analysis:incompatible-return-type
     */
    #[Override]
    public function getListenersForEvent(object $event): iterable
    {
        foreach ($this->registry as $listeners) {
            foreach ($listeners as $eventFqn => $handlers) {
                if ($event instanceof $eventFqn) {
                    yield from $handlers;
                }
            }
        }
    }

    /**
     * Listen for an event.
     *
     * @template T
     * @param class-string<T> $event The event class.
     * @param callable(T): void $handler The handler function which is invoked when `$event` occurs.
     * @param int $priority Lower `$priority` handlers gets executed first. If two handlers have the same `$priority` value, the first handler registered will be invoked first.
     *
     * @return void
     */
    public function listen(string $event, callable $handler, int $priority = 10): void
    {
        $this->registry[$priority][$event][] = $handler;

        ksort($this->registry);
    }
}
