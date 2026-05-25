<?php

declare(strict_types=1);

namespace TicketApp\Tests;

use PHPUnit\Framework\TestCase;
use TicketApp\Support\EventBannerPresenter;

final class EventBannerPresenterTest extends TestCase
{
    public function testParsesSeatGeekNote(): void
    {
        $note = 'API conectada — Evento: Aladdin @ New Amsterdam Theatre (2026-06-15T20:00:00).';

        $banner = EventBannerPresenter::fromNote($note, 'seatgeek');

        $this->assertSame('Aladdin', $banner['title']);
        $this->assertSame('New Amsterdam Theatre - 15 jun 2026, 20:00', $banner['subtitle']);
    }

    public function testParsesVividSlugLabel(): void
    {
        $note = 'Produccion identificada — Hamilton Tickets New York Richard Rodgers Theatre New York 6 23 2026 (ID 6204797).';

        $banner = EventBannerPresenter::fromNote($note, 'vividseats');

        $this->assertSame('Hamilton', $banner['title']);
        $this->assertSame(
            'New York Richard Rodgers Theatre New York - 23 jun 2026',
            $banner['subtitle']
        );
    }
}
