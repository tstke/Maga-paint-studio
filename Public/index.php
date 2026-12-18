<?php
require __DIR__ . '/../app/bootstrap.php';
$recent = [];
try {
    $recent = query("(SELECT client_name name, colour_hex hex, created_at, CONCAT('report.php?id=', public_id) url FROM paint_plans WHERE owner_hash = ?) UNION ALL (SELECT mix_name, result_hex, created_at, CONCAT('mix.php?from=', public_id) FROM colour_mixes WHERE owner_hash = ?) ORDER BY created_at DESC LIMIT 6", [OWNER, OWNER])->fetchAll();
} catch (PDOException $ex) { error_log((string) $ex); }
$page = 'index';
require __DIR__ . '/../app/views/header.php';
?>
<h1>Plan the job. Mix the colour.</h1><p>Paint quantities and shade previews on your phone.</p>
<a class="btn" href="<?= e(BASE) ?>/plan.php">Plan a Painting Job</a><a class="btn" href="<?= e(BASE) ?>/mix.php">Mix a Colour</a>
<div class="grid"><div class="card"><h2>Plan</h2><p>Enter the job and get a printable report with litres and cost.</p></div><div class="card"><h2>MixColour</h2><p>Blend five base paints and get a litre recipe.</p></div></div>
<h2>How it works</h2><ol><li>Enter your measurements or base parts.</li><li>Check the result.</li><li>Save it and print when needed.</li></ol>
<h2>Recently saved</h2>
<?php if (!$recent) echo '<p class="card">Nothing saved yet. Start with a plan or a mix.</p>'; ?>
<div class="grid"><?php foreach ($recent as $r) echo '<a class="card" href="' . e(BASE . '/' . $r['url']) . '">' . swatch($r['hex']) . e($r['name']) . '</a>'; ?></div>
<p><a href="<?= e(BASE) ?>/saved.php">View more</a></p>
<?php require __DIR__ . '/../app/views/footer.php';
