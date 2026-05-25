<?php

declare(strict_types=1);

use TicketApp\EventUrlHelper;

/** @var string $error */
/** @var string $url */
/** @var int|null $quantity */
/** @var bool $useDemo */

$examples = [
    [
        'label' => 'Hamilton · Richard Rodgers',
        'source' => 'VividSeats',
        'href' => 'index.php?'
            . http_build_query([
                'url' => 'https://www.vividseats.com/hamilton-tickets-new-york-richard-rodgers-theatre-new-york-6-23-2026/production/6204797',
                'quantity' => 2,
            ]),
    ],
    [
        'label' => 'Aladdin · New Amsterdam',
        'source' => 'SeatGeek',
        'href' => 'index.php?'
            . http_build_query([
                'url' => 'https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434',
                'quantity' => 2,
            ]),
    ],
];

$qtyButtons = EventUrlHelper::allowedQuantities();
$selectedQty = $quantity;
?>
<section class="panel" aria-labelledby="form-heading">
    <div class="panel__head">
        <h1 id="form-heading" class="panel__title">Buscar entradas por URL</h1>
        <p class="panel__lede">
            Pega el enlace del evento y elige cuántas entradas buscar (1–16).
        </p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="banner banner--error" role="alert">
            <strong>Error</strong>
            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <form class="search-form" method="get" action="index.php" novalidate>
        <div class="field">
            <label class="field__label" for="url">URL del evento</label>
            <input
                class="field__control field__control--url"
                type="url"
                id="url"
                name="url"
                placeholder="https://seatgeek.com/…/18119434"
                value="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                required
                autocomplete="url"
                spellcheck="false"
            >
        </div>

        <div class="field">
            <label class="field__label" for="quantity">Cantidad de entradas</label>
            <div class="qty-picker">
                <select
                    class="qty-picker__select"
                    id="quantity"
                    name="quantity"
                    aria-label="Cantidad de entradas del 1 al 16, o sin especificar"
                >
                    <option value="" <?= $selectedQty === null ? 'selected' : '' ?>>Sin especificar</option>
                    <?php foreach ($qtyButtons as $n): ?>
                        <option
                            value="<?= $n ?>"
                            <?= $selectedQty === $n ? 'selected' : '' ?>
                        >
                            <?= $n ?> <?= $n === 1 ? 'entrada' : 'entradas' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label class="check-row">
            <input type="checkbox" name="demo" value="1" <?= $useDemo ? 'checked' : '' ?>>
            <span class="check-row__box" aria-hidden="true"></span>
            <span class="check-row__text">
                <strong>Modo demo</strong>
                <small>Usa los JSON de data/ sin consultar la web</small>
            </span>
        </label>

        <div class="form-actions">
            <button class="btn btn--primary" type="submit">
                Buscar entradas
            </button>
            <a class="btn btn--ghost" href="index.php">Limpiar</a>
        </div>
    </form>

    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading" class="examples__title">Ejemplos</h2>
        <ul class="examples__list">
            <?php foreach ($examples as $ex): ?>
                <li>
                    <a class="example-card" href="<?= htmlspecialchars($ex['href'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="example-card__source"><?= htmlspecialchars($ex['source'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="example-card__label"><?= htmlspecialchars($ex['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <p class="cli-hint">
        <span class="cli-hint__label">CLI</span>
        <code>php cli.php "URL" --quantity=2</code>
        <code>php cli.php "URL" --demo</code>
    </p>
</section>
