<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\PlatformDetector;

final class PlatformDetectorTest extends TestCase
{
    public function testDetectSeatGeek(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $this->assertSame('seatgeek', PlatformDetector::detect($url));
    }

    public function testDetectVividSeats(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
        $this->assertSame('vividseats', PlatformDetector::detect($url));
    }

    public function testDetectInvalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PlatformDetector::detect('https://example.com/event');
    }

    public function testDetectSeatGeekSubdomain(): void
    {
        $url = 'https://www.seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $this->assertSame('seatgeek', PlatformDetector::detect($url));
    }

    public function testDetectVividSeatsNoWww(): void
    {
        $url = 'https://vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
        $this->assertSame('vividseats', PlatformDetector::detect($url));
    }

    public function testIsValidUrl(): void
    {
        $this->assertTrue(PlatformDetector::isValidUrl('https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434'));
    }

    public function testIsValidUrlInvalid(): void
    {
        $this->assertFalse(PlatformDetector::isValidUrl('not-a-url'));
    }
}
