<?php
require __DIR__ . '/inc.php';

$products = db()->query("SELECT * FROM products ORDER BY available DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$brands   = cfg('brands', []);
$general  = wa_url('Assalam o Alaikum, I visited your website and have a question.');
$hours    = cfg('hours', []);
$dayFull  = ['Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday'];
$hoursSpec = [];
foreach ($hours as $d => $r) if ($r) $hoursSpec[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $dayFull[$d], 'opens' => $r[0], 'closes' => $r[1]];
$flashMsg = wa_url('Assalam o Alaikum, I want software flashing. Phone model: ');

$faq = [
    ['Where is Chudhary Mobile in Shahkot?', cfg('shop_name') . ' is in front of Children Park, Shahkot 39100, Punjab, Pakistan (Plus Code ' . cfg('plus_code') . '). Tap Open in Maps on this page for directions.'],
    ['Which phone brands do you sell?', 'We sell ' . implode(', ', $brands) . ' phones, both PTA approved and Non-PTA. Every phone listing shows its PTA status.'],
    ['Do you sell original accessories?', 'Yes. We sell chargers, cables, power banks, earbuds, cases and screen protectors from ' . implode(', ', cfg('accessory_brands')) . '. Each item is marked ' . implode(' or ', cfg('grades')) . '.'],
    ['What are your opening hours?', 'We are open ' . ($hours && count(array_unique(array_map('json_encode', $hours))) === 1 && !in_array(null, $hours, true) ? 'every day, ' . fmt_time(reset($hours)[0]) . ' to ' . fmt_time(reset($hours)[1]) . '.' : 'as listed in the Visit us section.')],
    ['Do you offer software flashing in Shahkot?', 'Yes. We flash software for all phone models. Send your phone model on WhatsApp and we confirm the price.'],
    ['Do you repair phones?', 'No. We do not do hardware repairs. We sell phones and accessories and offer software flashing.'],
    ['How do I order?', 'Open any product and tap Order on WhatsApp. Your message is filled in for you, and we reply with price and availability.'],
];
$list = [];
foreach (array_slice($products, 0, 50) as $i => $p) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => product_url($p, true), 'name' => $p['name']];
$ldStore = [
    '@type' => ['MobilePhoneStore', 'LocalBusiness'], '@id' => site_url('#shop'),
    'name' => cfg('shop_name'), 'url' => site_url(), 'telephone' => cfg('phone_show'),
    'image' => site_url('assets/og.jpg'),
    'description' => 'Mobile phone shop in Shahkot selling Samsung, Apple, Pixel, Mi and iQOO phones, accessories and software flashing.',
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Front of Children Park', 'addressLocality' => 'Shahkot', 'addressRegion' => 'Punjab', 'postalCode' => '39100', 'addressCountry' => 'PK'],
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float)cfg('lat'), 'longitude' => (float)cfg('lng')],
    'openingHoursSpecification' => $hoursSpec,
    'hasMap' => maps_url(), 'sameAs' => array_values(array_unique(array_filter([cfg('reviews_url')]))),
    'areaServed' => ['@type' => 'City', 'name' => 'Shahkot'],
    'brand' => array_map(fn($b) => ['@type' => 'Brand', 'name' => $b], $brands),
    'potentialAction' => ['@type' => 'CommunicateAction', 'target' => $general, 'name' => 'Chat on WhatsApp'],
];
$graph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        $ldStore,
        ['@type' => 'WebSite', '@id' => site_url('#site'), 'url' => site_url(), 'name' => cfg('shop_name') . ' Shahkot', 'inLanguage' => 'en'],
        ['@type' => 'ItemList', 'name' => 'Phones and accessories', 'itemListElement' => $list],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)],
    ],
];
page_head(
    cfg('shop_name') . ' Shahkot | Mobile Phones, Accessories & Flashing',
    'Chudhary Mobile, Shahkot: PTA and Non-PTA Samsung, iPhone, Pixel, Mi and iQOO phones, original chargers and accessories, software flashing. Order on WhatsApp.',
    '',
    ['canonical' => site_url()]
);
?>
<script type="application/ld+json"><?= json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

