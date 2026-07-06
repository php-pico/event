<?php

declare(strict_types=1);

namespace PhpPico\Event\Tests;

use PhpPico\Event\ListenerProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\ListenerProviderInterface;
use stdClass;
use Throwable;

#[CoversClass(ListenerProviderInterface::class)]
#[CoversClass(ListenerProvider::class)]
final class ListenerProviderTest extends TestCase
{
    #[Test]
    public function implement_interface(): void
    {
        $this->assertInstanceOf(ListenerProviderInterface::class, new ListenerProvider());
    }

    #[Test]
    #[DataProvider('dummyEvents')]
    #[DoesNotPerformAssertions]
    public function can_register_events(string $event, int $priority): void
    {
        $handler = fn(object $event) => var_dump($event);

        new ListenerProvider()->listen($event, $handler, $priority);
    }

    public static function dummyEvents(): array
    {
        return [
            [stdClass::class, 10],
            [stdClass::class, 2],
            [stdClass::class, 100],
            [stdClass::class, 1337],
        ];
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public static function listen_for_interface(): void
    {
        $handler = fn(object $event) => var_dump($event);

        new ListenerProvider()->listen(Throwable::class, $handler);
    }
}
