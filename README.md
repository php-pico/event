# php-pico/event

A PSR-14 Event Dispatcher package.

## Installation

```bash
composer require php-pico/event
```

Requires PHP ^8.5.

## Usage

### Registering listeners

```php
use PhpPico\Event\ListenerProvider;

$listenerProvider = new ListenerProvider();

$listenerProvider->listen(UserRegistered::class, function (UserRegistered $event): void {
    // handle the event
});
```

Listeners also receive events for classes implementing the registered interface, or extending the registered class:

```php
$listenerProvider->listen(Throwable::class, function (Throwable $event): void {
    // invoked for any Throwable, including subclasses
});
```

### Dispatching events

```php
use PhpPico\Event\EventDispatcher;

$dispatcher = new EventDispatcher($listenerProvider);

$dispatcher->dispatch(new UserRegistered($user));
```

Listeners are invoked in the order they were registered.

### Stoppable events

Events implementing `Psr\EventDispatcher\StoppableEventInterface` can halt propagation to remaining listeners:

```php
use Psr\EventDispatcher\StoppableEventInterface;

final class UserRegistered implements StoppableEventInterface
{
    private bool $stopped = false;

    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isPropagationStopped(): bool
    {
        return $this->stopped;
    }
}
```

Once `stop()` is called from within a listener, no further listeners are invoked for that dispatch.

Extend `PhpPico\Event\AbstractStoppableEvent` to get this behavior for free:

```php
use PhpPico\Event\AbstractStoppableEvent;

final class UserRegistered extends AbstractStoppableEvent
{
    public function __construct(
        public readonly User $user,
    ) {}
}
```

`AbstractStoppableEvent` already implements `stop()` and `isPropagationStopped()`, so the event class only needs to declare its own data.

## Testing

```bash
composer test
```
