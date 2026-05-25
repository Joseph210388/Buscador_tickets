<?php

declare(strict_types=1);

namespace TicketApp;

final class OutputFormatter
{
    public static function toConsole(array $grouped, string $title): string
    {
        $lines = [];
        $lines[] = str_repeat('=', 50);
        $lines[] = $title;
        $lines[] = str_repeat('=', 50);

        if ($grouped === []) {
            $lines[] = 'No hay entradas para mostrar.';

            return implode(PHP_EOL, $lines);
        }

        foreach ($grouped as $sector => $rows) {
            $lines[] = '';
            $lines[] = "Sector: {$sector}";
            $lines[] = str_repeat('-', 40);

            foreach ($rows as $row => $prices) {
                foreach ($prices as $price => $items) {
                    $count = count($items);
                    $lines[] = "  Fila: {$row}  |  Precio: {$price}  ({$count})";
                }
            }
        }

        return implode(PHP_EOL, $lines);
    }

    public static function toHtml(array $grouped, string $title, string $sourceNote = ''): string
    {
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <main class="page">
        <h1><?= htmlspecialchars($title) ?></h1>
        <?php if ($sourceNote !== ''): ?>
            <p class="note"><?= htmlspecialchars($sourceNote) ?></p>
        <?php endif; ?>

        <?php if ($grouped === []): ?>
            <p>No hay entradas para mostrar.</p>
        <?php else: ?>
            <?php foreach ($grouped as $sector => $rows): ?>
                <section class="sector">
                    <h2><?= htmlspecialchars($sector) ?></h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Fila</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row => $prices): ?>
                                <?php foreach ($prices as $price => $items): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) $row) ?></td>
                                        <td><?= htmlspecialchars((string) $price) ?></td>
                                        <td><?= count($items) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <p><a href="index.php">Volver</a></p>
    </main>
</body>
</html>
        <?php
        return (string) ob_get_clean();
    }
}
