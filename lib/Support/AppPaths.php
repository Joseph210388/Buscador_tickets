<?php

declare(strict_types=1);

namespace TicketApp\Support;

final class AppPaths
{
    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function dataFile(string $filename): string
    {
        return self::root() . '/data/' . $filename;
    }
}
