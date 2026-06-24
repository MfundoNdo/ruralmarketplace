<?php
require __DIR__ . '/config.php';

$listingId = (int)($_GET['id'] ?? 0);
$item = null;
$pdo = db();

if ($listingId > 0 && $pdo) {
    $stmt = $pdo->prepare('
        SELECT listings.*,
          (SELECT image_path FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS image_path,
          (SELECT alt_text FROM listing_images WHERE listing_id = listings.id ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1) AS alt_text
        FROM listings
        WHERE listings.id = ?
        LIMIT 1
    ');
    $stmt->execute([$listingId]);
    $item = $stmt->fetch() ?: null;
}

if ($listingId > 0 && !$item) {
    foreach (demo_marketplace_items() as $demoItem) {
        if ((int)($demoItem['id'] ?? 0) === $listingId) {
            $item = $demoItem;
            break;
        }
    }
}

if (!$item) {
    http_response_code(404);
    $item = ['category' => 'Casual wear'];
}

$filePath = listing_image_file_path($item);
$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeTypes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
];

header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
