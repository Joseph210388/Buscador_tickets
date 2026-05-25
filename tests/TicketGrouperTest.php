<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\TicketGrouper;

final class TicketGrouperTest extends TestCase
{
    public function testGroupBySectorRowPrice(): void
    {
        $tickets = [
            ['sector' => 'Orchestra', 'row' => 'A', 'price' => '$100.00'],
            ['sector' => 'Orchestra', 'row' => 'A', 'price' => '$100.00'],
            ['sector' => 'Orchestra', 'row' => 'B', 'price' => '$120.00'],
            ['sector' => 'Mezzanine', 'row' => '1', 'price' => '$80.00'],
        ];

        $grouped = TicketGrouper::group($tickets);

        $this->assertArrayHasKey('Orchestra', $grouped);
        $this->assertArrayHasKey('Mezzanine', $grouped);
        $this->assertCount(2, $grouped['Orchestra']['A']['$100.00']);
        $this->assertCount(1, $grouped['Orchestra']['B']['$120.00']);
    }

    public function testGroupEmptyTickets(): void
    {
        $this->assertSame([], TicketGrouper::group([]));
    }

    public function testGroupSingleTicket(): void
    {
        $tickets = [
            ['sector' => 'Orchestra', 'row' => 'A', 'price' => '$100.00'],
        ];

        $grouped = TicketGrouper::group($tickets);

        $this->assertCount(1, $grouped['Orchestra']['A']['$100.00']);
    }
}
