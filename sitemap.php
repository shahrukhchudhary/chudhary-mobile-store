<?php
require __DIR__ . '/inc.php';
header('Content-Type: application/xml; charset=utf-8');
$rows = db()->query('SELECT id, name, image, created_at FROM products ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url><loc><?= h(site_url()) ?></loc><changefreq>weekly</changefreq><priority>1.0</priority></url>
<?php foreach ($rows as $r): ?>
  <url><loc><?= h(product_url($r, true)) ?></loc><lastmod><?= h(substr((string)$r['created_at'], 0, 10) ?: date('Y-m-d')) ?></lastmod><changefreq>weekly</changefreq><priority>0.7</priority><?php if ($r['image']): ?><image:image><image:loc><?= h(site_url($r['image'])) ?></image:loc></image:image><?php endif; ?></url>
<?php endforeach; ?>
</urlset>
