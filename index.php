<?php

declare(strict_types=1);

use TicketApp\EventUrlHelper;
use TicketApp\TicketService;

require __DIR__ . '/autoload.php';

error_reporting(E_ALL & ~E_DEPRECATED);

$url = trim($_GET['url'] ?? $_POST['url'] ?? '');
$useDemo = isset($_GET['demo']) || isset($_POST['demo']);
$quantity = EventUrlHelper::parseQuantityInput($_GET['quantity'] ?? $_POST['quantity'] ?? null);
$error = '';
$result = null;

if ($url !== '') {
    try {
        $result = (new TicketService())->process($url, $useDemo, $quantity);
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

ob_start();

if ($result !== null) {
    $pageTitle = $result['title'];
    require __DIR__ . '/views/result.php';
} else {
    $pageTitle = 'Consultor de entradas';
    require __DIR__ . '/views/form.php';
}

$viewContent = ob_get_clean();

require __DIR__ . '/views/layout.php';
