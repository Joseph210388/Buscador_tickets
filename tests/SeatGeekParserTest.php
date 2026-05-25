<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\Parser\SeatGeekParser;

final class SeatGeekParserTest extends TestCase
{
    private SeatGeekParser $parser;

    protected function setUp(): void
    {
        $this->parser = new SeatGeekParser();
    }

    public function testExtractEventId(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $this->assertSame('18119434', $this->parser->extractEventId($url));
    }

    public function testExtractEventIdWithQuantity(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434?quantity=2';
        $this->assertSame('18119434', $this->parser->extractEventId($url));
    }

    public function testExtractEventIdInvalid(): void
    {
        $this->assertNull($this->parser->extractEventId('https://seatgeek.com/invalid-url'));
    }

    public function testExtractQuantity(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434?quantity=4';
        $this->assertSame(4, $this->parser->extractQuantity($url));
    }

    public function testExtractQuantityNoParam(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $this->assertNull($this->parser->extractQuantity($url));
    }

    public function testExtractQuantityZero(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434?quantity=0';
        $this->assertNull($this->parser->extractQuantity($url));
    }

    public function testExtractQuantityNegative(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434?quantity=-5';
        $this->assertNull($this->parser->extractQuantity($url));
    }

    public function testFetchTicketsDemo(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $tickets = $this->parser->fetchTickets($url, true);

        $this->assertNotEmpty($tickets);

        foreach ($tickets as $ticket) {
            $this->assertArrayHasKey('sector', $ticket);
            $this->assertArrayHasKey('row', $ticket);
            $this->assertArrayHasKey('price', $ticket);
        }
    }

    public function testFetchTicketsInvalidUrl(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->parser->fetchTickets('https://seatgeek.com/invalid', true);
    }

    public function testStatusNoteDemo(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $this->parser->fetchTickets($url, true);
        $this->assertStringContainsString('demo', strtolower($this->parser->getStatusNote()));
    }
}
