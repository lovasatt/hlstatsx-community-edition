<?php
/*
HLstatsX Community Edition - Real-time player and clan rankings and statistics
Copyleft (L) 2008-20XX Nicholas Hastings (nshastings@gmail.com)
http://www.hlxcommunity.com

HLstatsX Community Edition is a continuation of 
ELstatsNEO - Real-time player and clan rankings and statistics
Copyleft (L) 2008-20XX Malte Bayer (steam@neo-soft.org)
http://ovrsized.neo-soft.org/

ELstatsNEO is an very improved & enhanced - so called Ultra-Humongus Edition of HLstatsX
HLstatsX - Real-time player and clan rankings and statistics for Half-Life 2
http://www.hlstatsx.com/
Copyright (C) 2005-2007 Tobias Oetzel (Tobi@hlstatsx.com)

HLstatsX is an enhanced version of HLstats made by Simon Garner
HLstats - Real-time player and clan rankings and statistics for Half-Life
http://sourceforge.net/projects/hlstats/
Copyright (C) 2001  Simon Garner

This program is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.

For support and installation notes visit http://www.hlxcommunity.com
*/

define('IN_HLSTATS', true);

$hlx_config_file = __DIR__ . '/config.php';
$hlx_configured  = false;
if (is_file($hlx_config_file)) {
    require_once($hlx_config_file);
    $hlx_configured = (defined('DB_USER') && defined('DB_NAME') && (string)constant('DB_USER') !== '' && (string)constant('DB_NAME') !== '');
}

if (!$hlx_configured) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (is_file(__DIR__ . '/install.php')) {
        header('Location: install.php');
        exit;
    }

    // Neither config.php nor install.php exists: render a styled HLstatsX:CE error page directly
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'; base-uri 'none'; object-src 'none'; form-action 'none'");

    $hlx_script = (string)preg_replace('/[^A-Za-z0-9.\-\/_~]/', '', (string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    $hlx_webroot = rtrim(str_replace('\\', '/', dirname($hlx_script)), '/');
    if ($hlx_webroot === '.') {
        $hlx_webroot = '';
    }
    $hlx_webroot_esc = htmlspecialchars($hlx_webroot, ENT_QUOTES, 'UTF-8');
    $hlx_icon_rel = is_dir(__DIR__ . '/hlstatsimg/icons/sourcebans') ? 'hlstatsimg/icons/sourcebans' : 'hlstatsimg/icons';
    $hlx_has_logo = is_file(__DIR__ . '/' . $hlx_icon_rel . '/title.png');
    $hlx_has_footer_img = is_file(__DIR__ . '/hlstatsimg/footer-small.png');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="theme-color" content="#1a1a1a" />
    <meta name="robots" content="noindex, nofollow" />
    <title>HLstatsX:CE - Configuration Missing</title>
    <?php if (is_file(__DIR__ . '/favicon.ico')): ?>
        <link rel="SHORTCUT ICON" href="<?php echo $hlx_webroot_esc; ?>/favicon.ico" />
    <?php endif; ?>
    <link rel="stylesheet" type="text/css" href="<?php echo $hlx_webroot_esc; ?>/hlstats.css" />
    <?php if (is_file(__DIR__ . '/styles/sourcebans.css')): ?>
        <link rel="stylesheet" type="text/css" href="<?php echo $hlx_webroot_esc; ?>/styles/sourcebans.css" />
    <?php endif; ?>
    <?php if (is_file(__DIR__ . '/styles/modern-responsive.css')): ?>
        <link rel="stylesheet" type="text/css" href="<?php echo $hlx_webroot_esc; ?>/styles/modern-responsive.css?v=1.5" />
    <?php endif; ?>
    <style>
        .headerblock { background-color: #282828; }
        .location { background-color: #3a3a3a; }
    </style>
</head>
<body>
    <div class="block">
        <div class="headerblock">
            <div class="title">
                <?php if ($hlx_has_logo): ?>
                    <img src="<?php echo $hlx_webroot_esc . '/' . $hlx_icon_rel; ?>/title.png" alt="HLstatsX Community Edition" />
                <?php else: ?>
                    <span style="color:#FFFFFF; font-size:20px; font-weight:bold;">HLstatsX Community Edition</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="location" style="clear:both;width:100%;">
            <ul class="fNormal"><li>HLstatsX:CE <span class="arrow">&raquo;</span></li><li><strong>Setup Required</strong></li></ul>
        </div>
        <div class="location_under" style="clear:both;width:100%;"></div>
    </div>
    <br />
    <div class="content" style="clear:both;">
        <div style="max-width:640px; margin:20px auto; padding:0 12px;">
            <table class="data-table">
                <tr class="errorhead">
                    <td>HLstatsX:CE - Configuration Missing</td>
                </tr>
                <tr class="bg1">
                    <td style="padding:16px; line-height:1.6;">
                        No database is configured, and <code>install.php</code> was not found in the web root directory.<br /><br />
                        Set the database credentials in <code>config.php</code> (in Docker: the <code>DB_USER</code> and <code>DB_NAME</code> environment variables), or upload <code>install.php</code> to run the setup wizard.
                        <?php if (is_file(__DIR__ . '/config.example.php')): ?>
                        <br /><br />New installation without the wizard: copy <code>config.example.php</code> to <code>config.php</code> and edit it.
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
        <div style="clear:both;"></div>
        <br /><br />
        <div id="footer">
            <?php if ($hlx_has_footer_img): ?>
                <img src="<?php echo $hlx_webroot_esc; ?>/hlstatsimg/footer-small.png" alt="HLstatsX Community Edition" border="0" />
            <?php endif; ?>
        </div>
        <br />
        <div class="fSmall" style="text-align:center;">
            Generated in real-time by HLstatsX Community Edition<br />
            All images are copyrighted by their respective owners.<br />
            This product includes GeoLite2 data created by MaxMind, <br />
            available from https://www.maxmind.com.
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}
$historical_cache = 0;
if (defined('HISTORICAL_CACHE'))
{
    $historical_cache = constant('HISTORICAL_CACHE');
}

// Only serve cache on GET requests to prevent caching form submissions
if ($historical_cache == 1 && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !empty($_GET['game']) && (($_GET['mode'] ?? '') !== 'admin'))
{
    // Use sorted GET parameters instead of $_REQUEST to prevent cookie pollution
    $cache_params = $_GET;
    ksort($cache_params);
    $rawmd5 = md5(http_build_query($cache_params));
    $dir1 = substr($rawmd5, 0, 1);
    $dir2 = substr($rawmd5, 1, 1);
    $cachetarget = sprintf("cache/%s/%s/%s", $dir1, $dir2, $rawmd5);

    if (!is_dir("cache/$dir1")) @mkdir("cache/$dir1", 0755, true);
    if (!is_dir("cache/$dir1/$dir2")) @mkdir("cache/$dir1/$dir2", 0755, true);

    $cache_ttl = 300;

    if (is_file($cachetarget) && (time() - (int)@filemtime($cachetarget)) < $cache_ttl)
    {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-Frame-Options: SAMEORIGIN');
        readfile($cachetarget);
        exit;
    }
}

$forwarded_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
    ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
    : '';
$cf_visitor = $_SERVER['HTTP_CF_VISITOR'] ?? '';
$is_cf_ssl = (is_string($cf_visitor) && strpos($cf_visitor, '"scheme":"https"') !== false);

$is_https = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || ($forwarded_proto === 'https')
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PORT']) && (int)$_SERVER['HTTP_X_FORWARDED_PORT'] === 443)
    || $is_cf_ssl
);

$protocol = $is_https ? 'https://' : 'http://';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Resolve client host across reverse proxies and Cloudflare
$raw_client_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
$safe_host = preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_client_host)[0]));
if ($safe_host === '') {
    $safe_host = 'localhost';
}

