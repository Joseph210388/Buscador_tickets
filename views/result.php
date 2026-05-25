<?php

declare(strict_types=1);

use TicketApp\PlatformDetector;
use TicketApp\Support\EventBannerPresenter;

/** @var array{title: string, platform: string, note: string, grouped: array, raw_count: int, url_used: string} $result */
/** @var int|null $quantity */

$grouped = $result['grouped'];
$platformLabel = $result['platform'] === PlatformDetector::VIVID ? 'VividSeats' : 'SeatGeek';
$qtyLabel = $quantity !== null ? $quantity . ($quantity === 1 ? ' entrada' : ' entradas') : 'Sin filtro';

$eventBanner = EventBannerPresenter::fromNote($result['note'], $result['platform']);

$listings = [];
$sectors = [];

foreach ($grouped as $sector => $rows) {
    $sectorKey = (string) $sector;
    $sectors[$sectorKey] = true;

    foreach ($rows as $row => $prices) {
        foreach ($prices as $price => $items) {
            $priceStr = (string) $price;
            $priceNum = (float) preg_replace('/[^\d.]/', '', $priceStr);

            $listings[] = [
                'sector' => $sectorKey,
                'row' => (string) $row,
                'price' => $priceStr,
                'price_num' => $priceNum,
                'count' => count($items),
            ];
        }
    }
}

$sectors = array_keys($sectors);
sort($sectors);

$minPrice = null;
foreach ($listings as $item) {
    if ($item['price_num'] <= 0) {
        continue;
    }
    if ($minPrice === null || $item['price_num'] < $minPrice) {
        $minPrice = $item['price_num'];
    }
}

$listingCount = count($listings);
?>
<section class="results" aria-labelledby="result-heading">
    <div class="results__head">
        <a class="back-link results__back" href="index.php">← nueva consulta</a>

        <div class="event-banner">
            <h1 id="result-heading" class="event-banner__title">
                <span class="event-banner__platform"><?= htmlspecialchars($platformLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="event-banner__work">(<?= htmlspecialchars($eventBanner['title'], ENT_QUOTES, 'UTF-8') ?>)</span>
            </h1>
            <p class="event-banner__meta">
                <?= htmlspecialchars($eventBanner['subtitle'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
    </div>

    <?php if ($result['note'] !== ''): ?>
        <div
            id="app-toast"
            class="toast"
            role="status"
            aria-live="polite"
            aria-atomic="true"
            data-duration="10000"
        >
            <p class="toast__message"><?= htmlspecialchars($result['note'], ENT_QUOTES, 'UTF-8') ?></p>
            <button type="button" class="toast__close" aria-label="Cerrar notificación">×</button>
            <span class="toast__progress" aria-hidden="true"></span>
        </div>
    <?php endif; ?>

    <?php if ($listings === []): ?>
        <div class="empty">
            <p>No hay entradas para mostrar.</p>
            <a class="btn btn--primary" href="index.php">Volver al buscador</a>
        </div>
    <?php else: ?>
        <div class="filter-bar" role="toolbar" aria-label="Filtrar listados">
            <span class="filter-pill filter-pill--active" aria-current="true">
                <?= htmlspecialchars($qtyLabel, ENT_QUOTES, 'UTF-8') ?>
            </span>

            <label class="filter-control">
                <span class="visually-hidden">Sector</span>
                <select id="filter-sector" class="filter-select" aria-label="Filtrar por sector">
                    <option value="">Todos los sectores</option>
                    <?php foreach ($sectors as $sector): ?>
                        <option value="<?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($sector, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="filter-control">
                <span class="visually-hidden">Ordenar</span>
                <select id="filter-sort" class="filter-select" aria-label="Ordenar listados">
                    <option value="price-asc">Mejor precio</option>
                    <option value="price-desc">Precio mayor</option>
                    <option value="sector">Sector A–Z</option>
                </select>
            </label>
        </div>

        <div class="results-toolbar">
            <p class="results-toolbar__count">
                <strong id="listing-count"><?= $listingCount ?></strong>
                <span id="listing-count-label"><?= $listingCount === 1 ? ' listado' : ' listados' ?></span>
            </p>
        </div>

        <ul class="listing-feed" id="listing-feed">
            <?php foreach ($listings as $i => $item): ?>
                <?php
                $isBest = $minPrice !== null
                    && $item['price_num'] > 0
                    && abs($item['price_num'] - $minPrice) < 0.001;
                $sectorInitial = mb_strtoupper(mb_substr($item['sector'], 0, 1));
                ?>
                <li
                    class="listing-card<?= $isBest ? ' listing-card--best' : '' ?>"
                    data-sector="<?= htmlspecialchars($item['sector'], ENT_QUOTES, 'UTF-8') ?>"
                    data-row="<?= htmlspecialchars($item['row'], ENT_QUOTES, 'UTF-8') ?>"
                    data-price="<?= htmlspecialchars((string) $item['price_num'], ENT_QUOTES, 'UTF-8') ?>"
                    data-index="<?= $i ?>"
                >
                    <div class="listing-card__map" aria-hidden="true">
                        <svg viewBox="0 0 48 48" class="map-thumb">
                            <rect x="4" y="8" width="40" height="32" rx="2" fill="#f5f5f5" stroke="#d4d4d4"/>
                            <rect x="14" y="16" width="20" height="12" rx="1" fill="#0a0a0a" opacity="0.85"/>
                            <text x="24" y="25" text-anchor="middle" fill="#fff" font-size="8" font-family="system-ui,sans-serif"><?= htmlspecialchars($sectorInitial, ENT_QUOTES, 'UTF-8') ?></text>
                        </svg>
                    </div>
                    <div class="listing-card__main">
                        <h2 class="listing-card__sector"><?= htmlspecialchars($item['sector'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="listing-card__row">
                            Fila <?= htmlspecialchars($item['row'], ENT_QUOTES, 'UTF-8') ?>
                            · <?= (int) $item['count'] ?> <?= $item['count'] === 1 ? 'listado' : 'listados' ?>
                        </p>
                        <div class="listing-card__tags">
                            <?php if ($isBest): ?>
                                <span class="listing-tag listing-tag--deal">Mejor precio</span>
                            <?php endif; ?>
                            <span class="listing-tag"><?= htmlspecialchars($platformLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <div class="listing-card__price">
                        <span class="listing-card__amount"><?= htmlspecialchars($item['price'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="listing-card__fees">por grupo</span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <p class="listing-empty hidden" id="listing-empty" role="status">
            Ningún listado coincide con el filtro seleccionado.
        </p>
    <?php endif; ?>
</section>

<?php if ($result['note'] !== ''): ?>
    <script src="assets/toast.js" defer></script>
<?php endif; ?>
<?php if ($listings !== []): ?>
    <script src="assets/result-filters.js" defer></script>
<?php endif; ?>
