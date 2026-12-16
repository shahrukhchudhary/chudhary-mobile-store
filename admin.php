<?php
require __DIR__ . '/inc.php';

$pwFile = __DIR__ . '/data/admin.json';
if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0755, true);
$hash   = is_file($pwFile) ? (json_decode((string)file_get_contents($pwFile), true)['hash'] ?? '') : '';
$authed = !empty($_SESSION['admin']);
$pdo    = db();

function flash(string $m, string $type = 'ok'): void { $_SESSION['flash'] = [$m, $type]; }
function go(string $to): never { header('Location: ' . $to); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if (!csrf_ok()) { flash('Session expired. Try again.', 'err'); go('admin.php'); }

    if ($a === 'setup' && !$hash) {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 8) { flash('Use at least 8 characters.', 'err'); go('admin.php'); }
        file_put_contents($pwFile, json_encode(['hash' => password_hash($pw, PASSWORD_DEFAULT)]));
        $_SESSION['admin'] = true; session_regenerate_id(true);
        flash('Password set. You are logged in.'); go('admin.php');
    }
    if ($a === 'login') {
        if ($hash && password_verify((string)($_POST['password'] ?? ''), $hash)) {
            $_SESSION['admin'] = true; session_regenerate_id(true); go('admin.php');
        }
        sleep(1); flash('Wrong password.', 'err'); go('admin.php');
    }
    if (!$authed) go('admin.php');

    if ($a === 'logout') { $_SESSION = []; session_destroy(); go('admin.php'); }

    if ($a === 'save_product') {
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim((string)($_POST['name'] ?? ''));
        $price = (int)preg_replace('/\D+/', '', (string)($_POST['price'] ?? '0'));
        $old   = (int)preg_replace('/\D+/', '', (string)($_POST['old_price'] ?? '0'));
        $brand = trim((string)($_POST['brand'] ?? ''));
        $cat   = ($_POST['category'] ?? 'Phone') === 'Accessory' ? 'Accessory' : 'Phone';
        $desc  = trim((string)($_POST['description'] ?? ''));
        $avail = isset($_POST['available']) ? 1 : 0;
        $pta   = in_array($_POST['pta'] ?? '', ['PTA', 'Non-PTA', 'Both'], true) ? $_POST['pta'] : '';
        if ($cat !== 'Phone') $pta = '';
        $pnon  = $pta === 'Both' ? (int)preg_replace('/\D+/', '', (string)($_POST['price_nonpta'] ?? '0')) : 0;
        $acc   = ($cat === 'Accessory' && in_array($_POST['acc_type'] ?? '', cfg('accessory_types', []), true)) ? $_POST['acc_type'] : '';
        $grade = ($cat === 'Accessory' && in_array($_POST['grade'] ?? '', cfg('grades', []), true)) ? $_POST['grade'] : '';
        if ($name === '') { flash('Name is required.', 'err'); go('admin.php' . ($id ? "?edit=$id" : '')); }
        try {
            $img  = save_image($_FILES['image']   ?? ['error' => UPLOAD_ERR_NO_FILE]);
            $img3 = save_image($_FILES['image3d'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $e) { flash($e->getMessage(), 'err'); go('admin.php' . ($id ? "?edit=$id" : '')); }
        $rm3 = isset($_POST['remove3d']);
        if ($id) {
            $cur = $pdo->prepare('SELECT image, image3d FROM products WHERE id=?'); $cur->execute([$id]);
            $row = $cur->fetch(PDO::FETCH_ASSOC) ?: ['image' => '', 'image3d' => ''];
            $prev = (string)$row['image']; $prev3 = (string)$row['image3d'];
            if ($img && $prev && is_file(__DIR__ . '/' . $prev)) @unlink(__DIR__ . '/' . $prev);
            $new3 = $img3 ?: ($rm3 ? '' : $prev3);
            if ($prev3 && $new3 !== $prev3 && is_file(__DIR__ . '/' . $prev3)) @unlink(__DIR__ . '/' . $prev3);
            $pdo->prepare('UPDATE products SET name=?,brand=?,category=?,pta=?,price_nonpta=?,acc_type=?,grade=?,price=?,old_price=?,description=?,image=?,image3d=?,available=? WHERE id=?')
                ->execute([$name, $brand, $cat, $pta, $pnon ?: null, $acc, $grade, $price, $old ?: null, $desc, $img ?: $prev, $new3, $avail, $id]);
            flash('Product updated.');
        } else {
            $pdo->prepare('INSERT INTO products(name,brand,category,pta,price_nonpta,acc_type,grade,price,old_price,description,image,image3d,available) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name, $brand, $cat, $pta, $pnon ?: null, $acc, $grade, $price, $old ?: null, $desc, $img ?: '', $img3 ?: '', $avail]);
            flash('Product added. It is live on the shop.');
        }
        go('admin.php');
    }
    if ($a === 'import_products') {
        $f = __DIR__ . '/import/import.json';
        $list = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
        if (!is_array($list)) { flash('Nothing to import.', 'err'); go('admin.php'); }
        $up = __DIR__ . '/uploads'; if (!is_dir($up)) mkdir($up, 0755, true);
        $have = array_map('strtolower', $pdo->query('SELECT name FROM products')->fetchAll(PDO::FETCH_COLUMN));
        $ins = $pdo->prepare('INSERT INTO products(name,brand,category,pta,price_nonpta,acc_type,grade,price,old_price,description,image,image3d,available) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,1)');
        $n = 0; $skip = 0;
        foreach ($list as $r) {
            $nm = trim((string)($r['name'] ?? ''));
            if ($nm === '' || in_array(strtolower($nm), $have, true)) { $skip++; continue; }
            $img = '';
            $src = __DIR__ . '/import/img/' . basename((string)($r['image'] ?? ''));
            if (!empty($r['image']) && is_file($src)) {
                $img = 'uploads/' . bin2hex(random_bytes(8)) . '.jpg';
                if (!@copy($src, __DIR__ . '/' . $img)) $img = '';
            }
            $pt = in_array($r['pta'] ?? '', ['PTA', 'Non-PTA', 'Both'], true) ? $r['pta'] : '';
            $ins->execute([$nm, (string)($r['brand'] ?? ''), ($r['category'] ?? 'Phone') === 'Accessory' ? 'Accessory' : 'Phone', $pt,
                !empty($r['price_nonpta']) ? (int)$r['price_nonpta'] : null, (string)($r['acc_type'] ?? ''), (string)($r['grade'] ?? ''),
                max(0, (int)($r['price'] ?? 0)), !empty($r['old_price']) ? (int)$r['old_price'] : null, (string)($r['description'] ?? ''), $img, '']);
            $have[] = strtolower($nm); $n++;
        }
        @rename($f, __DIR__ . '/import/import.done.json');
        flash("Imported $n products" . ($skip ? " ($skip skipped, already in your shop)" : '') . '. Now set each price, or leave 0 to show Ask for price.');
        go('admin.php');
    }
    if ($a === 'toggle') {
        $pdo->prepare('UPDATE products SET available = 1 - available WHERE id=?')->execute([(int)$_POST['id']]);
        go('admin.php');
    }
    if ($a === 'delete_product') {
        $id = (int)$_POST['id'];
        $cur = $pdo->prepare('SELECT image, image3d FROM products WHERE id=?'); $cur->execute([$id]);
        foreach (($cur->fetch(PDO::FETCH_NUM) ?: []) as $img)
            if ($img && is_file(__DIR__ . '/' . $img)) @unlink(__DIR__ . '/' . $img);
        $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
        flash('Product deleted.'); go('admin.php');
    }
    go('admin.php');
}

$fl = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
page_head('Admin | ' . cfg('shop_name'), '', 'admin', ['noindex' => true]);
?>
<header class="co-top">
  <div class="wrap">
    <a class="logo" href="index.php"><i></i><?= h(cfg('shop_name')) ?> admin</a>
    <?php if ($authed): ?>
    <form method="post" class="inl"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="logout"><button class="back" type="submit">Log out</button></form>
    <?php else: ?><a class="back" href="index.php">← Shop</a><?php endif; ?>
  </div>
</header>
<main class="wrap adm">
<?php if ($fl): ?><div class="<?= $fl[1] === 'err' ? 'err' : 'okmsg' ?>" role="status"><?= h($fl[0]) ?></div><?php endif; ?>

<?php if (!$authed): ?>
  <form method="post" class="login">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <?php if (!$hash): ?>
      <div class="eyebrow">First time</div><h1>Set your admin password</h1>
      <p class="lead">Choose a password you do not use anywhere else. You will use it to add products and manage your products.</p>
      <input type="hidden" name="action" value="setup">
      <label>New password (8+ characters)<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
      <button class="btn btn-add big" type="submit">Save password</button>
    <?php else: ?>
      <div class="eyebrow">Admin</div><h1>Log in</h1>
      <input type="hidden" name="action" value="login">
      <label>Password<input type="password" name="password" required autocomplete="current-password" autofocus></label>
      <button class="btn btn-add big" type="submit">Log in</button>
    <?php endif; ?>
  </form>

<?php else:
?>

<?php
  $edit = null;
  if (isset($_GET['edit'])) { $q = $pdo->prepare('SELECT * FROM products WHERE id=?'); $q->execute([(int)$_GET['edit']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
  $rows = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
  $brands = cfg('brands', []); $accBrands = cfg('accessory_brands', []);
  $impF = __DIR__ . '/import/import.json';
  $impN = is_file($impF) ? count((array)json_decode((string)file_get_contents($impF), true)) : 0;
?>
  <?php if ($impN): ?>
  <section class="pform" style="border:2px dashed var(--coral)">
    <h2>Import <?= (int)$impN ?> products</h2>
    <p class="lead">A product file is ready on your site. Tap Import to add them all. Products already in your shop are skipped.</p>
    <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="import_products"><button class="btn btn-add big" type="submit">Import <?= (int)$impN ?> products</button></form>
  </section>
  <?php endif; ?>
  <section class="pform">
    <h2><?= $edit ? 'Edit product' : 'Add a product' ?></h2>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="save_product">
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="two">
        <label>Name<input name="name" required placeholder="Samsung Galaxy A55 8/256" value="<?= h($edit['name'] ?? '') ?>"></label>
        <label>Brand
          <select name="brand" id="fBrand">
            <option value="">None</option>
            <?php foreach (array_unique(array_merge($brands, $accBrands)) as $b): ?><option <?= ($edit['brand'] ?? '') === $b ? 'selected' : '' ?>><?= h($b) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="two">
        <label>Type
          <select name="category" id="fCat"><option value="Phone" <?= ($edit['category'] ?? '') === 'Phone' ? 'selected' : '' ?>>Phone</option><option value="Accessory" <?= ($edit['category'] ?? '') === 'Accessory' ? 'selected' : '' ?>>Accessory</option></select>
        </label>
        <label id="fPtaWrap">PTA status (phones)
          <select name="pta">
            <option value="">Not set</option>
            <option value="PTA" <?= ($edit['pta'] ?? '') === 'PTA' ? 'selected' : '' ?>>PTA approved</option>
            <option value="Non-PTA" <?= ($edit['pta'] ?? '') === 'Non-PTA' ? 'selected' : '' ?>>Non-PTA</option>
            <option value="Both" <?= ($edit['pta'] ?? '') === 'Both' ? 'selected' : '' ?>>PTA and Non-PTA (customer chooses)</option>
          </select>
        </label>
      </div>
      <div class="two" id="fAccWrap">
        <label>Accessory category
          <select name="acc_type"><option value="">Not set</option>
            <?php foreach (cfg('accessory_types', []) as $t): ?><option <?= ($edit['acc_type'] ?? '') === $t ? 'selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Grade (e.g. Apple charger)
          <select name="grade"><option value="">Not set</option>
            <?php foreach (cfg('grades', []) as $g): ?><option <?= ($edit['grade'] ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="two">
        <label>Price (Rs). Use 0 to show "Ask for price"<input name="price" inputmode="numeric" placeholder="85000" value="<?= h($edit['price'] ?? '') ?>"></label>
        <label>Old price, if on sale (Rs, optional)<input name="old_price" inputmode="numeric" value="<?= h($edit['old_price'] ?? '') ?>"></label>
      </div>
      <div class="two" id="fNonWrap" style="display:none">
        <label>Non-PTA price (Rs)<input name="price_nonpta" inputmode="numeric" placeholder="Price if the customer picks Non-PTA" value="<?= h($edit['price_nonpta'] ?? '') ?>"></label>
        <p class="hint" style="align-self:end;margin:0;opacity:.7;font-size:13px">With "PTA and Non-PTA", the Price box above is the PTA price.</p>
      </div>
      <div class="two">
        <label>Photo<input type="file" name="image" accept="image/*"></label>
        <label>3D image (optional)<input type="file" name="image3d" accept="image/*"></label>
      </div>
      <?php if (!empty($edit['image']) || !empty($edit['image3d'])): ?>
        <p class="fine2">
          <?php if (!empty($edit['image'])): ?>Photo: <img class="thumbs" src="<?= h($edit['image']) ?>" alt=""> <?php endif; ?>
          <?php if (!empty($edit['image3d'])): ?> 3D: <img class="thumbs" src="<?= h($edit['image3d']) ?>" alt=""> <label class="radio" style="display:inline-flex;margin:6px 0 0"><input type="checkbox" name="remove3d" value="1"><span>Remove 3D image</span></label><?php endif; ?>
          <br>Choose a new file only to replace it.
        </p>
      <?php endif; ?>
      <p class="fine2">With a 3D image, customers can switch between "3D" and "Photo" on the shop.</p>
      <label>Details (optional)<textarea name="description" rows="2" placeholder="Storage, RAM, colour, warranty"><?= h($edit['description'] ?? '') ?></textarea></label>
      <label class="radio"><input type="checkbox" name="available" value="1" <?= (!$edit || $edit['available']) ? 'checked' : '' ?>><span>In stock (shown as available)</span></label>
      <div class="acts-row">
        <button class="btn btn-add" type="submit"><?= $edit ? 'Save changes' : 'Add product' ?></button>
        <?php if ($edit): ?><a class="btn btn-line" href="admin.php">Cancel</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section>
    <h2>All products (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?><p class="lead">No products yet. Add your first one above.</p><?php endif; ?>
    <div class="plist">
    <?php foreach ($rows as $p): ?>
      <div class="prow">
        <div class="pth"><?php if ($p['image']): ?><img src="<?= h($p['image']) ?>" alt=""><?php else: ?>📱<?php endif; ?></div>
        <div class="pi"><b><?= h($p['name']) ?></b><small><?= h($p['brand'] ?: $p['category']) ?><?= !empty($p['pta']) ? ' · ' . h($p['pta']) : '' ?><?= !empty($p['acc_type']) ? ' · ' . h($p['acc_type']) : '' ?><?= !empty($p['grade']) ? ' · ' . h($p['grade']) : '' ?> · <?= money($p['price']) ?> · <?= $p['available'] ? 'In stock' : 'Sold out' ?><?= !empty($p['image3d']) ? ' · 3D' : '' ?></small></div>
        <div class="pa">
          <a class="btn btn-line btn-sm" href="admin.php?edit=<?= (int)$p['id'] ?>">Edit</a>
          <form method="post" class="inl"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-line btn-sm" type="submit"><?= $p['available'] ? 'Mark sold out' : 'Mark in stock' ?></button></form>
          <form method="post" class="inl" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </section>

<?php endif; ?>
<script>
(function(){
  var cat=document.getElementById('fCat'),pta=document.getElementById('fPtaWrap'),acc=document.getElementById('fAccWrap'),br=document.getElementById('fBrand');
  if(!cat||!br)return;
  var L={Phone:<?= json_encode(array_values(cfg('brands', []))) ?>,Accessory:<?= json_encode(array_values(cfg('accessory_brands', []))) ?>};
  function fill(keep){
    var cur=keep||br.value, list=L[cat.value]||[];
    br.innerHTML='<option value="">None</option>'+list.map(function(b){return '<option>'+b+'</option>'}).join('');
    if(cur&&list.indexOf(cur)<0){var o=document.createElement('option');o.textContent=cur;br.appendChild(o)}
    br.value=cur||'';
  }
  var ptaSel=document.querySelector('select[name=pta]'),non=document.getElementById('fNonWrap');
  function u(){var p=cat.value==='Phone';pta.style.display=p?'':'none';acc.style.display=p?'none':'';if(non)non.style.display=(p&&ptaSel&&ptaSel.value==='Both')?'':'none';}
  if(ptaSel)ptaSel.addEventListener('change',u);
  cat.addEventListener('change',function(){fill('');u();});
  fill(br.value);u();
})();
</script>
</main>
<?php page_foot(); ?>
