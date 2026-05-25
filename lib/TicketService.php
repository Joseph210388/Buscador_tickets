<?php

declare(strict_types=1);

namespace TicketApp;

use TicketApp\Contract\TicketParserInterface;
use TicketApp\Parser\SeatGeekParser;
use TicketApp\Parser\VividSeatsParser;

final class TicketService
{
    public function process(string $url, bool $useDemo = false, ?int $quantity = null): array
    {
        if (!PlatformDetector::isValidUrl($url)) {
            throw new \InvalidArgumentException('La URL no es valida.');
        }

        $urlUsed = $url;
        $quantityNote = '';

        if ($quantity !== null) {
            $urlUsed = EventUrlHelper::withQuantity($url, $quantity);
            $quantityNote = ' Cantidad en URL: ' . $quantity . '.';
        }

        $platform = PlatformDetector::detect($urlUsed);
        $parser = $this->parserFor($platform);
        $tickets = $parser->fetchTickets($urlUsed, $useDemo);

        $title = $platform === PlatformDetector::VIVID
            ? 'VividSeats — Entradas disponibles'
            : 'SeatGeek — Entradas disponibles';

        return [
            'title' => $title,
            'platform' => $platform,
            'note' => trim($parser->getStatusNote() . $quantityNote),
            'grouped' => TicketGrouper::group($tickets),
            'raw_count' => count($tickets),
            'url_used' => $urlUsed,
        ];
    }

    private function parserFor(string $platform): TicketParserInterface
    {
        return $platform === PlatformDetector::VIVID
            ? new VividSeatsParser()
            : new SeatGeekParser();
    }
}
