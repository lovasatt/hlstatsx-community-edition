<?php

/**
 * PHPStan bootstrap for the HLstatsX:CE web frontend.
 *
 * Provides placeholder runtime constants, allowing static
 * analysis without a configured database or an installed
 * HLstatsX:CE instance.
 *
 * For static analysis only. Do not include in production code.
 */

define('IN_HLSTATS', true);
define('INCLUDE_PATH', './includes');
define('PAGE_PATH', './pages');
define('IMAGE_PATH', './hlstatsimg');
define('DB_TYPE', 'mysql');
define('DB_ADDR', '');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_NAME', '');
define('DB_PCONNECT', 0);

// Heatmap tooling (src/heatmaps) runtime constants, normally set by defineVar() in config.inc.php
define('TZ', 'UTC');
define('DB_HOST', 'localhost');
define('DB_PREFIX', 'hlstats');
define('HLXCE_WEB', '/var/www');
define('HEATMAP_GAME', 'cs2');
define('HEATMAP_SRC_DIR', './src');
define('HEATMAP_IMPORT_DIR', './import');

