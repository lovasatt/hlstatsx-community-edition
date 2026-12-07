<?php
// Send visitors to the web installer only while install.php exists and no database
// is configured. An unreachable database never re-opens the installer.
define('IN_HLSTATS', true);

$hlx_install = __DIR__ . '/install.php';
$hlx_config  = __DIR__ . '/config.php';

if (is_file($hlx_install)) {
    $unconfigured = true;
    if (is_file($hlx_config)) {
        require_once $hlx_config; // defineVar() honours Docker/environment overrides
        $unconfigured = (!defined('DB_USER') || !defined('DB_NAME') || DB_USER === '' || DB_NAME === '');
    }
    if ($unconfigured) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Location: install.php');
        exit;
    }
}

header('Location: hlstats.php');
exit;