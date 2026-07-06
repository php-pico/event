<?php

declare(strict_types=1);

namespace PhpPico\Event\Tests;

use PhpPico\Event\ListenerProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\ListenerProviderInterface;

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
    #[DoesNotPerformAssertions]
    public function can_register_events(): void
    {
        $handler = fn(object $event) => var_dump($event);

        new ListenerProvider()->listen(\stdClass::class, $handler);
    }

    #[Test]
    #[DoesNotPerformAssertions]
    public static function listen_for_interface(): void
    {
        $handler = fn(object $event) => var_dump($event);

        new ListenerProvider()->listen(\Throwable::class, $handler);
    }
}
