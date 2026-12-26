<?php
require_once __DIR__ . '/../src/catalog.php';

$id = (int)($_GET['id'] ?? 0);

// ---- One studio: studios.php?id=3 ----
if ($id > 0) {
    $stmt = db()->prepare('SELECT name, founder_year, city, country FROM studio WHERE studio_id = :id');
    $stmt->execute(['id' => $id]);
    $studio = $stmt->fetch();

    if (!$studio) {
        http_response_code(404);
        page_header('Not found');
        echo '<h1>Studio not found</h1>';
        page_footer();
        exit;
    }

    $stmt = db()->prepare(CARD_SQL . ' WHERE m.is_public = 1
        AND EXISTS (SELECT 1 FROM media_studio ms WHERE ms.item_id = m.item_id AND ms.studio_id = :id)
        ORDER BY m.release_date');
    $stmt->execute(['id' => $id]);
    $items = $stmt->fetchAll();

    // array_filter drops the empty values before they are joined.
    $facts = array_filter([$studio['city'], $studio['country'],
                           $studio['founder_year'] ? 'Founded ' . $studio['founder_year'] : null]);

    page_header($studio['name']);
    echo '<h1>' . h($studio['name']) . '</h1>';
    echo '<p class="page-sub">' . h(implode(' · ', $facts)) . '</p>';
    render_media_grid($items);
    echo '<p class="footer-link"><a href="creators.php?cat=Studio">&larr; All studios</a></p>';
    page_footer();
    exit;
}

// The studio list now lives inside the Creators tab.
header('Location: creators.php?cat=Studio');
