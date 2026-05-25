<?php

declare(strict_types=1);

namespace TicketApp;

final class PlatformDetector
{
    public const VIVID = 'vividseats';
    public const SEATGEEK = 'seatgeek';

    public static function detect(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?? '';

        if (str_contains($host, 'vividseats.com')) {
            return self::VIVID;
        }

        if (str_contains($host, 'seatgeek.com')) {
            return self::SEATGEEK;
        }

        throw new \InvalidArgumentException('URL no valida. Usa vividseats.com o seatgeek.com');
    }

    public static function isValidUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
