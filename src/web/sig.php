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

Originally idea for sig.php by Tankster
*/

/** @var DB_mysql $db */
define('IN_HLSTATS', true);

@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
@set_time_limit(15);

if (ob_get_level() === 0) {
    ob_start();
}

$hlxsig_method = (isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']))
    ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if ($hlxsig_method !== 'GET' && $hlxsig_method !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Resource-Policy: cross-origin');
    header('Access-Control-Allow-Origin: *');
    header('Vary: Accept-Encoding');
    header('X-Robots-Tag: noindex');
}

$hlxsig_raw_ims = (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && is_string($_SERVER['HTTP_IF_MODIFIED_SINCE']))
    ? substr($_SERVER['HTTP_IF_MODIFIED_SINCE'], 0, 64) : '';

foreach ($_SERVER as $key => $entry) {
    // PHP 8 Fix: Ensure entry is string
    if ($key !== 'HTTP_COOKIE' && $key !== 'HTTP_IF_MODIFIED_SINCE' && is_string($entry)) {
        $search_pattern  = array('/<script>/i', '/<\/script>/i', '/[^A-Za-z0-9.\-\/=:;_?#&~%]/');
        $replace_pattern = array('', '', '');
        $entry = (string)preg_replace($search_pattern, $replace_pattern, $entry);

        if ($key === 'PHP_SELF') {
            $last_segment = strrchr($entry, '/');
            if ($last_segment !== false) {
                if (($last_segment !== '/hlstats.php') &&
                    ($last_segment !== '/show_graph.php') &&
                    ($last_segment !== '/trend_graph.php') &&
                    ($last_segment !== '/card.php') &&
                    (!preg_match('/^\/card-[0-9]+\.png$/i', $last_segment)) &&
                    ($last_segment !== '/sig.php') &&
                    ($last_segment !== '/sig2.php') &&
                    (!preg_match('/^\/sig-[0-9]+(-[a-z0-9]+)?\.png$/i', $last_segment)) &&
                    ($last_segment !== '/index.php') &&
                    ($last_segment !== '/status.php') &&
                    ($last_segment !== '/top10.php') &&
                    ($last_segment !== '/config.php') &&
                    ($last_segment !== '/') &&
                    ($entry !== '')) {
                    $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $host = (string)preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_host)[0]));
                    if ($host === '') {
                        $host = 'localhost';
                    }
                    $f_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) : '';
                    $is_ssl = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                        || ($f_proto === 'https')
                        || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false);
                    $proto = $is_ssl ? 'https' : 'http';
                    $base_dir = rtrim(str_replace('\\', '/', dirname($entry)), '/');
                    header('Location: ' . $proto . '://' . $host . $base_dir . '/hlstats.php');
                    exit;
                }
            }
        }
        $_SERVER[$key] = $entry;
    }
}

// Load database classes
require ('config.php');
require (INCLUDE_PATH . '/class_db.php');
require (INCLUDE_PATH . '/functions.php');

function hlxsig_clean_buffers(): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function hlxsig_fail(int $code): never
{
    hlxsig_clean_buffers();
    http_response_code($code);
    if ($code === 503) {
        header('Retry-After: 2');
    }
    exit;
}

function hlxsig_send_png(string $file, int $max_age, string $raw_ims): void
{
    $mtime = (int)@filemtime($file);
    $size  = (int)@filesize($file);
    if ($mtime <= 0 || $size <= 0) {
        return;
    }
    $etag = '"' . dechex($mtime) . '-' . dechex($size) . '"';
    $inm  = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) : '';
    $ims  = ($raw_ims !== '') ? (int)@strtotime($raw_ims) : 0;

    hlxsig_clean_buffers();
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    header('Cache-Control: public, max-age=' . max(1, $max_age));

    if (($inm !== '' && strpos($inm, $etag) !== false) || ($ims > 0 && $ims >= $mtime)) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . $size);
    readfile($file);
    exit;
}

function hlxsig_serve_cached(string $file, int $ttl, string $raw_ims, bool $allow_stale): void
{
    if (!is_file($file)) {
        return;
    }
    $age = time() - (int)@filemtime($file);
    if ($age < $ttl) {
        hlxsig_send_png($file, $ttl - $age, $raw_ims);
    } elseif ($allow_stale) {
        hlxsig_send_png($file, 30, $raw_ims);
    }
}

