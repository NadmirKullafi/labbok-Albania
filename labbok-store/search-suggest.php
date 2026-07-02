<?php
require __DIR__ . '/app.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = db()->prepare(
    'SELECT p.id, p.name, p.price,
            (SELECT url FROM ' . tbl('product_images') . ' i WHERE i.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img
     FROM ' . tbl('products') . ' p
     WHERE p.is_published = 1 AND p.name LIKE ?
     ORDER BY p.name LIMIT 6'
);
$stmt->execute(['%' . $q . '%']);

$results = array_map(function ($r) {
    return [
        'name'  => $r['name'],
        'price' => money($r['price']),
        'img'   => $r['img'] ? img_url($r['img']) : null,
        'url'   => url('/product.php?id=' . urlencode($r['id'])),
    ];
}, $stmt->fetchAll());

echo json_encode($results);