<header class="lock" id="top">
  <div class="aur a"></div><div class="aur b"></div><div class="aur c"></div><div class="grain"></div><div class="spot" id="spot"></div>
  <div class="wrap">
    <div class="status">
      <div class="brand"><i></i><?= h(cfg('shop_name')) ?></div>
      <div class="bat"><span>Shahkot · PKT</span><b></b></div>
    </div>
    <div class="dateline" id="date">Shahkot</div>
    <div class="clock" id="clock" aria-label="Current time in Shahkot"><span class="d">1</span><span class="d">0</span><span class="col">:</span><span class="d">0</span><span class="d">0</span><span class="ap">PM</span></div>
    <h1>Phones. Flashing. <span>Accessories.</span></h1>
    <div class="notes">
      <div class="note"><div class="bub">📱</div><div><small>New phones <i>now</i></small><b><?= h(implode(' · ', $brands)) ?></b><span>Tap a product to order on WhatsApp.</span></div></div>
      <div class="note"><div class="bub">⚡</div><div><small>Software flashing <i>now</i></small><b>Flashing for all models</b><span>Send your model and we confirm the price.</span></div></div>
      <div class="note"><div class="bub">🎧</div><div><small>Accessories <i>now</i></small><b>Chargers, cables, cases, glass, buds</b><span>Tap a product to order on WhatsApp.</span></div></div>
    </div>
    <div class="slide" id="slide">
      <div class="slide-fill" id="fill"></div>
      <div class="slide-txt" id="slideTxt">slide to chat on WhatsApp</div>
      <button class="thumb" id="thumb" type="button" aria-label="Slide to open WhatsApp chat"><svg viewBox="0 0 24 24"><use href="#wa"/></svg></button>
    </div>
    <p class="alt">Prefer to tap? <a href="<?= h($general) ?>" target="_blank" rel="noopener">Open WhatsApp chat</a> or <a href="#shop">shop now</a></p>
  </div>
</header>

