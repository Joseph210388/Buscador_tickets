<?php

declare(strict_types=1);

namespace TicketApp\Parser;

use TicketApp\Contract\TicketParserInterface;
use TicketApp\HttpClient;
use TicketApp\Support\AppPaths;
use TicketApp\Support\ConfigLoader;

final class SeatGeekParser implements TicketParserInterface
{
    private string $statusNote = '';

    public function getStatusNote(): string
    {
        return $this->statusNote;
    }

    public function extractEventId(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';

        if (preg_match('#/(\d+)/?$#', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    public function extractQuantity(string $url): ?int
    {
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        $qty = $query['quantity'] ?? $query['qty'] ?? null;

        if ($qty === null || $qty === '') {
            return null;
        }

        $qty = (int) $qty;

        return $qty > 0 ? $qty : null;
    }

    public function fetchTickets(string $url, bool $useDemo = false): array
    {
        $eventId = $this->extractEventId($url);
        $quantity = $this->extractQuantity($url);

        if ($eventId === null) {
            throw new \InvalidArgumentException('No se encontro el ID del evento en la URL de SeatGeek.');
        }

        if ($useDemo) {
            $this->statusNote = 'Modo demo: datos locales.';

            return $this->loadFixture();
        }

        $apiResult = $this->tryApi($eventId);

        if ($apiResult['tickets'] !== []) {
            $this->statusNote = $apiResult['note'];

            return $apiResult['tickets'];
        }

        if ($apiResult['note'] !== '') {
            $this->statusNote = $apiResult['note'];

            if (str_contains($apiResult['note'], 'API conectada')) {
                return $this->loadFixture();
            }
        }

        $html = HttpClient::get($url);

        if ($html === false) {
            $this->statusNote .= ' Mostrando datos locales.';

            return $this->loadFixture();
        }

        if ($this->isBlockedPage($html)) {
            if ($quantity !== null) {
                $this->statusNote .= ' Cantidad en URL: ' . $quantity . '.';
            }
            $this->statusNote .= ' Web bloqueada. Datos locales.';

            return $this->loadFixture();
        }

        $fromNext = $this->parseNextData($html);

        if ($fromNext !== []) {
            $this->statusNote .= ' Datos extraidos de __NEXT_DATA__.';

            return $fromNext;
        }

        $fromJson = $this->parseListingJson($html);

        if ($fromJson !== []) {
            $this->statusNote .= ' Datos extraidos del JSON de la pagina.';

            return $fromJson;
        }

        $this->statusNote .= ' Datos locales.';

        return $this->loadFixture();
    }

    /** @return array{tickets: array<int, array{sector: string, row: string, price: string}>, note: string} */
    private function tryApi(string $eventId): array
    {
        $config = ConfigLoader::load();
        $clientId = trim((string) ($config['seatgeek_client_id'] ?? ''));

        if ($clientId === '') {
            return ['tickets' => [], 'note' => ''];
        }

        $eventNote = $this->fetchEventSummary($eventId, $clientId);

        return [
            'tickets' => [],
            'note' => $eventNote . ' API sin listado detallado; tabla local.',
        ];
    }

    private function fetchEventSummary(string $eventId, string $clientId): string
    {
        $url = 'https://api.seatgeek.com/2/events/'
            . urlencode($eventId)
            . '?client_id='
            . urlencode($clientId);

        $response = HttpClient::request($url);
        $data = json_decode($response['body'], true);

        if (!$response['ok']) {
            $message = is_array($data) ? (string) ($data['message'] ?? '') : '';

            if (str_contains(strtolower($message), 'invalid client')) {
                return 'Client ID incorrecto en config.php (SeatGeek Develop).';
            }

            if ($message !== '') {
                return 'API SeatGeek: ' . $message;
            }

            return 'No se pudo conectar a la API de SeatGeek (HTTP ' . $response['status'] . ').';
        }

        $event = $data;

        if (!is_array($event) || empty($event['title'])) {
            return 'API SeatGeek: respuesta inesperada.';
        }

        $title = (string) $event['title'];
        $venue = (string) ($event['venue']['name'] ?? 'Venue N/D');
        $date = (string) ($event['datetime_local'] ?? '');
        $extra = '';
        $stats = $event['stats'] ?? [];

        if (is_array($stats) && $stats !== []) {
            $low = $stats['lowest_price'] ?? null;
            $high = $stats['highest_price'] ?? null;
            $count = $stats['listing_count'] ?? null;

            if ($low !== null || $high !== null) {
                $extra = sprintf(
                    ' Rango API: $%s - $%s (%s listados).',
                    $low ?? '?',
                    $high ?? '?',
                    $count ?? '?'
                );
            }
        }

        return sprintf(
            'API conectada — Evento: %s @ %s (%s).%s',
            $title,
            $venue,
            $date,
            $extra
        );
    }

    private function isBlockedPage(string $html): bool
    {
        return str_contains($html, 'Please enable JS')
            || str_contains($html, 'captcha-delivery');
    }

    private function parseNextData(string $html): array
    {
        if (!preg_match('#<script id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $html, $m)) {
            return [];
        }

        $data = json_decode($m[1], true);

        if (!is_array($data)) {
            return [];
        }

        return $this->findListingsInArray($data);
    }

    private function parseListingJson(string $html): array
    {
        $tickets = [];

        if (preg_match_all(
            '#"section"\s*:\s*"([^"]+)"\s*,\s*"row"\s*:\s*"?([^",}]*)"?#',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            foreach ($matches as $m) {
                $tickets[] = [
                    'sector' => $m[1],
                    'row' => $m[2] !== '' ? $m[2] : 'General',
                    'price' => '$0.00',
                ];
            }
        }

        return $tickets;
    }

    private function findListingsInArray(array $data): array
    {
        $tickets = [];
        $json = json_encode($data);

        if ($json === false) {
            return [];
        }

        if (preg_match_all(
            '#"section"\s*:\s*"([^"]+)"\s*,\s*"row"\s*:\s*"?([^",}]*)"?#',
            $json,
            $matches,
            PREG_SET_ORDER
        )) {
            foreach ($matches as $m) {
                $tickets[] = [
                    'sector' => $m[1],
                    'row' => $m[2] !== '' ? $m[2] : 'General',
                    'price' => 'Ver web',
                ];
            }
        }

        return $tickets;
    }

    private function loadFixture(): array
    {
        $path = AppPaths::dataFile('seatgeek-sample.json');

        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }
}
