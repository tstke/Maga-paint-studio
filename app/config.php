<?php
declare(strict_types=1);

// Read KEY=value pairs from .env (kept outside the web root and out of Git).
$envFile = dirname(__DIR__) . '/.env';
$env = is_readable($envFile) ? parse_ini_file($envFile, false, INI_SCANNER_RAW) : [];

ini_set('display_errors', ($env['APP_DEBUG'] ?? '0') === '1' ? '1' : '0');
ini_set('log_errors', '1');

return [
    'app_name' => 'MAGA Paint Studio',
    'base_url' => rtrim($env['BASE_URL'] ?? '', '/'),
    'db' => [
        'host' => $env['DB_HOST'] ?? 'localhost',
        'name' => $env['DB_NAME'] ?? 'maga_paint',
        'user' => $env['DB_USER'] ?? '',
        'pass' => $env['DB_PASS'] ?? '',
    ],
    // Placeholders: replace with the chosen supplier's figures.
    'coverage' => ['interior_wall' => 11, 'exterior_wall' => 10, 'ceiling' => 11, 'wood_trim' => 12, 'metal' => 12],
    'primer_coverage' => 10,
    'waste' => 1.10,
    'paint_prices' => [1 => 800, 4 => 2800, 20 => 12000],
    'primer_prices' => [1 => 600, 4 => 2200, 20 => 9500],
    'finish_multipliers' => ['matte' => 1.0, 'satin' => 1.0, 'eggshell' => 1.0, 'gloss' => 1.0],
];