<section id="shop">
  <div class="wrap">
    <div class="eyebrow scroll">Shop</div>
    <h2 class="scroll">Order from the shop.</h2>
    <p class="lead scroll">Pick a phone or accessory and tap Order on WhatsApp. We reply with price and availability.</p>

    <div class="chips scroll" id="chips" role="group" aria-label="Filter products">
      <button class="chip" type="button" data-f="all" aria-pressed="true">All</button>
      <button class="chip" type="button" data-f="Phone" aria-pressed="false">Phones</button>
      <button class="chip" type="button" data-f="PTA" aria-pressed="false">PTA</button>
      <button class="chip" type="button" data-f="Non-PTA" aria-pressed="false">Non-PTA</button>
      <?php foreach ($brands as $b): ?><button class="chip" type="button" data-f="<?= h($b) ?>" aria-pressed="false"><?= h($b) ?></button><?php endforeach; ?>
      <button class="chip" type="button" data-f="Accessory" aria-pressed="false">Accessories</button>
    </div>

    <?php
      $subs = [];
      foreach (['acc_type', 'brand', 'grade'] as $k)
          foreach ($products as $p) if ($p['category'] === 'Accessory' && !empty($p[$k])) $subs[$p[$k]] = true;
    ?>
    <?php if ($subs): ?>
    <div class="chips sub" id="subchips" role="group" aria-label="Filter accessories" hidden>
      <button class="chip small" type="button" data-sub="all" aria-pressed="true">All accessories</button>
      <?php foreach (array_keys($subs) as $sv): ?><button class="chip small" type="button" data-sub="<?= h($sv) ?>" aria-pressed="false"><?= h($sv) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!$products): ?>
      <div class="empty scroll">
        <div class="eyebrow">Catalogue updating</div>
        <h3>New stock is being added.</h3>
        <p>Ask us on WhatsApp for today's phones and accessories and prices.</p>
        <a class="btn btn-wa" href="<?= h($general) ?>" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><use href="#wa"/></svg>Ask on WhatsApp</a>
      </div>
    <?php else: ?>
    <div class="pgrid" id="pgrid">
      <?php foreach ($products as $p):
          $sold = !(int)$p['available'];
          $both = pta_both($p);
          $ask  = wa_url('Assalam o Alaikum, I want to order: ' . $p['name'] . ($both ? ' [PTA or Non-PTA, please tell me which price]' : (!empty($p['pta']) ? ' [' . $p['pta'] . ']' : '')) . (!empty($p['grade']) ? ' [' . $p['grade'] . ']' : '') . ' (' . money($p['price']) . '). Is it available?');
          $off  = ($p['old_price'] && $p['old_price'] > $p['price']) ? round(100 - $p['price'] / $p['old_price'] * 100) : 0;
          if ($both) $off = 0;
      ?>
      <article class="pcard<?= $sold ? ' sold' : '' ?>" data-id="<?= (int)$p['id'] ?>" data-brand="<?= h($p['brand']) ?>" data-cat="<?= h($p['category']) ?>" data-pta="<?= h($p['pta'] ?? '') ?>" data-acc="<?= h($p['acc_type'] ?? '') ?>" data-grade="<?= h($p['grade'] ?? '') ?>"
              data-p1="<?= (int)$p['price'] ?>" data-p2="<?= price_non($p) ?>" data-desc="<?= h($p['description']) ?>" data-ask="<?= $sold ? '' : h($ask) ?>" tabindex="0" role="button" aria-haspopup="dialog" aria-label="View details: <?= h($p['name']) ?>">
        <?php $has3d = !empty($p['image3d']) && !empty($p['image']); ?>
        <div class="pimg<?= $has3d ? ' has3d' : '' ?>">
          <?php if ($has3d): ?>
            <img class="im d3" src="<?= h($p['image3d']) ?>" alt="<?= h($p['name']) ?> in 3D" loading="lazy">
            <img class="im real" src="<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
            <div class="vt" role="group" aria-label="Image view"><button type="button" data-v="3d" aria-pressed="true">3D</button><button type="button" data-v="real" aria-pressed="false">Photo</button></div>
          <?php elseif ($p['image'] || !empty($p['image3d'])): ?><img class="im" src="<?= h($p['image'] ?: $p['image3d']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
          <?php else: ?><svg class="ph" viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/></svg><?php endif; ?>
        </div>
        <?php if ($sold): ?><span class="badge dark">Sold out</span><?php elseif ($off): ?><span class="badge">-<?= (int)$off ?>%</span><?php endif; ?>
        <div class="pbody">
          <small><?= h(trim(($p['brand'] ?: '') . (!empty($p['acc_type']) ? ' ' . $p['acc_type'] : '')) ?: $p['category']) ?><?php if (!empty($p['grade'])): ?> <span class="pta <?= $p['grade'] === 'Original' ? 'ok' : 'agr' ?>"><?= h($p['grade']) ?></span><?php endif; ?><?php if (!empty($p['pta'])): ?> <span class="pta <?= $p['pta'] === 'Non-PTA' ? 'non' : 'ok' ?>"><?= h($p['pta'] === 'PTA' ? 'PTA approved' : ($both ? 'PTA / Non-PTA' : 'Non-PTA')) ?></span><?php endif; ?></small>
          <h3><a href="<?= h(product_url($p)) ?>"><?= h($p['name']) ?></a></h3>
          <?php if ($p['description']): ?><p class="pdesc"><?= h($p['description']) ?></p><?php endif; ?>
          <div class="pprice"><?php if ($both && price_from($p) > 0): ?><small class="from">From</small> <?php endif; ?><b><?= money(price_from($p)) ?></b><?php if ($off && !$both): ?><s><?= money($p['old_price']) ?></s><?php endif; ?></div>
          <div class="pact">
            <?php if ($sold): ?><button class="btn btn-line btn-sm" type="button" disabled>Sold out</button>
            <?php else: ?><a class="btn btn-wa btn-sm<?= $both ? ' choose' : '' ?>" href="<?= h($ask) ?>" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><use href="#wa"/></svg><?= $both ? 'Choose PTA / Non-PTA' : 'Order on WhatsApp' ?></a><?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <p class="nomatch" id="nomatch" hidden>Nothing here yet. <a href="<?= h($general) ?>" target="_blank" rel="noopener">Ask us on WhatsApp</a>.</p>
    <?php endif; ?>
  </div>
