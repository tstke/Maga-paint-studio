<?php
declare(strict_types=1);
function round_up(float $v): float { return ceil(round($v, 4) * 10) / 10; }

// Cheapest tin combination; on a tie, the least surplus.
function tins(float $litres, array $p): array {
    $best = null;
    for ($a = 0; $a <= (int) ceil($litres / 20); $a++) {
        $r = max(0, $litres - 20 * $a);
        for ($b = 0; $b <= (int) ceil($r / 4); $b++) {
            $c = (int) ceil(round(max(0, $r - 4 * $b), 4));
            $x = ['tins' => [20 => $a, 4 => $b, 1 => $c], 'cost' => $a * $p[20] + $b * $p[4] + $c * $p[1], 'size' => 20 * $a + 4 * $b + $c];
            if (!$best || [$x['cost'], $x['size']] < [$best['cost'], $best['size']]) $best = $x;
        }
    }
    return $best;
}

function estimate(float $area, int $coats, string $surface, bool $priming, string $finish, array $c): array {
    $cover = $c['coverage'][$surface];
    $paint = round_up($area * $coats / $cover * $c['waste']);
    $primer = $priming ? round_up($area / $c['primer_coverage'] * $c['waste']) : 0.0;
    $prices = array_map(fn($v) => $v * $c['finish_multipliers'][$finish], $c['paint_prices']);
    $p = tins($paint, $prices);
    $q = $priming ? tins($primer, $c['primer_prices']) : null;
    return ['coverage' => $cover, 'paint' => $paint, 'primer' => $primer,
        'total' => $p['cost'] + ($q['cost'] ?? 0),
        'breakdown' => ['paint' => $p, 'primer' => $q, 'paint_prices' => $prices, 'primer_prices' => $c['primer_prices']]];
}

// Weighted geometric mean in linear light.
function mix_hex(array $parts): string {
    $base = ['F4F4F0', '222222', 'C8202F', 'F7D308', '1F4FA8'];
    $sum = array_sum($parts);
    $out = '#';
    for ($ch = 0; $ch < 3; $ch++) {
        $log = 0.0;
        foreach (array_values($parts) as $i => $part) {
            $s = hexdec(substr($base[$i], $ch * 2, 2)) / 255;
            $lin = $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
            $log += $part / $sum * log(max(0.02, $lin));
        }
        $m = exp($log);
        $s = $m <= 0.0031308 ? $m * 12.92 : 1.055 * $m ** (1 / 2.4) - 0.055;
        $out .= sprintf('%02X', (int) round($s * 255));
    }
    return $out;
}

// Percentages that total exactly 100.0 (largest remainder).
function percents(array $parts): array {
    $sum = array_sum($parts);
    $raw = array_map(fn($p) => $p * 1000 / $sum, $parts);
    $out = array_map(fn($r) => (int) floor($r), $raw);
    $rem = [];
    foreach ($raw as $k => $r) $rem[$k] = $r - $out[$k];
    arsort($rem);
    foreach (array_slice(array_keys($rem), 0, 1000 - array_sum($out)) as $k) $out[$k]++;
    return array_map(fn($v) => $v / 10, $out);
}
