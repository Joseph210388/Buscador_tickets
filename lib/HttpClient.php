<?php

declare(strict_types=1);

namespace TicketApp;

/**
 * Peticiones HTTP con cURL.
 */
final class HttpClient
{
    /**
     * @return array{ok: bool, status: int, body: string}
     */
    public static function request(string $url): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Se necesita la extension cURL de PHP.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; PHP-TicketApp/1.0)',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json, text/html',
                'Accept-Language: en-US,en;q=0.9',
            ],
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (PHP_VERSION_ID < 80500) {
            curl_close($ch);
        }

        $body = $body === false ? '' : (string) $body;
        $ok = $body !== '' && $status >= 200 && $status < 400;

        return ['ok' => $ok, 'status' => $status, 'body' => $body];
    }

    public static function get(string $url): string|false
    {
        $response = self::request($url);

        return $response['ok'] ? $response['body'] : false;
    }
}
