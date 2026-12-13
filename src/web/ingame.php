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

foreach ($_SERVER as $key => $entry) {
    if ($key !== "HTTP_COOKIE" && is_string($entry)) {
        $search_pattern  = array("/<script>/i", "/<\/script>/i", "/[^A-Za-z0-9.\-\/=:;_?#&~%]/");
        $replace_pattern = array("", "", "");
        $entry = (string)preg_replace($search_pattern, $replace_pattern, $entry);

        if ($key == "PHP_SELF") {
            $last_segment = strrchr($entry, "/");
            if (($last_segment !== "/hlstats.php") &&
                ($last_segment !== "/ingame.php") &&
                ($last_segment !== "/show_graph.php") &&
                ($last_segment !== "/sig.php") &&
                ($last_segment !== "/sig2.php") &&
                ($last_segment !== "/index.php") &&
                ($last_segment !== "/status.php") &&
                ($last_segment !== "/top10.php") &&
                ($last_segment !== "/config.php") &&
                ($last_segment !== "/") &&
                ($entry !== "")) {
                $raw_client_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
                $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_client_host)[0]));
                if ($host === '') {
                    $host = 'localhost';
                }

                $f_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
                    ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
                    : '';
                $is_ssl = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                    || ($f_proto === 'https')
                    || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false);
                $proto = $is_ssl ? 'https' : 'http';

                $base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '')), '/');
                header("Location: " . $proto . "://" . $host . $base_dir . "/hlstats.php");
                exit;
            }
        }
        $_SERVER[$key] = $entry;
    }
}

// Several Stuff end
header("Content-Type: text/html; charset=utf-8");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");

// do not report NOTICE warnings or DEPRECATED errors
error_reporting(E_ALL);
ini_set('log_errors', '1');

////
//// Initialisation
////

define('IN_HLSTATS', true);
define('PAGE', 'INGAME');

///
/// Classes
///

// Load required files
require("config.php");
ini_set('display_errors', (defined('DB_DEBUG') && DB_DEBUG) ? '1' : '0');
require(INCLUDE_PATH . "/class_db.php");
require(INCLUDE_PATH . "/class_table.php");
require(INCLUDE_PATH . "/functions.php");

$db_classname = "DB_" . DB_TYPE;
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
    $php_self = $_SERVER['PHP_SELF'] ?? '';
    $g_options['scripturl'] = str_replace('\\','/', $php_self);
}


////
//// Main
////

$game = '';
if (isset($_GET['game']) && is_string($_GET['game'])) {
    $game = valid_game($_GET['game']);
}

$realgame = ($game !== '') ? getRealGame($game) : '';

// PHP 8 Fix: Null coalescing
$mode = (isset($_GET['mode']) && is_string($_GET['mode'])) ? $_GET['mode'] : '';

$valid_modes = array(
    "pro",
    "motd",
    "status",
    "load",
    "help",
    "players",
    "clans",
    "statsme",
    "kills",
    "targets",
    "accuracy",
    "actions", 
    "weapons",
    "maps",
    "servers",
    "bans",
    "claninfo",
    "weaponinfo",
    "mapinfo",
    "actioninfo"
);

if (!in_array($mode, $valid_modes))
{
    $mode = "status";
}

pageHeader();

// Security: limit inclusion to valid filename characters
$safe_mode = basename($mode);

if ( file_exists(PAGE_PATH . "/ingame/$safe_mode.php") )
    include(PAGE_PATH . "/ingame/$safe_mode.php");
else
    error('Unable to find ' . PAGE_PATH . "/ingame/$safe_mode.php");

pageFooter();
?>