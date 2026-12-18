<?php
require __DIR__ . '/../app/bootstrap.php';
$r = query('SELECT * FROM paint_plans WHERE public_id = ? AND owner_hash = ?', [get('id'), OWNER])->fetch();
if (!$r) { require __DIR__ . '/404.php'; exit; }
$b = json_decode($r['cost_breakdown'], true);
$page = 'report'; $title = 'Paint Plan Report';
require __DIR__ . '/../app/views/header.php';
$rgb = implode(', ', sscanf($r['colour_hex'], '#%02x%02x%02x'));
$steps = [];
foreach (['cleaning'=>'Clean the surface and let it dry.','patching'=>'Patch holes and cracks; let filler set.','sanding'=>'Sand smooth and remove dust.','priming'=>'Apply primer and let it dry as the tin label says.'] as $k => $s) if ($r["prep_$k"]) $steps[] = $s;
for ($i = 1; $i <= $r['coats']; $i++) $steps[] = "Apply coat $i. Follow the tin label for drying time.";
?>
<h1>Paint Plan Report</h1>
<p><strong><?= e($r['client_name']) ?></strong><br>Ref <?= e(strtoupper(substr($r['public_id'], 0, 8))) ?>, <?= e(date('j M Y', strtotime($r['created_at']))) ?><br>
<?= e(ucfirst(str_replace('_', ' ', $r['surface_type']))) ?>, <?= e($r['area_m2']) ?> m², <?= e($r['coats']) ?> coat(s), <?= e($r['finish']) ?></p>
<?= swatch($r['colour_hex']) ?>
<p><?= e($r['colour_name']) ?> <?= e($r['colour_hex']) ?>, RGB <?= e($rgb) ?></p>
<div class="card"><h2>Materials (estimate only)</h2>
<?php foreach (['paint'=>'Paint','primer'=>'Primer'] as $k => $n) {
    if (!$b[$k]) continue;
    echo "<p><strong>$n: " . e($r["{$k}_litres"]) . ' L</strong><br>';
    foreach ($b[$k]['tins'] as $size => $q) if ($q) echo e("$q × $size L at KES " . number_format($b["{$k}_prices"][$size])) . '<br>';
    echo 'Subtotal KES ' . number_format($b[$k]['cost']) . '</p>';
} ?>
<p><strong>Total KES <?= number_format((float) $r['cost_total']) ?></strong></p>
<p>Paint coverage used: <?= e($r['coverage_used']) ?> m² per litre per coat, plus waste allowance.</p></div>
<h2>Steps</h2><ol><?php foreach ($steps as $s) echo '<li>' . e($s) . '</li>'; ?></ol>
<?php if ($r['notes']) echo '<h2>Notes</h2><p>' . nl2br(e($r['notes'])) . '</p>'; ?>
<div class="noprint"><button type="button" id="print">Print / Save as PDF</button>
<a class="btn alt" href="<?= e(BASE) ?>/plan.php">New plan</a><a class="btn alt" href="<?= e(BASE) ?>/plan.php?from=<?= e($r['public_id']) ?>">Duplicate</a>
<form method="post" action="<?= e(BASE) ?>/saved.php" data-confirm="Delete this plan?"><?= csrf_field() ?><input type="hidden" name="type" value="plans"><input type="hidden" name="id" value="<?= e($r['public_id']) ?>"><button type="submit" class="danger">Delete</button></form></div>
<?php require __DIR__ . '/../app/views/footer.php';
