<?php
require __DIR__ . '/app.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim((string) ($_GET['q'] ?? ''));
if ($q === '') {
    echo json_encode([]);
    exit;
}

function format_product(array $r): array
{
    return [
        'name'  => $r['name'],
        'price' => money($r['price']),
        'img'   => $r['img'] ? img_url($r['img']) : null,
        'url'   => url('/product.php?id=' . urlencode($r['id'])),
    ];
}

$imgSub = '(SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1)';
$results = [];
$seenIds = [];

// Category match — e.g. typing "face" suggests a few products from "Face Care".
$catStmt = db()->prepare(
    'SELECT p.id, p.name, p.price, ' . $imgSub . ' AS img
     FROM ' . tbl('products') . ' p
     JOIN ' . tbl('categories') . ' c ON c.id = p.category_id
     WHERE p.is_published = 1 AND c.name LIKE ?
     ORDER BY p.name LIMIT 3'
);
$catStmt->execute(['%' . $q . '%']);
foreach ($catStmt->fetchAll() as $r) {
    $results[] = format_product($r);
    $seenIds[$r['id']] = true;
}

// Product-name match, filling up to 6 total (skipping anything already added above).
if (count($results) < 6) {
    $nameStmt = db()->prepare(
        'SELECT p.id, p.name, p.price, ' . $imgSub . ' AS img
         FROM ' . tbl('products') . ' p
         WHERE p.is_published = 1 AND p.name LIKE ?
         ORDER BY p.name LIMIT 6'
    );
    $nameStmt->execute(['%' . $q . '%']);
    foreach ($nameStmt->fetchAll() as $r) {
        if (isset($seenIds[$r['id']]) || count($results) >= 6) continue;
        $results[] = format_product($r);
        $seenIds[$r['id']] = true;
    }
}

echo json_encode($results);
