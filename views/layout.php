<?php

declare(strict_types=1);

/** @var string $pageTitle */
/** @var string $viewContent */

$pageTitle = $pageTitle ?? 'Consultor de entradas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar__inner">
            <a class="topbar__brand" href="index.php" aria-label="Inicio — Consultor de entradas">
                <span class="topbar__mark" aria-hidden="true"></span>
                <span class="topbar__name">Consultor de entradas</span>
            </a>
        </div>
    </header>

    <main class="shell">
        <?= $viewContent ?>
    </main>

    <footer class="foot">
        <p>Consultor de entradas</p>
    </footer>
</body>
</html>