</section>

<section id="brands" style="padding-top:0">
  <div class="wrap">
    <div class="eyebrow scroll">Brands we deal in</div>
    <h2 class="scroll">Five brands. Nothing else.</h2>
    <div class="brands-list">
      <?php foreach ($brands as $b): ?>
      <a class="brand-row scroll" data-filter="<?= h($b) ?>" href="#shop"><span class="bname"><?= h($b) ?></span><span class="bgo"><span>Shop</span><i>→</i></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="flash" id="flash">
  <div class="wrap fl">
    <div>
      <div class="eyebrow scroll">Software flashing</div>
      <h2 class="scroll">We flash all models.</h2>
      <p class="lead scroll">Phone stuck, slow or needs a fresh software install? Send us your model on WhatsApp and we confirm the price.</p>
      <div class="fixes scroll"><?php foreach ($brands as $b): ?><span><?= h($b) ?></span><?php endforeach; ?><span>and all other models</span></div>
      <div class="cta-row scroll"><a class="btn btn-wa" href="<?= h($flashMsg) ?>" target="_blank" rel="noopener"><svg class="ic" viewBox="0 0 24 24"><use href="#wa"/></svg>Ask about flashing</a></div>
    </div>
    <div class="term scroll" aria-hidden="true">
      <div class="term-bar"><i></i><i></i><i></i><span>flash.exe</span></div>
      <pre id="termLog"></pre>
      <div class="bar"><i id="termBar"></i></div>
    </div>
  </div>
</section>

<section class="visit" id="visit">
  <div class="wrap">
    <div>
      <div class="eyebrow scroll">Visit us</div>
      <h2 class="scroll">Find the shop in Shahkot.</h2>
      <p class="lead scroll">Tap the map for directions in Google Maps, or message us and we will guide you.</p>
      <div class="info scroll">
        <div class="row">
          <svg viewBox="0 0 24 24"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>
          <div><small>Address</small><b><?= h(cfg('address')) ?></b><?php if (cfg('plus_code')): ?><small style="margin-top:4px">Plus code: <?= h(cfg('plus_code')) ?></small><?php endif; ?></div>
        </div>
        <div class="row hrs" id="hours" data-hours="<?= h(json_encode($hours)) ?>">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          <div>
            <small>Opening hours <span class="open-badge" id="openBadge" hidden></span></small>
            <ul class="hlist">
            <?php foreach ($dayFull as $k => $full): ?>
              <li data-day="<?= $k ?>"><span><?= $full ?></span><b><?= !empty($hours[$k]) ? h(fmt_time($hours[$k][0]) . ' – ' . fmt_time($hours[$k][1])) : 'Closed' ?></b></li>
            <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <div class="row">
          <svg viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
          <div><small>Phone / WhatsApp</small><b id="phoneTxt"><?= h(cfg('phone_show')) ?></b></div>
          <button class="copy" id="copyBtn" type="button">Copy</button>
        </div>
      </div>
    </div>
    <a class="mapcard scroll" href="<?= h(maps_url()) ?>" target="_blank" rel="noopener" aria-label="Open <?= h(cfg('shop_name')) ?> Shahkot in Google Maps">
      <iframe class="mapframe" title="Chudhary Mobile on Google Maps" src="<?= h(map_embed_url()) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      <svg class="map" viewBox="0 0 600 460" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <rect width="600" height="460" fill="#10193a"/>
        <g stroke="#1b2756" stroke-width="2" fill="none"><path d="M0 80h600M0 190h600M0 300h600M0 410h600M80 0v460M200 0v460M340 0v460M470 0v460"/></g>
        <g fill="#16214a"><rect x="30" y="28" width="110" height="80" rx="12"/><rect x="400" y="232" width="130" height="90" rx="12"/><rect x="40" y="320" width="120" height="70" rx="12"/><rect x="420" y="30" width="120" height="76" rx="12"/><rect x="215" y="330" width="110" height="64" rx="12"/></g>
        <circle cx="120" cy="230" r="38" fill="#15404a" opacity=".8"/>
        <g fill="none" stroke="#2a3a7a" stroke-width="14" stroke-linecap="round"><path d="M-20 330 C120 300 240 250 340 220 S520 120 640 70"/><path d="M200 -20 C210 120 190 260 210 480"/></g>
        <path class="route" d="M30 430 C90 330 180 330 210 260 S300 230 340 200" fill="none" stroke="#19d3c5" stroke-width="5" stroke-linecap="round"/>
        <circle r="8" fill="#fff"><animateMotion dur="4s" repeatCount="indefinite" path="M30 430 C90 330 180 330 210 260 S300 230 340 200"/></circle>
        <circle class="ring" cx="340" cy="200" r="30" fill="#ff4f5e"/><circle class="ring r2" cx="340" cy="200" r="30" fill="#ff4f5e"/>
        <g class="pinb"><path d="M340 200c-15-18-24-30-24-43a24 24 0 1 1 48 0c0 13-9 25-24 43Z" fill="#ff4f5e"/><circle cx="340" cy="157" r="9" fill="#10193a"/></g>
      </svg>
      <div class="tag"><div><?= h(cfg('shop_name')) ?><small>Front of Children Park, Shahkot</small></div><span>Open in Google Maps →</span></div>
    </a>
  </div>
