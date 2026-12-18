<?php
require __DIR__ . '/../app/bootstrap.php';
$surfaces = ['interior_wall'=>'Interior wall','exterior_wall'=>'Exterior wall','ceiling'=>'Ceiling','wood_trim'=>'Wood / trim','metal'=>'Metal'];
$finishes = ['matte','satin','eggshell','gloss'];
$preps = ['cleaning','patching','sanding','priming'];
$v = ['client'=>'','surface'=>'interior_wall','mode'=>'dims','length'=>'','width'=>'','area'=>'','coats'=>'2','hex'=>'#B4441F','colour_name'=>'','finish'=>'matte','notes'=>''];
$prep = []; $errors = [];

if ($from = get('from')) {
    $r = query('SELECT * FROM paint_plans WHERE public_id = ? AND owner_hash = ?', [$from, OWNER])->fetch();
    if ($r) {
        $v = ['client'=>$r['client_name'],'surface'=>$r['surface_type'],'mode'=>$r['length_m'] ? 'dims' : 'area','length'=>$r['length_m'],'width'=>$r['width_m'],'area'=>$r['area_m2'],'coats'=>$r['coats'],'hex'=>$r['colour_hex'],'colour_name'=>$r['colour_name'],'finish'=>$r['finish'],'notes'=>$r['notes']];
        foreach ($preps as $p) if ($r["prep_$p"]) $prep[] = $p;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $prep = array_values(array_intersect($preps, (array) ($_POST['prep'] ?? [])));
    $num = fn($x, $min, $max) => is_numeric($x) && $x >= $min && $x <= $max;
    if (length($v['client']) < 2 || length($v['client']) > 100) $errors['client'] = 'Enter a client or project name (2 to 100 characters).';
    if (!isset($surfaces[$v['surface']])) $errors['surface'] = 'Choose a surface.';
    $l = $w = null; $area = 0.0;
    if ($v['mode'] === 'area') {
        if ($num($v['area'], 0.1, 10000)) $area = (float) $v['area']; else $errors['area'] = 'Area must be 0.1 to 10000 m².';
    } elseif ($v['mode'] === 'dims' && $num($v['length'], 0.1, 1000) && $num($v['width'], 0.1, 1000)) {
        $l = (float) $v['length']; $w = (float) $v['width']; $area = round($l * $w, 2);
        if ($area > 10000) $errors['length'] = 'The area cannot exceed 10000 m².';
    } else $errors['length'] = 'Length and width must each be 0.1 to 1000 m.';
    if (!in_array($v['coats'], ['1','2','3'], true)) $errors['coats'] = 'Choose 1, 2 or 3 coats.';
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/D', $v['hex'])) $errors['hex'] = 'Use a colour like #B4441F.';
    if (length($v['colour_name']) > 60) $errors['colour_name'] = 'Colour name is limited to 60 characters.';
    if (!in_array($v['finish'], $finishes, true)) $errors['finish'] = 'Choose a finish.';
    if (length(str_replace("\r", '', $v['notes'])) > 1000) $errors['notes'] = 'Notes are limited to 1000 characters.';
    if (!$errors) {
        try {
            guard_save();
            $x = estimate($area, (int) $v['coats'], $v['surface'], in_array('priming', $prep, true), $v['finish'], $config);
            $id = bin2hex(random_bytes(16));
            query('INSERT INTO paint_plans (public_id,owner_hash,client_name,surface_type,length_m,width_m,area_m2,coats,prep_patching,prep_sanding,prep_priming,prep_cleaning,colour_hex,colour_name,finish,notes,coverage_used,paint_litres,primer_litres,cost_total,cost_breakdown) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$id, OWNER, $v['client'], $v['surface'], $l, $w, $area, (int) $v['coats'], (int) in_array('patching', $prep), (int) in_array('sanding', $prep), (int) in_array('priming', $prep), (int) in_array('cleaning', $prep), strtoupper($v['hex']), $v['colour_name'], $v['finish'], $v['notes'], $x['coverage'], $x['paint'], $x['primer'], $x['total'], json_encode($x['breakdown'])]);
            go("/report.php?id=$id&saved=1");
        } catch (PDOException $ex) { error_log((string) $ex); $errors['form'] = 'Could not save. Your entries are kept, so please try again.'; }
    }
}
$page = 'plan'; $title = 'Plan a job';
require __DIR__ . '/../app/views/header.php';
$err = fn($k) => isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : '';
$field = fn($k, $label, $attrs) => "<label>$label<input name=\"$k\" value=\"" . e($v[$k]) . "\" $attrs></label>" . $err($k);
?>
<h1>Plan a painting job</h1>
<?php if ($errors): ?><div class="card err" id="errors" tabindex="-1" role="alert"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>
<form method="post" id="planform" data-rates="<?= e(json_encode(['coverage'=>$config['coverage'],'waste'=>$config['waste']])) ?>">
<?= csrf_field() ?><input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
<fieldset><legend>Job</legend><?= $field('client', 'Client or project name', 'required minlength="2" maxlength="100"') ?></fieldset>
<fieldset><legend>Surface</legend>
<label>Surface type<select name="surface"><?php foreach ($surfaces as $k => $n) echo "<option value=\"$k\"" . ($v['surface'] === $k ? ' selected' : '') . ">$n</option>"; ?></select></label>
<?php foreach (['dims'=>'Length × width','area'=>'Direct area'] as $k => $n) echo "<label><input type=\"radio\" name=\"mode\" value=\"$k\"" . ($v['mode'] === $k ? ' checked' : '') . "> $n</label>"; ?>
<div id="dims"><?= $field('length', 'Length (m)', 'type="number" step="any" min="0.1" max="1000"') . $field('width', 'Width (m)', 'type="number" step="any" min="0.1" max="1000"') ?></div>
<div id="direct"><?= $field('area', 'Area (m²)', 'type="number" step="any" min="0.1" max="10000"') ?></div>
<p>Coats</p><?php foreach ([1,2,3] as $n) echo "<label><input type=\"radio\" name=\"coats\" value=\"$n\" required" . ($v['coats'] == $n ? ' checked' : '') . "> $n</label>"; ?>
<p>Preparation</p><?php foreach ($preps as $p) echo "<label><input type=\"checkbox\" name=\"prep[]\" value=\"$p\"" . (in_array($p, $prep) ? ' checked' : '') . '> ' . ucfirst($p) . '</label>'; ?>
</fieldset>
<fieldset><legend>Finish</legend>
<label>Target colour<input type="color" name="picker" value="<?= e($v['hex']) ?>"></label>
<?= $field('hex', 'Hex code', 'required pattern="#[0-9A-Fa-f]{6}"') . $field('colour_name', 'Colour name (optional)', 'maxlength="60"') ?>
<label>Finish<select name="finish"><?php foreach ($finishes as $n) echo "<option value=\"$n\"" . ($v['finish'] === $n ? ' selected' : '') . '>' . ucfirst($n) . '</option>'; ?></select></label>
<label>Notes or site access<textarea name="notes" maxlength="1000" rows="4"><?= e($v['notes']) ?></textarea></label><span id="count"></span>
</fieldset>
<p id="live" class="card" aria-live="polite"></p>
<button type="submit">Generate plan</button><button type="reset" class="alt">Reset form</button>
</form>
<?php require __DIR__ . '/../app/views/footer.php';
