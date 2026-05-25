<?php

declare(strict_types=1);

/**
 * Carga Composer si existe; si no, autoload PSR-4 mínimo.
 */
$composerAutoload = __DIR__ . '/vendor/autoload.php';

if (is_file($composerAutoload)) {
    require $composerAutoload;

    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'TicketApp\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/lib/' . $relative . '.php';

    if (is_file($file)) {
        require $file;
    }
});
