<?php

declare(strict_types=1);

namespace TicketApp\Contract;

interface TicketParserInterface
{
    /**
     * @return array<int, array{sector: string, row: string, price: string}>
     */
    public function fetchTickets(string $url, bool $useDemo = false): array;

    public function getStatusNote(): string;
}
