<?php

declare(strict_types=1);

namespace TicketApp\Parser;

use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use TicketApp\Contract\TicketParserInterface;
use TicketApp\HttpClient;
use TicketApp\Support\AppPaths;
use TicketApp\Support\ConfigLoader;

final class VividSeatsParser implements TicketParserInterface
{
    private string $statusNote = '';

    public function getStatusNote(): string
    {
        return $this->statusNote;
    }

    public function extractProductionId(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';

        if (preg_match('#/production/(\d+)#', $path, $m)) {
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
        $productionId = $this->extractProductionId($url);

        if ($productionId === null) {
            throw new \InvalidArgumentException('No se encontro el ID de produccion en la URL de VividSeats.');
        }

        if ($useDemo) {
            $this->statusNote = 'Modo demo: datos locales.';

            return $this->loadFixture();
        }

        $apiResult = $this->tryApi($productionId, $url);

        if ($apiResult['tickets'] !== []) {
            $this->statusNote = $apiResult['note'];

            return $apiResult['tickets'];
        }

        if ($apiResult['note'] !== '') {
            $this->statusNote = $apiResult['note'];

            if (str_contains($apiResult['note'], 'Produccion identificada')) {
                return $this->loadFixture();
            }
        }

        $html = HttpClient::get($url);

        if ($html === false) {
            $this->statusNote .= ' No se pudo leer la web. Datos locales.';

            return $this->loadFixture();
        }

        if ($this->isBlockedPage($html)) {
            $this->statusNote .= ' Acceso bloqueado. Datos locales.';

            return $this->loadFixture();
        }

        $fromJson = $this->parseEmbeddedJson($html);

        if ($fromJson !== []) {
            $this->statusNote .= ' Datos extraidos del JSON de la pagina.';

            return $fromJson;
        }

        $fromDom = $this->parseHtmlListings($html);

        if ($fromDom !== []) {
            $this->statusNote .= ' Datos extraidos del HTML.';

            return $fromDom;
        }

        $this->statusNote .= ' Datos locales.';

        return $this->loadFixture();
    }

    /** @return array{tickets: array<int, array{sector: string, row: string, price: string}>, note: string} */
    private function tryApi(string $productionId, string $url): array
    {
        $config = ConfigLoader::load();
        $apiKey = trim((string) ($config['vividseats_api_key'] ?? ''));
        $partnerId = trim((string) ($config['vividseats_partner_id'] ?? ''));

        $summary = $this->buildProductionSummary($productionId, $url);

        if ($apiKey !== '') {
            $liveTickets = $this->tryPartnerFeed($productionId, $apiKey, $partnerId);

            if ($liveTickets !== []) {
                return [
                    'tickets' => $liveTickets,
                    'note' => $summary . ' Listados via API partner.',
                ];
            }

            return [
                'tickets' => [],
                'note' => $summary . ' Sin listados en API partner.',
            ];
        }

        return [
            'tickets' => [],
            'note' => $summary . ' Sin API pública; tabla local.',
        ];
    }

    private function buildProductionSummary(string $productionId, string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $slug = '';

        if (preg_match('#/([^/]+)/production/\d+#', $path, $m)) {
            $slug = ucwords(str_replace('-', ' ', $m[1]));
        }

        $eventLabel = $slug !== '' ? $slug : 'Evento VividSeats';

        return sprintf(
            'Produccion identificada — %s (ID %s).',
            $eventLabel,
            $productionId
        );
    }

    private function tryPartnerFeed(string $productionId, string $apiKey, string $partnerId): array
    {
        $query = http_build_query([
            'productionId' => $productionId,
            'apiKey' => $apiKey,
            'partnerId' => $partnerId,
        ]);

        $endpoint = 'https://www.vividseats.com/hermes/api/v1/listings?' . $query;
        $response = HttpClient::request($endpoint);

        if (!$response['ok']) {
            return [];
        }

        $data = json_decode($response['body'], true);

        if (!is_array($data)) {
            return [];
        }

        $offers = $data['items']['offers'] ?? $data['listings'] ?? $data['offers'] ?? null;

        if (!is_array($offers) || $offers === []) {
            return [];
        }

        $tickets = [];

        foreach ($offers as $offer) {
            $tickets[] = [
                'sector' => (string) ($offer['section'] ?? $offer['ticketClassName'] ?? 'Sin sector'),
                'row' => (string) ($offer['row'] ?? 'Sin fila'),
                'price' => $this->normalizePrice((string) ($offer['price'] ?? $offer['rawPrice'] ?? 'N/D')),
            ];
        }

        return $tickets;
    }

    private function isBlockedPage(string $html): bool
    {
        return str_contains($html, 'Challenge Validation')
            || str_contains($html, 'captcha-delivery');
    }

    private function parseEmbeddedJson(string $html): array
    {
        $tickets = [];

        if (preg_match_all(
            '#"section"\s*:\s*"([^"]+)"\s*,\s*"row"\s*:\s*"([^"]*)"\s*,\s*"(?:price|rawPrice)"\s*:\s*"?([^",}]+)"?#',
            $html,
            $matches,
            PREG_SET_ORDER
        )) {
            foreach ($matches as $m) {
                $tickets[] = [
                    'sector' => $m[1],
                    'row' => $m[2] !== '' ? $m[2] : 'General',
                    'price' => $this->normalizePrice($m[3]),
                ];
            }
        }

        return $tickets;
    }

    private function parseHtmlListings(string $html): array
    {
        $tickets = [];
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[@data-section]');

        if ($nodes instanceof DOMNodeList) {
            foreach ($nodes as $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                $tickets[] = [
                    'sector' => $node->getAttribute('data-section') ?: 'Sin sector',
                    'row' => $node->getAttribute('data-row') ?: 'Sin fila',
                    'price' => $node->getAttribute('data-price') ?: 'N/D',
                ];
            }
        }

        return $tickets;
    }

    private function normalizePrice(string $value): string
    {
        $value = trim($value);

        if (is_numeric($value)) {
            return '$' . number_format((float) $value, 2);
        }

        return $value;
    }

    private function loadFixture(): array
    {
        $path = AppPaths::dataFile('vividseats-sample.json');

        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }
}
