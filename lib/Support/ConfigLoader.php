<?php

declare(strict_types=1);

namespace TicketApp\Support;

/**
 * Carga config.php desde la raíz del proyecto o del directorio padre.
 */
final class ConfigLoader
{
    public static function load(): array
    {
        foreach (self::candidates() as $path) {
            if (!is_file($path)) {
                continue;
            }

            $config = require $path;

            return is_array($config) ? $config : [];
        }

        return [];
    }

    /** @return string[] */
    private static function candidates(): array
    {
        $root = AppPaths::root();
        $parent = dirname($root);

        return [
            $root . '/config.php',
            $parent . '/config.php',
        ];
    }
}
