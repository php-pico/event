<?php

declare(strict_types=1);

namespace PhpPico\Event\Tests;

use Override;
use PhpPico\Event\EventDispatcher;
use PhpPico\Event\ListenerProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;
use stdClass;
use Throwable;

#[CoversClass(EventDispatcherInterface::class)]
#[CoversClass(EventDispatcher::class)]
final class EventDispatcherTest extends TestCase
{
    #[Test]
    public function can_dispatch_event(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $prop = 'test';
        $value = 'lorem ipsum';

        $testEvent = new stdClass();
        $testEvent->{$prop} = $value;

        $handler = function (stdClass $event) use ($prop, $value) {
            $this->assertObjectHasProperty($prop, $event);
            $this->assertEquals($value, $event->{$prop});
        };

        $dispatcher->listenerProvider->listen($testEvent::class, $handler);
        $dispatcher->dispatch($testEvent);
    }

    #[Test]
    public function dispatch_events_in_prioritized_orders(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $called = null;

        $a = function () use (&$called) {
            $this->assertEquals('b', $called, '$a must be called AFTER $b');
            $called = 'a';
        };

        $b = function () use (&$called) {
            $this->assertNull($called, '$b must be called BEFORE $a');
            $called = 'b';
        };

        $c = function () use (&$called) {
            $this->assertEquals('a', $called, '$c must be called AFTER $a');
            $called = 'c';
        };

        $event = new stdClass();
        $dispatcher->listenerProvider->listen($event::class, $a, 2);
        $dispatcher->listenerProvider->listen($event::class, $b, 1);
        $dispatcher->listenerProvider->listen($event::class, $c, 2);

        $dispatcher->dispatch($event);
    }

    #[Test]
    public function dispatch_events_fires_in_registered_order(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $called = null;

        $a = function () use (&$called) {
            $this->assertNull($called, '$a must be called first');
            $called = 'a';
        };

        $b = function () use (&$called) {
            $this->assertEquals('a', $called, '$b must be called AFTER $a');
            $called = 'b';
        };

        $event = new stdClass();
        $dispatcher->listenerProvider->listen($event::class, $a);
        $dispatcher->listenerProvider->listen($event::class, $b);
        $dispatcher->dispatch($event);
    }

    #[Test]
    public function listen_for_event_interface_dispatch_object_class(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $handler = function (object $event): void {
            $this->assertInstanceOf(Throwable::class, $event, 'Dispatched event must be an instance of \Throwable');
        };

        $dispatcher->listenerProvider->listen(Throwable::class, $handler);
        $dispatcher->dispatch(new \Exception());
    }

    #[Test]
    public function listen_for_parent_event_dispatch_child_class(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $parent = \Exception::class;
        $child = new \RuntimeException();

        $handler = function (object $event) use ($parent, $child): void {
            $this->assertInstanceOf($parent, $child, sprintf('Dispatched event must extend %s', $parent));
            $this->assertInstanceOf(
                $event::class,
                $event,
                sprintf('Dispatched event must be an instance of %s', $event::class),
            );
        };

        $dispatcher->listenerProvider->listen($parent, $handler);
        $dispatcher->dispatch($child);
    }

    #[Test]
    public function listen_for_unrelated_sibling_class_does_not_receive_event(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $handlerWasInvoked = false;
        $handler = function () use (&$handlerWasInvoked): void {
            $handlerWasInvoked = true;
        };

        $a = \RuntimeException::class;
        $b = new \InvalidArgumentException();

        $dispatcher->listenerProvider->listen($a, $handler);
        $dispatcher->dispatch($b);

        $this->assertFalse($handlerWasInvoked, sprintf(
            'Listener for %s must not receive event for unrelated event %s',
            $a,
            $b,
        ));
    }

    #[Test]
    public function event_stops_dispatching_after_being_stopped(): void
    {
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $event = new class implements StoppableEventInterface, \Stringable {
            protected bool $stopped = false;

            public function stop(): void
            {
                $this->stopped = true;
            }

            #[Override]
            public function isPropagationStopped(): bool
            {
                return $this->stopped;
            }

            #[Override]
            public function __toString(): string
            {
                return 'StoppableEvent';
            }
        };

        $lastListenerInvoked = null;
        $a = function (StoppableEventInterface $event) use (&$lastListenerInvoked): void {
            $this->assertFalse($event->isPropagationStopped(), 'In listener $a the $event must not be stopped');
            $lastListenerInvoked = 'a';
        };
        $b = function (StoppableEventInterface $event) use (&$lastListenerInvoked): void {
            $this->assertFalse($event->isPropagationStopped(), 'In listener $b the $event must not be stopped');
            $lastListenerInvoked = 'b';
            assert(method_exists($event, 'stop'));
            $event->stop();
        };
        $c = function () use (&$lastListenerInvoked): void {
            $lastListenerInvoked = 'c';
        };

        $dispatcher->listenerProvider->listen(StoppableEventInterface::class, $a);
        $dispatcher->listenerProvider->listen(StoppableEventInterface::class, $b);
        $dispatcher->listenerProvider->listen(StoppableEventInterface::class, $c);
        $dispatcher->dispatch($event);

        $this->assertTrue(
            $event->isPropagationStopped(),
            'Event propagation must be stopped after dispatch the event to the listeners.',
        );
        $this->assertEquals(
            $lastListenerInvoked,
            'b',
            'The last invoked listener should be $b, because that\'s the listener that stops the event propagation.',
        );
    }
}
