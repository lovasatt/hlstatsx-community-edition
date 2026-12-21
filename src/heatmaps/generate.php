#!/usr/bin/env php
<?php
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

error_reporting(E_ALL);

if (!is_file(__DIR__ . '/config.inc.php')) {
    die("[FATAL ERROR] config.inc.php not found. Copy config.inc.example.php to config.inc.php and edit it.\n");
}
require_once __DIR__ . '/config.inc.php';

foreach (['HEATMAP_GAME', 'HEATMAP_SRC_DIR', 'HEATMAP_IMPORT_DIR'] as $hlx_const) {
    if (!defined($hlx_const)) {
        die("[FATAL ERROR] config.inc.php is outdated: $hlx_const is missing. Copy config.inc.example.php to config.inc.php again and carry your values over.\n");
    }
}

require_once __DIR__ . '/heatmap.class.php';

Heatmap::init();

$mapinfo = Env::get('mapinfo') ?? [];
$success = 0;
$skipped = 0;
$failed = 0;

foreach ($mapinfo as $game => $gameconf) {
    foreach ($gameconf as $map => $data) {
        $res = Heatmap::generate($game, $map, "kill");
        if ($res === Heatmap::STATUS_SUCCESS) {
            $success++;
        } elseif ($res === Heatmap::STATUS_SKIPPED) {
            $skipped++;
        } else {
            $failed++;
        }
    }
}

show::Event("SUMMARY", "Done! Generated: $success, Skipped/Empty: $skipped, Errors: $failed.", 1);

exit($failed > 0 ? 1 : 0);
