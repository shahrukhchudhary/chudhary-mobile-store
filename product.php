<?php
require __DIR__ . '/inc.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM products WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    http_response_code(404);
    page_head('Product not found | ' . cfg('shop_name'), '', '', ['noindex' => true]);
    echo '<main class="wrap pp"><h1>Product not found</h1><p><a href="index.php#shop">See all products</a></p></main>';
    page_foot();
    exit;
}

$sold  = !(int)$p['available'];
$canon = product_url($p, true);
$both  = pta_both($p);
$ptaTx = ($p['pta'] ?? '') === 'PTA' ? 'PTA approved' : (($p['pta'] ?? '') === 'Non-PTA' ? 'Non-PTA' : ($both ? 'PTA & Non-PTA' : ''));
$label = trim(($p['brand'] ?: '') . (!empty($p['acc_type']) ? ' ' . $p['acc_type'] : '')) ?: $p['category'];
$ask   = wa_url('Assalam o Alaikum, I want to order: ' . $p['name'] . ($both ? ' [PTA approved]' : ($ptaTx ? ' [' . $ptaTx . ']' : '')) . (!empty($p['grade']) ? ' [' . $p['grade'] . ']' : '') . ' (' . money($p['price']) . '). Is it available?');
$parts = array_values(array_filter(preg_split('/\s*[·•|\n]\s*/u', (string)$p['description'])));
$imgRel = $p['image'] ?: ($p['image3d'] ?? '');
$imgAbs = $imgRel ? site_url($imgRel) : site_url('assets/og.jpg');
$has3d  = !empty($p['image3d']) && !empty($p['image']);

$title = $p['name'] . ($ptaTx && $p['category'] === 'Phone' ? ' ' . $ptaTx : '') . ' Price in Shahkot | ' . cfg('shop_name');
$descBits = [$p['name'], $ptaTx, !empty($p['grade']) ? $p['grade'] . ' grade' : '', ($both ? 'from ' : '') . money(price_from($p))];
$desc = trim(implode(' · ', array_filter($descBits)) . '. ' . implode(', ', array_slice($parts, 0, 6)) . '. Buy at ' . cfg('shop_name') . ', Shahkot. Order on WhatsApp.');
$desc = mb_substr($desc, 0, 300);

$product = [
    '@type' => 'Product', 'name' => $p['name'], 'image' => [$imgAbs],
    'description' => $p['description'] ?: ($p['name'] . ' available at ' . cfg('shop_name') . ', Shahkot.'),
    'sku' => 'CM-' . (int)$p['id'], 'category' => $p['category'],
];
$mkOffer = fn(int $price, string $name = '') => array_filter([
    '@type' => 'Offer', 'url' => $canon, 'priceCurrency' => 'PKR', 'price' => (string)$price, 'name' => $name,
    'availability' => $sold ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
    'seller' => ['@type' => 'Organization', 'name' => cfg('shop_name')],
]);
if ((int)$p['price'] > 0) $product['offers'] = $both ? [$mkOffer((int)$p['price'], 'PTA approved'), $mkOffer(price_non($p), 'Non-PTA')] : $mkOffer((int)$p['price']);
if (!empty($p['brand'])) $product['brand'] = ['@type' => 'Brand', 'name' => $p['brand']];
$graph = ['@context' => 'https://schema.org', '@graph' => [
    $product,
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shop', 'item' => site_url('#shop')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $p['name'], 'item' => $canon],
    ]],
]];

$more = db()->prepare('SELECT id, name FROM products WHERE id != ? AND available = 1 ORDER BY id DESC LIMIT 8');
$more->execute([$id]);
$more = $more->fetchAll(PDO::FETCH_ASSOC);

page_head($title, $desc, 'product', ['canonical' => $canon, 'image' => $imgAbs, 'type' => 'product']);
?>
<script type="application/ld+json"><?= json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

<main class="wrap pp">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a> <span>/</span> <a href="index.php#shop">Shop</a> <span>/</span> <span><?= h($p['name']) ?></span></nav>
  <article class="pm-box pp-box">
    <div class="pm-media">
      <div class="pimg<?= $has3d ? ' has3d' : '' ?>">
        <?php if ($has3d): ?>
          <img class="im d3" src="<?= h($p['image3d']) ?>" alt="<?= h($p['name']) ?> in 3D">
          <img class="im real" src="<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>">
          <div class="vt" role="group" aria-label="Image view"><button type="button" data-v="3d" aria-pressed="true">3D</button><button type="button" data-v="real" aria-pressed="false">Photo</button></div>
        <?php elseif ($imgRel): ?><img class="im" src="<?= h($imgRel) ?>" alt="<?= h($p['name']) ?>">
        <?php endif; ?>
      </div>
    </div>
    <div class="pm-info">
      <div class="pm-tag"><?= h($label) ?><?php if (!empty($p['grade'])): ?> <span class="pta <?= $p['grade'] === 'Original' ? 'ok' : 'agr' ?>"><?= h($p['grade']) ?></span><?php endif; ?><?php if ($ptaTx): ?> <span class="pta <?= $ptaTx === 'Non-PTA' ? 'non' : 'ok' ?>"><?= h($ptaTx) ?></span><?php endif; ?></div>
      <h1><?= h($p['name']) ?></h1>
      <div class="pprice"><b><?= money($p['price']) ?></b><?php if (!$both && $p['old_price'] && $p['old_price'] > $p['price']): ?><s><?= money($p['old_price']) ?></s><?php endif; ?></div>
      <?php if ($both): ?><div class="ptachoice" role="group" aria-label="PTA or Non-PTA" data-name="<?= h($p['name']) ?>" data-p1="<?= (int)$p['price'] ?>" data-p2="<?= price_non($p) ?>"><span>Choose</span><button type="button" data-o="pta" aria-pressed="true">PTA approved</button><button type="button" data-o="non" aria-pressed="false">Non-PTA</button></div><?php endif; ?>
      <?php if (count($parts) > 1): ?><ul class="pm-specs"><?php foreach ($parts as $t): ?><li><?= h($t) ?></li><?php endforeach; ?></ul>
      <?php elseif ($p['description']): ?><p class="pm-desc"><?= h($p['description']) ?></p><?php endif; ?>
      <p class="pm-desc">Available at <?= h(cfg('shop_name')) ?>, front of Children Park, Shahkot. Price and availability are confirmed on WhatsApp.</p>
      <?php if ($sold): ?><button class="btn btn-line" type="button" disabled>Sold out</button>
      <?php else: ?><a class="btn btn-wa" href="<?= h($ask) ?>" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><use href="#wa"/></svg>Order on WhatsApp</a><?php endif; ?>
    </div>
  </article>

  <?php if ($more): ?>
  <section class="pp-more"><h2>More from <?= h(cfg('shop_name')) ?></h2>
    <ul><?php foreach ($more as $m): ?><li><a href="<?= h(product_url($m)) ?>"><?= h($m['name']) ?></a></li><?php endforeach; ?></ul>
    <p><a href="index.php#shop">See all phones and accessories</a></p>
  </section>
  <?php endif; ?>
</main>
<footer><div class="wrap fine"><div>© <?= date('Y') ?> <?= h(cfg('shop_name')) ?>, Shahkot, Punjab</div><div><a href="index.php">chudharymobile.com</a></div></div></footer>
<?php page_foot(); ?>
