<?php
require __DIR__ . '/../app/bootstrap.php';
$keys = ['white','black','red','yellow','blue'];
$parts = array_fill_keys($keys, 0); $name = ''; $total = '1'; $errors = [];
if ($from = get('from')) {
    $r = query('SELECT * FROM colour_mixes WHERE public_id = ? AND owner_hash = ?', [$from, OWNER])->fetch();
    if ($r) { $name = $r['mix_name']; $total = $r['total_litres']; foreach ($keys as $k) $parts[$k] = (int) $r["parts_$k"]; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post('name'); $total = post('total');
    foreach ($keys as $k) {
        $p = post($k);
        if (ctype_digit($p) && (int) $p <= 100) $parts[$k] = (int) $p; else $errors[$k] = ucfirst($k) . ' must be a whole number from 0 to 100.';
    }
    if (length($name) < 2 || length($name) > 60) $errors['name'] = 'Enter a mix name (2 to 60 characters).';
    if (!is_numeric($total) || $total < 0.1 || $total > 1000) $errors['total'] = 'Total volume must be 0.1 to 1000 L.';
    if (!array_sum($parts)) $errors['parts'] = 'Add at least one base paint.';
    if (!$errors) {
        try {
            guard_save();
            query('INSERT INTO colour_mixes (public_id,owner_hash,mix_name,parts_white,parts_black,parts_red,parts_yellow,parts_blue,total_litres,result_hex) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [bin2hex(random_bytes(16)), OWNER, $name, ...array_values($parts), round((float) $total, 1), mix_hex($parts)]);
            go('/saved.php?tab=mixes&saved=1');
        } catch (PDOException $ex) { error_log((string) $ex); $errors['form'] = 'Could not save. Your entries are kept, so please try again.'; }
    }
}
$page = 'mix'; $title = 'MixColour';
require __DIR__ . '/../app/views/header.php';
$sum = array_sum($parts); $hex = $sum ? mix_hex($parts) : '#F4F4F0';
?>
<h1>Mix a colour</h1>
<?php if ($errors): ?><div class="card err" id="errors" tabindex="-1" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post" id="mixform" class="grid">
<div><?= csrf_field() ?><input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
<?php foreach ($keys as $k): ?>
<label><?= ucfirst($k) ?> (parts)<input type="range" min="0" max="100" value="<?= $parts[$k] ?>" data-pair="<?= $k ?>" aria-label="<?= $k ?> slider"><input type="number" name="<?= $k ?>" min="0" max="100" value="<?= $parts[$k] ?>" data-pair="<?= $k ?>"></label>
<?php endforeach; ?></div>
<div><?= swatch($hex, 'shade') ?>
<p><strong id="hex"><?= e($hex) ?></strong> <span id="rgb"></span></p><button type="button" class="alt" id="copy">Copy HEX</button>
<pre id="recipe" aria-live="polite"><?php if ($sum) foreach (percents($parts) as $k => $pc) if ($pc) echo e("$k: $pc%, " . round((float) $total * $pc / 100, 3) . " L\n"); ?></pre>
<p>Screen preview is approximate. Pigment strength, finish and lighting change the result. Mix a small test batch first.</p>
<label>Mix name<input name="name" required minlength="2" maxlength="60" value="<?= e($name) ?>"></label>
<label>Total volume (L)<input type="number" name="total" step="0.1" min="0.1" max="1000" required value="<?= e($total) ?>"></label>
<button type="submit" id="save">Save mix</button><button type="reset" class="alt">Clear mix</button></div>
</form>
<?php require __DIR__ . '/../app/views/footer.php';