if (!empty($_GET['logout']) && $_GET['logout'] == '1') {
    unset($_SESSION['loggedin'], $_SESSION['username'], $_SESSION['authsessionStart']);
    header("Location: " . $protocol . $safe_host . ($_SERVER['SCRIPT_NAME'] ?? '/hlstats.php'));
    die;
}

// Several stuff added by Malte Bayer
global $scripttime, $siteurlneo;
$scripttime = microtime(true);

// Safer base URL construction honoring reverse proxy environment
$script_name = (string)preg_replace('/[^A-Za-z0-9.\-\/_~]/', '', (string)($_SERVER['PHP_SELF'] ?? ''));
$last_slash_pos = strrpos($script_name, '/');
if ($last_slash_pos !== false) {
    $path_part = substr($script_name, 0, $last_slash_pos + 1);
} else {
    $path_part = '/';
}
$siteurlneo = $protocol . $safe_host . $path_part;

foreach ($_SERVER as $key => $entry) {
    if (!in_array($key, array('HTTP_COOKIE', 'HTTP_CF_VISITOR', 'HTTP_X_FORWARDED_FOR'), true) && is_string($entry)) {
        $search_pattern  = array('/<script>/i', '/<\/script>/i', '/[^A-Za-z0-9.\-\/=:;_?#&~%]/');
        $replace_pattern = array('', '', '');
        $entry = (string)preg_replace($search_pattern, $replace_pattern, $entry);

	if ($key == "PHP_SELF") {
            // PHP 8 Fix: Ensure not false/null before checking
            $last_segment = strrchr($entry, '/');
            if ($last_segment !== false) {
		if (($last_segment !== '/hlstats.php') &&
		    ($last_segment !== '/ingame.php') &&
		    ($last_segment !== '/show_graph.php') &&
		    ($last_segment !== '/sig.php') &&
		    ($last_segment !== '/sig2.php') &&
		    ($last_segment !== '/index.php') &&
		    ($last_segment !== '/status.php') &&
		    ($last_segment !== '/top10.php') &&
		    ($last_segment !== '/config.php') &&
		    ($last_segment !== '/') &&
		    ($entry !== '')) {
		    header("Location: " . rtrim($siteurlneo, '/') . "/hlstats.php");
		    exit;
		}
            }
	}
	$_SERVER[$key] = $entry;
    }
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

error_reporting(E_ALL);
ini_set('display_errors', (defined('DB_DEBUG') && DB_DEBUG) ? '1' : '0');
ini_set('log_errors', '1');
////
//// Initialisation
////

define('PAGE', 'HLSTATS');

///
/// Classes
///

// Load required files
require(INCLUDE_PATH . '/class_db.php');
require(INCLUDE_PATH . '/class_table.php');
require(INCLUDE_PATH . '/functions.php');

$db_classname = 'DB_' . DB_TYPE;
if ( class_exists($db_classname) )
{
    $db = new $db_classname(DB_ADDR, DB_USER, DB_PASS, DB_NAME, DB_PCONNECT);
}
else
{
    error('Database class does not exist.  Please check your config.php file for DB_TYPE');
}

$g_options = getOptions();

if (!isset($g_options['scripturl'])) {
    $g_options['scripturl'] = (string)($_SERVER['PHP_SELF'] ?? getenv('PHP_SELF') ?: 'hlstats.php');
}

////
//// Main
////

// PHP 8 Fix: Null coalescing
$game_input = $_GET['game'] ?? '';
$game = valid_game($game_input);

if ($game !== '')
{
    $_SESSION['game'] = $game;
    $realgame = getRealGame($game);
    $_SESSION['realgame'] = $realgame;
}
else
{
    $game = isset($_SESSION['game']) ? valid_game($_SESSION['game']) : '';
    $realgame = isset($_SESSION['realgame']) ? valid_game($_SESSION['realgame']) : ($game !== '' ? getRealGame($game) : '');
}

$mode = isset($_GET['mode']) ? $_GET['mode'] : '';

$valid_modes = array(
    'players',
    'clans',
    'weapons',
    'roles',
    'rolesinfo',
    'maps',
    'actions',
    'claninfo',
    'playerinfo',
    'weaponinfo',
    'mapinfo',
    'actioninfo',
    'playerhistory',
    'playersessions',
    'playerawards',
    'search',
    'admin',
    'help',
    'bans',
    'servers',
    'chathistory',
    'ranks',
    'rankinfo',
    'ribbons',
    'ribboninfo',
    'chat',
    'globalawards',
    'awards',
    'dailyawardinfo',
    'countryclans',
    'countryclansinfo',
    'teamspeak',
    'ventrilo',
    'discord',
    'steamgroup',
    'mist',
    'updater',
    'profile'
);

// In docker, the updater folder will always be present, to allow
// DB upgrades to be done using this updater. Hence, this code is 
// commented out to allow things to work correctly after the DB upgrade in docker.
// if (file_exists('./updater') && $mode != 'updater')
// {
// 	pageHeader(array('Update Notice'), array('Update Notice' => ''));
// 	echo "<div class=\"warning\">\n" . 
// 	"<span class=\"warning-heading\"><img src=\"".IMAGE_PATH."/warning.gif\" alt=\"Warning\"> Warning:</span><br />\n" .
// 	"<span class=\"warning-text\">The updater folder was detected in your web directory.<br />
// 	To perform a Database Update, please go to <strong><a href=\"{$g_options['scripturl']}?mode=updater\">HLX:CE Database Updater</a></strong> to perform the database update.<br /><br />
// 	<strong>If you have already performed the database update, <strong>you must delete the \"updater\" folder from your web folder.</span>\n</div>";
// 	pageFooter();
// 	die();
// }

if ( !in_array($mode, $valid_modes, true) )
{
    $mode = 'contents';
}

if ($mode !== 'admin')
{
    if (!empty($_POST['js'])) {
        $_SESSION['nojs'] = 0;
    }
    session_write_close();
}

if ( file_exists(PAGE_PATH . "/$mode.php") )
{
    include(PAGE_PATH . "/$mode.php");
    pageFooter();
}
else
{
    header('HTTP/1.1 404 File Not Found', false, 404);
    error('Unable to find ' . PAGE_PATH . "/$mode.php");
    pageFooter();
}
?>