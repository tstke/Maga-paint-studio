<?php
require __DIR__ . '/../app/bootstrap.php';
$types = ['plans'=>['paint_plans','client_name','report.php?id=','plan.php?from=','colour_hex'], 'mixes'=>['colour_mixes','mix_name','mix.php?from=','mix.php?from=','result_hex']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $t = isset($types[post('type')]) ? post('type') : 'plans';
    query("DELETE FROM {$types[$t][0]} WHERE public_id = ? AND owner_hash = ?", [post('id'), OWNER]);
    go("/saved.php?tab=$t");
}
$tab = isset($types[get('tab')]) ? get('tab') : 'plans';
[$table, $col, $open, $dup, $hexcol] = $types[$tab];
$q = get('q'); $order = get('sort') === 'old' ? 'ASC' : 'DESC'; $n = max(1, min(10000, (int) get('p')));
$rows = query("SELECT * FROM $table WHERE owner_hash = ? AND $col LIKE ? ORDER BY created_at $order, id $order LIMIT 13 OFFSET " . (($n - 1) * 12), [OWNER, '%' . addcslashes($q, '%_\\') . '%'])->fetchAll();
$page = 'saved'; $title = 'Saved jobs';
require __DIR__ . '/../app/views/header.php';
$link = fn(array $x) => e(BASE . '/saved.php?' . http_build_query($x + ['tab'=>$tab,'q'=>$q,'sort'=>get('sort')]));
?>
<h1>Saved jobs</h1>
<nav><a href="?tab=plans"<?= $tab === 'plans' ? ' aria-current="true"' : '' ?>>Plans</a><a href="?tab=mixes"<?= $tab === 'mixes' ? ' aria-current="true"' : '' ?>>Mixes</a></nav>
<form><input type="hidden" name="tab" value="<?= $tab ?>"><label>Search by name<input name="q" value="<?= e($q) ?>"></label>
<label>Sort<select name="sort"><option value="new">Newest</option><option value="old"<?= $order === 'ASC' ? ' selected' : '' ?>>Oldest</option></select></label><button type="submit">Apply</button></form>
<?php if (!$rows) echo '<p class="card">Nothing here yet. <a href="' . e(BASE) . '/plan.php">Plan a job</a> or <a href="' . e(BASE) . '/mix.php">mix a colour</a>.</p>'; ?>
<div class="grid"><?php foreach (array_slice($rows, 0, 12) as $r): ?>
<article class="card"><?= swatch($r[$hexcol]) ?><h2><?= e($r[$col]) ?></h2>
<p><?= e(date('j M Y', strtotime($r['created_at']))) ?>, <?= $tab === 'plans' ? e($r['area_m2']) . ' m², KES ' . number_format((float) $r['cost_total']) : e($r['total_litres']) . ' L, ' . e($r['result_hex']) ?></p>
<a class="btn" href="<?= e(BASE . "/$open" . $r['public_id']) ?>">Open</a><a class="btn alt" href="<?= e(BASE . "/$dup" . $r['public_id']) ?>">Duplicate</a>
<form method="post" data-confirm="Delete this item?"><?= csrf_field() ?><input type="hidden" name="type" value="<?= $tab ?>"><input type="hidden" name="id" value="<?= e($r['public_id']) ?>"><button type="submit" class="danger">Delete</button></form></article>
<?php endforeach; ?></div>
<?php if ($n > 1) echo '<a class="btn alt" href="' . $link(['p'=>$n - 1]) . '">Previous</a>';
if (count($rows) > 12) echo '<a class="btn alt" href="' . $link(['p'=>$n + 1]) . '">Next</a>';
require __DIR__ . '/../app/views/footer.php';
