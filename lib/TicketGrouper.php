<?php

declare(strict_types=1);

namespace TicketApp;

final class TicketGrouper
{
    public static function group(array $tickets): array
    {
        $grouped = [];

        foreach ($tickets as $ticket) {
            $sector = trim((string) ($ticket['sector'] ?? 'Sin sector'));
            $row = trim((string) ($ticket['row'] ?? 'Sin fila'));
            $price = trim((string) ($ticket['price'] ?? 'Sin precio'));

            $grouped[$sector][$row][$price][] = $ticket;
        }

        ksort($grouped);

        return $grouped;
    }
}