function hlxsig_atomic_write(string $file, string $data): bool
{
    $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($tmp, $data, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

function hlxsig_gc(string $cache_dir): void
{
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    }
    $now = time();
    $files = array();
    foreach (array('sig_*.png', 'sig_*.lock', 'sig_*.tmp') as $pattern) {
        $g = @glob($cache_dir . '/' . $pattern);
        if (is_array($g)) {
            $files = array_merge($files, array_slice($g, 0, 2000));
        }
    }
    foreach ($files as $f) {
        $mt = (int)@filemtime($f);
        $cutoff = (substr($f, -4) === '.tmp') ? 3600 : 604800;
        if ($mt > 0 && ($now - $mt) > $cutoff) {
            @unlink($f);
        }
    }
}

$db_classname = 'DB_' . DB_TYPE;
if (class_exists($db_classname))
{
    $db = new $db_classname(DB_ADDR, DB_USER, DB_PASS, DB_NAME, DB_PCONNECT);
}
else
{
    hlxsig_fail(500);
}

$g_options = getOptions();

/**
 * @param \GdImage $dst_im
 * @param \GdImage $src_im
 * @param int $dst_x
 * @param int $dst_y
 * @param int $src_x
 * @param int $src_y
 * @param int<1, max> $src_w
 * @param int<1, max> $src_h
 * @param int $pct
 * @return void
 */
function imagecopymerge_alpha($dst_im, $src_im, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h, $pct){
    $opacity=$pct;
    // creating a cut resource
    $cut = imagecreatetruecolor($src_w, $src_h);
    if (!($cut instanceof \GdImage)) {
        return;
    }
    // copying that section of the background to the cut
    imagecopy($cut, $dst_im, 0, 0, $dst_x, $dst_y, $src_w, $src_h);
    // inverting the opacity
    $opacity = 100 - $opacity;

    // placing the watermark now
    imagecopy($cut, $src_im, 0, 0, $src_x, $src_y, $src_w, $src_h);
    // PHP 8 Fix: Cast opacity to int
    imagecopymerge($dst_im, $cut, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h, (int)$opacity);
    $cut = null; // Memory cleanup
}

if (!function_exists('f_num')) {
    /**
     * @param mixed $number
     * @return string
     */
    function f_num($number) {
        $number = (int)$number;
        if (($number >= 10) && ($number < 20))
            return $number.'th';
        else {
            switch ($number % 10) {
                case 1:  return $number.'st';
                case 2:  return $number.'nd';
                case 3:  return $number.'rd';
                default: return $number.'th';
            }
        }
    }
}

    if (!isset($g_options['scripturl'])) {
        $php_self = $_SERVER['PHP_SELF'] ?? '';
	$g_options['scripturl'] = str_replace('\\','/', $php_self);
    }

    $player_id = 0;
    if (isset($_GET['player_id']) && is_scalar($_GET['player_id'])) {
        $player_id = valid_request((int)$_GET['player_id'], true);
    } elseif (isset($_GET['player']) && is_scalar($_GET['player'])) {
        $player_id = valid_request((int)$_GET['player'], true);
    } elseif (isset($_GET['steam_id']) && is_string($_GET['steam_id']) && isset($_GET['game']) && is_string($_GET['game'])) {
        $steam_id = valid_request($_GET['steam_id'], false);
        $steam_id = (string)preg_replace('/^STEAM_\d+?\:/i', '', (string)$steam_id);
        $game = valid_request($_GET['game'], false);

	$steam_id_escaped=$db->escape($steam_id);
	$game_escaped=$db->escape($game);
	
	// Obtain realgame from hlstats_Games
        $db->query("
            SELECT
                realgame
            FROM
                hlstats_Games
            WHERE
                code = '$game_escaped'
        ");

        // PHP 8 Fix: Replace fetch_row direct access
        $row = $db->fetch_row();
        $realgame = ($row) ? $row[0] : '';
        // Free result to prevent memory leak
        $db->free_result();

        // Obtain player_id from the steam_id and game code
        $db->query("
            SELECT
                playerId
            FROM
                hlstats_PlayerUniqueIds
            WHERE
                uniqueId = '{$steam_id_escaped}' AND
                game = '{$game_escaped}'
        ");

        if ($db->num_rows() != 1) {
            // Free unneeded result
            $db->free_result();
            // No such player - handle gracefully or error
            // error("No such player '$player_id'.");
        } else {
            $row = $db->fetch_row();
            $player_id = (int)$row[0];
            // Free result after fetching
            $db->free_result();
        }
    }

    $update_interval = defined('IMAGE_UPDATE_INTERVAL') ? IMAGE_UPDATE_INTERVAL : 3600;

    $show_flags = isset($g_options['countrydata']) ? $g_options['countrydata'] : 0;
    if (isset($_GET['show_flags']) && is_scalar($_GET['show_flags']) && is_numeric((string)$_GET['show_flags'])) {
        $show_flags = valid_request((int)$_GET['show_flags'], true);
    }

    $show_flags = ((int)$show_flags > 0) ? 1 : 0;
    $use_cache = !isset($_GET['color']) && !isset($_GET['caption_color']) && !isset($_GET['link_color']);

    $background = 'random';
    if (isset($_GET['background']) && is_string($_GET['background'])) {
        if ($_GET['background'] === 'random') {
            $background = 'random';
        } elseif (ctype_digit($_GET['background']) && (int)$_GET['background'] >= 1 && (int)$_GET['background'] <= 11) {
            $background = (int)$_GET['background'];
        }
    }
    if ($background === 'random') {
        $background = rand(1, 11);
    }

    if ($player_id <= 0) {
        hlxsig_fail(404);
    }

    $cache_dir = IMAGE_PATH . '/progress';
    if (!is_dir($cache_dir)) {
        @mkdir($cache_dir, 0755, true);
    }
    $cache_ok = is_dir($cache_dir) && is_writable($cache_dir);

    if ($cache_ok && mt_rand(1, 100) === 1) {
        register_shutdown_function('hlxsig_gc', $cache_dir);
    }

// Cache key based on all display parameters to avoid collisions
    $c_get  = (isset($_GET['color']) && is_string($_GET['color'])) ? $_GET['color'] : '';
    $cc_get = (isset($_GET['caption_color']) && is_string($_GET['caption_color'])) ? $_GET['caption_color'] : '';
    $lc_get = (isset($_GET['link_color']) && is_string($_GET['link_color'])) ? $_GET['link_color'] : '';
    $cache_hash = md5($player_id . '_' . $background . '_' . $show_flags . '_' . $c_get . '_' . $cc_get . '_' . $lc_get);
    $cache_file = $cache_dir . '/sig_' . $player_id . '_' . $cache_hash . '.png';

    if ($use_cache && $cache_ok) {
        hlxsig_serve_cached($cache_file, (int)$update_interval, $hlxsig_raw_ims, false);
    }

    $resExists = $db->query("SELECT 1 FROM hlstats_Players WHERE playerId = " . (int)$player_id . " LIMIT 1");
    $player_exists = ($resExists && $db->num_rows($resExists) === 1);
    if ($resExists) {
        $db->free_result($resExists);
    }
    if (!$player_exists) {
        hlxsig_fail(404);
    }

    $lock = null;
    $have_lock = false;
    if ($use_cache && $cache_ok) {
        $lock = @fopen($cache_file . '.lock', 'c');
        if ($lock) {
            $have_lock = @flock($lock, LOCK_EX | LOCK_NB);
            if (!$have_lock) {
                hlxsig_serve_cached($cache_file, (int)$update_interval, $hlxsig_raw_ims, true);
                for ($w_i = 0; $w_i < 30 && !$have_lock; $w_i++) {
                    usleep(100000);
                    hlxsig_serve_cached($cache_file, (int)$update_interval, $hlxsig_raw_ims, false);
                    $have_lock = @flock($lock, LOCK_EX | LOCK_NB);
                }
                if (!$have_lock) {
                    hlxsig_fail(503);
                }
            }
            if (is_file($cache_file) && (time() - (int)@filemtime($cache_file)) < (int)$update_interval) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
                $lock = null;
                hlxsig_send_png($cache_file, (int)$update_interval - (time() - (int)@filemtime($cache_file)), $hlxsig_raw_ims);
            }
        }
    }

    ////
    //// Main
    ////
    $player_id_esc = $db->escape($player_id);
    $db->query("
	SELECT
	    playerId, 
	    game, 
	    FROM_UNIXTIME((last_event), '%a %D %b %k:%i') as lastevent, 
	    connection_time,
	    last_skill_change,
                        unhex(replace(hex(lastName), 'E280AE', '')) as lastName,
	    country,
	    flag,
	    kills, 
	    deaths, 
	    suicides, 
	    skill, 
	    shots, 
	    hits, 
	    headshots, IFNULL(ROUND(headshots/kills * 100), '-') AS hpk,
	    IFNULL(ROUND(kills/IF(deaths=0, 1, deaths), 2), '-') AS kpd,
	    IFNULL(ROUND((hits / shots * 100), 1), 0.0) AS acc,
	    activity, 
	    hideranking
	FROM 
	    hlstats_Players
	WHERE 
	    playerId='$player_id_esc'
    ");
    if ($db->num_rows() != 1) {
        if ($lock) { @flock($lock, LOCK_UN); @fclose($lock); }
        hlxsig_fail(404);
    }

    $playerdata = $db->fetch_array();
    $db->free_result();
    if (!is_array($playerdata)) {
        if ($lock) { @flock($lock, LOCK_UN); @fclose($lock); }
        hlxsig_fail(404);
    }

    $pl_name = (string)($playerdata['lastName'] ?? 'Unknown');

    if (mb_strlen($pl_name, 'UTF-8') > 30) {
        $pl_name = mb_substr($pl_name, 0, 27, 'UTF-8') . '...';
    }

    $game_esc = $db->escape((string)$playerdata['game']);
    $db->query("
        SELECT
            COUNT(*) as count
        FROM
            hlstats_Players
        WHERE
            game='$game_esc'");
    $pl_count = $db->fetch_array();
    $db->free_result();
    $pl_total_count = is_array($pl_count) ? (int)($pl_count['count'] ?? 0) : 0;

    if (($playerdata['activity'] > 0) && ($playerdata['hideranking'] == 0)) {
	$rank = get_player_rank($playerdata);
    } else {
	if ($playerdata['hideranking'] == 1)
	    $rank = 'Hidden';
	elseif ($playerdata['hideranking'] == 2)
	    $rank = 'Banned';
	else
	    $rank = 'Not active';
    }

    if ($playerdata['activity'] == -1)
	$playerdata['activity'] = 0;

    $skill_change = '0';
    if ($playerdata['last_skill_change'] > 0)
	$skill_change = $playerdata['last_skill_change'];
    else if ($playerdata['last_skill_change'] < 0)
	$skill_change = $playerdata['last_skill_change'];  

    $realgame = function_exists('getRealGame') ? getRealGame($playerdata['game']) : '';

    $hlx_sig_image = getImage('/games/'.$playerdata['game'].'/sig/'.$background);
    if ($hlx_sig_image)
    {
	$hlx_sig = $hlx_sig_image['path'];
    }
    elseif (!empty($realgame) && ($hlx_sig_image = getImage('/games/'.$realgame.'/sig/'.$background)))
    {
	$hlx_sig = $hlx_sig_image['path'];
    }
    else
    {
	$hlx_sig = IMAGE_PATH."/sig/$background.png";
        if (!file_exists($hlx_sig)) {
            $hlx_sig = IMAGE_PATH."/sig/1.png";
        }
    }

    switch ($background) {
	case 1:		$caption_color = array('red' => 0, 'green' => 0, 'blue' => 255);
		    $link_color = array('red' => 0, 'green' => 0, 'blue' => 255);
		    $color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    break;
	case 2:		$caption_color = array('red' => 147, 'green' => 23, 'blue' => 18);
		    $link_color = array('red' => 147, 'green' => 23, 'blue' => 18);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 3:		$caption_color = array('red' => 150, 'green' => 180, 'blue' => 99);
		    $link_color = array('red' => 150, 'green' => 180, 'blue' => 99);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 4:		$caption_color = array('red' => 255, 'green' => 203, 'blue' => 4);
		    $link_color = array('red' => 255, 'green' => 203, 'blue' => 4);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 5:		$caption_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $link_color = array('red' => 0, 'green' => 102, 'blue' => 204);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 6:		$caption_color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    $link_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 7:		$caption_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $link_color = array('red' => 100, 'green' => 100, 'blue' => 100);
		    $color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    break;
	case 8:		$caption_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $link_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 9:		$caption_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $link_color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    $color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    break;
	case 10:		$caption_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $link_color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	case 11:		$caption_color = array('red' => 150, 'green' => 180, 'blue' => 99);
		    $link_color = array('red' => 150, 'green' => 180, 'blue' => 99);
		    $color = array('red' => 255, 'green' => 255, 'blue' => 255);
		    break;
	default:		$caption_color = array('red' => 0, 'green' => 0, 'blue' => 255);
		    $link_color = array('red' => 0, 'green' => 155, 'blue' => 0);
		    $color = array('red' => 0, 'green' => 0, 'blue' => 0);
		    break;
}

    // Allow GET parameters to override default background colors
    if (!empty($_GET['color']) && is_string($_GET['color'])) {
        $clean_c = trim($_GET['color']);
        if (preg_match('/^(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clean_c)) {
            $color = hex2rgb($clean_c);
        }
    }

    if (!empty($_GET['caption_color']) && is_string($_GET['caption_color'])) {
        $clean_cc = trim($_GET['caption_color']);
        if (preg_match('/^(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clean_cc)) {
            $caption_color = hex2rgb($clean_cc);
        }
    }

    if (!empty($_GET['link_color']) && is_string($_GET['link_color'])) {
        $clean_lc = trim($_GET['link_color']);
        if (preg_match('/^(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clean_lc)) {
            $link_color = hex2rgb($clean_lc);
        }
    }

    $image                      = imagecreatetruecolor(400, 75);
    if (!($image instanceof \GdImage)) {
        if ($lock) { @flock($lock, LOCK_UN); @fclose($lock); }
        hlxsig_fail(500);
    }

        imagealphablending($image, false);
        imagesavealpha($image, true);

    $white			= hlx_color($image, 255, 255, 255); 
    $bgray			= hlx_color($image, 192, 192, 192); 
    $yellow			= hlx_color($image, 255, 255,   0); 
    $black			= hlx_color($image,   0,   0,   0); 
    $red			= hlx_color($image, 255,   0,   0); 
    $green			= hlx_color($image,   0, 155,   0); 
    $blue			= hlx_color($image,   0,   0, 255); 
    $grey_shade			= hlx_color($image, 204, 204, 204); 
    $font_color			= hlx_color($image, $color['red'], $color['green'], $color['blue']);
    $caption_color		= hlx_color($image, $caption_color['red'], $caption_color['green'], $caption_color['blue']);
    $link_color			= hlx_color($image, $link_color['red'], $link_color['green'], $link_color['blue']);
    //$font_colorb		= hlx_color($image, $colorb['red'], $colorb['green'], $colorb['blue']);
    //$caption_colorb	= hlx_color($image, $caption_colorb['red'], $caption_colorb['green'], $caption_colorb['blue']);
    //$link_colorb		= hlx_color($image, $link_colorb['red'], $link_colorb['green'], $link_colorb['blue']);

    if (file_exists($hlx_sig)) {
        $background_img = @imagecreatefrompng($hlx_sig);
        if ($background_img) {
            imagecopy($image, $background_img, 0, 0, 0, 0, 400, 75);
            $background_img = null;
        }
    }

    $start_header_name = 9;
    $player_flag = $playerdata['flag'] ?? '';
    if ($show_flags > 0 && !empty($player_flag))  {
        $flag_path = getFlag($player_flag, 'path');
        if ($flag_path && file_exists($flag_path)) {
	    $flag = imagecreatefromgif($flag_path);
	    if ($flag) {
	        imagecopy($image, $flag, 8, 4, 0, 0, 18, 12); 
	        $start_header_name += 22;
                $flag = null;
	    }
        }
    }
        imagealphablending($image, true);
    $timestamp   = max(0, (int)$playerdata['connection_time']);
    $total_hours = intdiv($timestamp, 3600);
    $hours       = ($total_hours < 10) ? ('0' . $total_hours) : (string)$total_hours;
    $min_num     = intdiv($timestamp, 60) % 60;
    $min         = ($min_num < 10) ? ('0' . $min_num) : (string)$min_num;
    $sec_num     = $timestamp % 60;
    $sec         = ($sec_num < 10) ? ('0' . $sec_num) : (string)$sec_num;
    $con_time = $hours.':'.$min.':'.$sec;

    $trend_image_name = IMAGE_PATH.'/t1.gif';
    if ($playerdata['last_skill_change'] == '')
        $playerdata['last_skill_change'] = 0;
    if ($playerdata['last_skill_change'] == 0)
	$trend_image_name = IMAGE_PATH.'/t1.gif';
    elseif ($playerdata['last_skill_change'] > 0)
	$trend_image_name = IMAGE_PATH.'/t0.gif';
    elseif ($playerdata['last_skill_change'] < 0)
	$trend_image_name = IMAGE_PATH.'/t2.gif';
        
    if (file_exists($trend_image_name)) {
        $trend = imagecreatefromgif($trend_image_name);
    } else {
        $trend = false;
    }

    $font_file = realpath(IMAGE_PATH . '/sig/font/DejaVuSans.ttf');
    $ttf_rendered = false;

    if ($font_file && file_exists($font_file) && function_exists('imagettftext'))
    {
        $name_x = ($show_flags > 0 && !empty($player_flag)) ? 30 : 10;
        $bbox = @imagettftext($image, 10, 0, $name_x, 15, $caption_color, $font_file, $pl_name);
        if ($bbox !== false) {
            $ttf_rendered = true;
        }
    }

    if (!$ttf_rendered)
    {
        imagestring($image, 5, $start_header_name, 2, $pl_name, $caption_color);
    }

    imagestring($image, 2, 15, 22, 'Position ', $font_color);
    if (is_numeric($rank)) {
	imagestring($image, 3, 70, 22, number_format((int)$rank), $font_color);
	$start_pos_x = 71 + (imagefontwidth(3) * strlen(number_format((int)$rank))) + 7;
    } else {
	imagestring($image, 3, 70, 22, $rank, $font_color);
	$start_pos_x = 71 + (imagefontwidth(3) * strlen($rank)) + 7;
    }
    $ranktext = 'of '.$pl_total_count.' players with '.(int)$playerdata['skill'].' (';
    imagestring($image, 2, $start_pos_x, 22, $ranktext, $font_color);
    
    $start_pos_x += (imagefontwidth(2) * strlen($ranktext));
    
    if ($trend) {
	imagecopy($image, $trend, $start_pos_x, 26, 0, 0, 7, 7);
        $trend = null;
	$start_pos_x += 10;
    }
    imagestring($image, 2, $start_pos_x, 22, $skill_change.') points', $font_color);
    imagestring($image, 2,  15, 34, 'Frags: '.$playerdata['kills'].' kills : '.$playerdata['deaths'].' deaths ('.$playerdata['kpd'].'), '.$playerdata['headshots'].' headshots ('.$playerdata['hpk'].'%)', $font_color);
    imagestring($image, 2,  15, 45, 'Activity: '.$playerdata['lastevent'].' ('.$playerdata['activity'].'%), Time: '.$con_time.' hours', $font_color);
    $site_url = $g_options['siteurl'] ?? $g_options['scripturl'];
    imagestring($image, 2, 15, 56, 'Statistics: ', $font_color);
    imagestring($image, 2, 85, 56, $site_url, $link_color);

    if (file_exists(IMAGE_PATH.'/watermark.png')) {
        $watermark = @imagecreatefrompng(IMAGE_PATH.'/watermark.png');
        if ($watermark) {
            imagecopymerge_alpha($image, $watermark, 334, 58, 0, 0, 60, 12, 50);
            $watermark = null;
        }
    }

    ob_start();
    imagepng($image, null, 6);
    $png = ob_get_clean();
    $image = null;

    if (!is_string($png) || $png === '') {
        if ($lock) {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
        hlxsig_fail(500);
    }

    if ($use_cache && $cache_ok) {
        hlxsig_atomic_write($cache_file, $png);
    }
    if ($lock) {
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }

    $now = time();
    $etag = '"' . dechex($now) . '-' . dechex(strlen($png)) . '"';
    hlxsig_clean_buffers();
    header('Content-Type: image/png');
    header('Content-Length: ' . strlen($png));
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $now) . ' GMT');
    if ($use_cache) {
        header('Cache-Control: public, max-age=' . (int)$update_interval);
    } else {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    echo $png;
    exit;