</section>

<section id="reviews" style="padding-top:0">
  <div class="wrap">
    <div class="eyebrow scroll">Google reviews</div>
    <h2 class="scroll">What customers say.</h2>
    <div class="rev scroll">
      <div>
        <div class="stars" aria-hidden="true"><?php for ($i = 0; $i < 5; $i++): ?><svg viewBox="0 0 24 24"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21l1.2-6.9-5-4.9 6.9-1L12 2Z"/></svg><?php endfor; ?></div>
        <h3>Read our reviews on Google</h3>
        <p>See what people say about buying from <?= h(cfg('shop_name')) ?>, or share your own experience after your visit.</p>
      </div>
      <div class="acts">
        <a class="btn btn-wa" href="<?= h(cfg('reviews_url') ?: maps_url()) ?>" target="_blank" rel="noopener">See all reviews</a>
        <a class="btn btn-line" href="<?= h(cfg('write_review_url') ?: maps_url()) ?>" target="_blank" rel="noopener">Write a review on Google</a>
      </div>
    </div>
  </div>
</section>

<section id="faq" style="padding-top:0">
  <div class="wrap">
    <div class="eyebrow scroll">Questions</div>
    <h2 class="scroll">Good to know.</h2>
    <div class="faq">
      <?php foreach ($faq as $f): ?>
      <details class="scroll"><summary><?= h($f[0]) ?></summary><p><?= h($f[1]) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<footer>
  <div class="mq" aria-hidden="true"><?php for ($i = 0; $i < 8; $i++): ?><span><?= h(cfg('shop_name')) ?></span><?php endfor; ?></div>
  <div class="wrap fine"><div>© <?= date('Y') ?> <?= h(cfg('shop_name')) ?>, Shahkot, Punjab</div><div>chudharymobile.com</div></div>
</footer>

<nav class="dock" aria-label="Quick navigation">
  <a class="l" href="#shop">Shop</a><a class="l" href="#flash">Flash</a><a class="l" href="#visit">Visit</a><a class="l" href="#reviews">Reviews</a>
  
  <a class="w" href="<?= h($general) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg viewBox="0 0 24 24"><use href="#wa"/></svg><span>WhatsApp</span></a>
</nav>
<a id="waGhost" href="<?= h($general) ?>" target="_blank" rel="noopener" hidden aria-hidden="true" tabindex="-1"></a>

<?php page_foot(); ?>
