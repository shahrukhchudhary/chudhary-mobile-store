<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Defaults, so an older config.php keeps working after an update
$GLOBALS['CFG'] = array_merge([
    'accessory_brands' => ['Anker', 'Belkin', 'Google', 'Samsung', 'Apple'],
    'accessory_types'  => ['Charger', 'Cable', 'Power bank', 'Earbuds', 'Case', 'Screen protector', 'Other'],
    'grades'           => ['Original', 'A Grade'],
    'site_url'         => 'https://chudharymobile.com',
    // opening hours, 24h format "HH:MM". Use null for a closed day.
    'hours'            => ['Mon' => ['10:00', '21:00'], 'Tue' => ['10:00', '21:00'], 'Wed' => ['10:00', '21:00'], 'Thu' => ['10:00', '21:00'],
                           'Fri' => ['10:00', '21:00'], 'Sat' => ['10:00', '21:00'], 'Sun' => ['10:00', '21:00']],
], require __DIR__ . '/config.php');

function cfg(string $k, $d = null) { return $GLOBALS['CFG'][$k] ?? $d; }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return (float)$n > 0 ? 'Rs ' . number_format((float)$n) : 'Ask for price'; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $pdo = new PDO('sqlite:' . $dir . '/store.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS products(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL, brand TEXT DEFAULT '', category TEXT DEFAULT 'Phone',
        price INTEGER NOT NULL, old_price INTEGER, description TEXT DEFAULT '',
        image TEXT DEFAULT '', available INTEGER DEFAULT 1,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    // add newer columns to databases created by earlier versions
    $cols = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('pta', $cols, true))     $pdo->exec("ALTER TABLE products ADD COLUMN pta TEXT DEFAULT ''");
    if (!in_array('image3d', $cols, true)) $pdo->exec("ALTER TABLE products ADD COLUMN image3d TEXT DEFAULT ''");
    if (!in_array('acc_type', $cols, true)) $pdo->exec("ALTER TABLE products ADD COLUMN acc_type TEXT DEFAULT ''");
    if (!in_array('grade', $cols, true))    $pdo->exec("ALTER TABLE products ADD COLUMN grade TEXT DEFAULT ''");
    if (!in_array('price_nonpta', $cols, true)) $pdo->exec("ALTER TABLE products ADD COLUMN price_nonpta INTEGER");
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT, name TEXT, phone TEXT, city TEXT, address TEXT, note TEXT,
        payment TEXT, items TEXT, total INTEGER, status TEXT DEFAULT 'New',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
    return $pdo;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok(): bool {
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string)$_POST['csrf']);
}

function norm_phone(string $p): string {
    $d = preg_replace('/\D+/', '', $p) ?? '';
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    if (str_starts_with($d, '0')) $d = '92' . substr($d, 1);
    return $d;
}
function wa_url(string $text, ?string $phone = null): string {
    return 'https://wa.me/' . ($phone ?: cfg('phone_intl')) . '?text=' . rawurlencode($text);
}
function site_url(string $path = ''): string { return rtrim((string)cfg('site_url'), '/') . '/' . ltrim($path, '/'); }
function slugify(string $t): string {
    $t = strtolower(trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', $t), '-'));
    return $t === '' ? 'product' : $t;
}
function product_url(array $p, bool $abs = false): string {
    $u = 'product.php?id=' . (int)$p['id'] . '&n=' . slugify((string)$p['name']);
    return $abs ? site_url($u) : $u;
}
/** PTA display info. 'Both' means the customer picks PTA or Non-PTA on the product page. */
function pta_both(array $p): bool { return ($p['pta'] ?? '') === 'Both'; }
function price_non(array $p): int { return (int)(!empty($p['price_nonpta']) ? $p['price_nonpta'] : $p['price']); }
function price_from(array $p): int { return pta_both($p) ? min((int)$p['price'], price_non($p)) : (int)$p['price']; }
function fmt_time(string $t): string { return ltrim(date('g:i a', strtotime($t)), '0'); }
function maps_url(): string {
    return cfg('maps_url') ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(cfg('shop_name') . ' Shahkot');
}
function map_embed_url(): string {
    return 'https://maps.google.com/maps?q=' . cfg('lat') . ',' . cfg('lng') . '&hl=en&z=17&output=embed';
}

/** Resize + store an uploaded product photo. Returns relative path or null. */
function save_image(array $f): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Photo upload failed. Try a smaller photo.');
    if ($f['size'] > 10 * 1024 * 1024) throw new RuntimeException('Photo is too large (max 10 MB).');
    $info = @getimagesize($f['tmp_name']);
    $ok = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!$info || !in_array($info[2], $ok, true)) throw new RuntimeException('Use a JPG, PNG or WebP photo.');
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $base = bin2hex(random_bytes(8));
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if (!$src) throw new RuntimeException('Could not read that photo.');
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $ex = @exif_read_data($f['tmp_name']);
            $rot = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0;
            if ($rot) { $r = imagerotate($src, $rot, 0); if ($r) $src = $r; }
        }
        $w = imagesx($src); $hh = imagesy($src);
        $s = min(1, 1000 / max($w, $hh));
        $nw = max(1, (int)round($w * $s)); $nh = max(1, (int)round($hh * $s));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
        imagejpeg($dst, "$dir/$base.jpg", 84);
        return "uploads/$base.jpg";
    }
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$base.$ext")) throw new RuntimeException('Could not save the photo.');
    return "uploads/$base.$ext";
}

