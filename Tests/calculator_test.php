<?php
require __DIR__ . '/../app/calculator.php';
$c = require __DIR__ . '/../app/config.php';
$x = estimate(12, 2, 'interior_wall', true, 'matte', $c);
$ok = $x['paint'] == 2.4 && $x['primer'] == 1.4 && $x['total'] == 3600 && array_sum(percents([1, 1, 1])) == 100;
echo $ok ? "PASS\n" : "FAIL\n";
exit($ok ? 0 : 1);
