<?php

declare(strict_types=1);

namespace TicketApp;

/**
 * Añade ?quantity=N a la URL.
 */
final class EventUrlHelper
{
    public const MAX_QUANTITY = 16;
    public const MIN_QUANTITY = 1;

    /** @return int[] */
    public static function allowedQuantities(): array
    {
        return range(self::MIN_QUANTITY, self::MAX_QUANTITY);
    }

    public static function isAllowedQuantity(int $quantity): bool
    {
        return $quantity >= self::MIN_QUANTITY && $quantity <= self::MAX_QUANTITY;
    }

    public static function withQuantity(string $url, int $quantity): string
    {
        if (!self::isAllowedQuantity($quantity)) {
            return $url;
        }

        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            return $url;
        }

        parse_str($parts['query'] ?? '', $query);
        $query['quantity'] = (string) $quantity;
        $newQuery = http_build_query($query);

        $scheme = $parts['scheme'] ?? 'https';
        $result = $scheme . '://' . $parts['host'];
        $result .= isset($parts['port']) ? ':' . $parts['port'] : '';
        $result .= $parts['path'] ?? '/';

        if ($newQuery !== '') {
            $result .= '?' . $newQuery;
        }

        if (!empty($parts['fragment'])) {
            $result .= '#' . $parts['fragment'];
        }

        return $result;
    }

    public static function parseQuantityInput(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $qty = (int) $value;

        return self::isAllowedQuantity($qty) ? $qty : null;
    }
}
