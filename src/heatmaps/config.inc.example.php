<?php
function iniSet(string $name, mixed $default): void {
    // PHP 8 Fix: Check strictly for false to allow '0' values
    $env = getenv($name);
    $value = ($env !== false) ? $env : $default;
    ini_set($name, (string)$value);
}

function defineVar(string $name, mixed $default): void {
    // PHP 8 Fix: Check strictly for false to allow '0' values from env
    $env = getenv($name);
    $value = ($env !== false) ? $env : $default;

    // Fix string 'false' becoming true for boolean when using settype
    // PHP 8 Safe comparison
    if (gettype($default) === 'boolean' && is_string($value) && strtolower($value) === 'false') {
        $value = false;
    }

    settype($value, gettype($default));
    define($name, $value);
}

error_reporting(E_ALL);
iniSet("memory_limit", "512M");
iniSet("max_execution_time", "0");

defineVar('TZ',		'Europe/Budapest');
defineVar('DB_HOST',	'localhost');
defineVar('DB_USER',	'');
defineVar('DB_PASS',	'');
defineVar('DB_NAME',	'');
defineVar('HLXCE_WEB',	'/path/to/where/you/have/your/hlstats/web');
defineVar('HUD_URL',	'http://www.hlxcommunity.com');
defineVar('OUTPUT_SIZE',	'medium');

// Map import only (heatmapper.php). generate.php renders all visible games from the database
// regardless of engine, and ignores HEATMAP_GAME and HEATMAP_IMPORT_DIR.
// HEATMAP_GAME       - realgame code (hlstats_Games.realgame) that heatmapper.php imports new maps for
// HEATMAP_IMPORT_DIR - folder with the Valve overview .txt and radar .png files to import
// HEATMAP_SRC_DIR    - radar and brush images, read by both scripts; heatmapper.php writes <dir>/<HEATMAP_GAME>/<map>.jpg
defineVar('HEATMAP_GAME',	'cs2');
defineVar('HEATMAP_SRC_DIR',	__DIR__ . '/src');
defineVar('HEATMAP_IMPORT_DIR',	__DIR__ . '/import');

defineVar('DB_PREFIX',	'hlstats');
defineVar('KILL_LIMIT',	10000);
defineVar('DEBUG', 1);

date_default_timezone_set(in_array(TZ, timezone_identifiers_list(), true) ? TZ : 'UTC');
