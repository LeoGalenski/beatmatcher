<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\DjProfile;
use App\Entity\Event;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    private const NOW = '2026-08-27 12:00:00';

    public function testNewFutureEventIsPubliclyAvailable(): void
    {
        $event = (new Event())
            ->setStartsAt(new \DateTimeImmutable('2026-08-28 12:00:00'));

        self::assertSame(Event::STATUS_AVAILABLE, $event->getStatus());
        self::assertTrue($event->isPubliclyAvailable($this->now()));
        self::assertFalse($event->isOver($this->now()));
    }

    public function testHiddenEventIsNotPubliclyAvailable(): void
    {
        $event = (new Event())
            ->setStartsAt(new \DateTimeImmutable('2026-08-28 12:00:00'))
            ->hide();

        self::assertTrue($event->isHidden());
        self::assertFalse($event->isPubliclyAvailable($this->now()));

        $event->publish();

        self::assertTrue($event->isPubliclyAvailable($this->now()));
    }

    public function testBookedEventIsNotPubliclyAvailable(): void
    {
        $djProfile = new DjProfile();
        $event = (new Event())
            ->setStartsAt(new \DateTimeImmutable('2026-08-28 12:00:00'))
            ->book($djProfile);

        self::assertTrue($event->isBooked());
        self::assertSame($djProfile, $event->getDjProfile());
        self::assertSame(Event::STATUS_BOOKED, $event->getStatus());
        self::assertFalse($event->isPubliclyAvailable($this->now()));
    }

    public function testPastEventIsOverRegardlessOfItsStoredStatus(): void
    {
        $event = (new Event())
            ->setStartsAt(new \DateTimeImmutable('2026-08-26 12:00:00'));

        self::assertSame(Event::STATUS_AVAILABLE, $event->getStatus());
        self::assertTrue($event->isOver($this->now()));
        self::assertFalse($event->isPubliclyAvailable($this->now()));
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }
}
