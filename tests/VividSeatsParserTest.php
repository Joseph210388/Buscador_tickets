<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\Parser\VividSeatsParser;

final class VividSeatsParserTest extends TestCase
{
    private VividSeatsParser $parser;

    protected function setUp(): void
    {
        $this->parser = new VividSeatsParser();
    }

    public function testExtractProductionId(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
        $this->assertSame('6204797', $this->parser->extractProductionId($url));
    }

    public function testExtractProductionIdWithQuantity(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797?quantity=3';
        $this->assertSame('6204797', $this->parser->extractProductionId($url));
    }

    public function testExtractProductionIdInvalid(): void
    {
        $this->assertNull($this->parser->extractProductionId('https://www.vividseats.com/hamilton-tickets-invalid'));
    }

    public function testExtractQuantity(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797?quantity=5';
        $this->assertSame(5, $this->parser->extractQuantity($url));
    }

    public function testExtractQuantityNoParam(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
        $this->assertNull($this->parser->extractQuantity($url));
    }

    public function testExtractQuantityInvalid(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797?quantity=0';
        $this->assertNull($this->parser->extractQuantity($url));
    }

    public function testFetchTicketsDemo(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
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
        $this->parser->fetchTickets('https://www.vividseats.com/invalid-url', true);
    }

    public function testStatusNoteDemo(): void
    {
        $url = 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797';
        $this->parser->fetchTickets($url, true);
        $this->assertStringContainsString('demo', strtolower($this->parser->getStatusNote()));
    }
}
