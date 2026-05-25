<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\TicketService;

final class TicketServiceQuantityTest extends TestCase
{
    public function testDemoUsesQuantityInUrlButSameFixtureCount(): void
    {
        $url = 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434';
        $service = new TicketService();

        $one = $service->process($url, true, 1);
        $four = $service->process($url, true, 4);

        $this->assertStringContainsString('quantity=1', $one['url_used']);
        $this->assertStringContainsString('quantity=4', $four['url_used']);
        $this->assertSame($one['raw_count'], $four['raw_count']);
    }
}