function page_head(string $title, string $desc = '', string $bodyClass = '', array $x = []): void {
    $js = json_encode([
        'name' => cfg('shop_name'), 'phone' => cfg('phone_intl'), 'phoneShow' => cfg('phone_show'),
        'mapsUrl' => maps_url(),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
    $img   = $x['image'] ?? site_url('assets/og.jpg');
    $canon = $x['canonical'] ?? null;
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= h($title) ?></title>
<?php if (!empty($x['noindex'])): ?><meta name="robots" content="noindex,nofollow">
<?php else: ?><meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1">
<?php endif; ?>
<?php if ($desc): ?><meta name="description" content="<?= h($desc) ?>">
<?php endif; ?>
<?php if ($canon): ?><link rel="canonical" href="<?= h($canon) ?>">
<meta property="og:url" content="<?= h($canon) ?>">
<?php endif; ?>
<?php if (empty($x['noindex'])): ?><meta property="og:type" content="<?= h($x['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= h(cfg('shop_name')) ?>">
<meta property="og:locale" content="en_PK">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:image" content="<?= h($img) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($title) ?>">
<meta name="twitter:description" content="<?= h($desc) ?>">
<meta name="twitter:image" content="<?= h($img) ?>">
<meta name="geo.region" content="PK-PB"><meta name="geo.placename" content="Shahkot">
<meta name="geo.position" content="<?= h(cfg('lat') . ';' . cfg('lng')) ?>"><meta name="ICBM" content="<?= h(cfg('lat') . ', ' . cfg('lng')) ?>">
<?php endif; ?>
<meta name="theme-color" content="#0a0d1f">
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Unbounded:wght@300;500;700;900&family=Manrope:wght@400;500;700;800&display=swap">
<link rel="stylesheet" href="assets/style.css?v=<?= (int)@filemtime(__DIR__ . '/assets/style.css') ?>">
<script>window.SHOP = <?= $js ?>;</script>
</head>
<body class="<?= h($bodyClass) ?>">
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="wa" viewBox="0 0 24 24"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.95L2 22l5.2-1.5A9.9 9.9 0 1 0 12.04 2Zm0 18.1c-1.5 0-2.9-.4-4.1-1.1l-.3-.2-3 .9.9-2.9-.2-.3a8.1 8.1 0 1 1 6.7 3.6Zm4.5-6c-.25-.12-1.46-.72-1.69-.8-.23-.09-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06-.25-.12-1.04-.38-1.98-1.22-.73-.65-1.22-1.46-1.37-1.7-.14-.25-.02-.38.1-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.4-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07s.89 2.4 1.01 2.57c.12.16 1.75 2.67 4.24 3.75.59.26 1.05.41 1.41.52.6.19 1.13.16 1.56.1.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.28Z"/></symbol></svg>
<?php
}

function page_foot(): void {
    echo '<script src="assets/app.js?v=' . (int)@filemtime(__DIR__ . '/assets/app.js') . "\"></script>\n</body>\n</html>\n";
}
