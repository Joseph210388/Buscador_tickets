<?php

declare(strict_types=1);

use TicketApp\EventUrlHelper;
use TicketApp\OutputFormatter;
use TicketApp\TicketService;

require __DIR__ . '/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$url = '';
$useDemo = false;
$quantity = null;

foreach ($argv as $i => $arg) {
    if ($i === 0) {
        continue;
    }
    if ($arg === '--demo') {
        $useDemo = true;
        continue;
    }
    if (str_starts_with($arg, '--quantity=')) {
        $quantity = EventUrlHelper::parseQuantityInput(substr($arg, 11));
        continue;
    }
    if ($url === '' && !str_starts_with($arg, '--')) {
        $url = $arg;
    }
}

if ($url === '') {
    echo "Uso: php cli.php \"URL\" [--quantity=1-16] [--demo]\n";
    exit(1);
}

try {
    $result = (new TicketService())->process($url, $useDemo, $quantity);

    echo OutputFormatter::toConsole($result['grouped'], $result['title']) . PHP_EOL;
    echo PHP_EOL . 'Nota: ' . $result['note'] . PHP_EOL;

    if (!empty($result['url_used'])) {
        echo 'URL usada: ' . $result['url_used'] . PHP_EOL;
    }

    echo 'Total entradas: ' . $result['raw_count'] . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
