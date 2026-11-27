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

foreach ($_SERVER as $key => $entry) {
    // Process strings and preserve URL encoding
    if ($key !== 'HTTP_COOKIE' && is_string($entry)) {
        // Allow percent sign (%) to preserve valid URL-encoded query parameters
        $search_pattern  = array('/<script>/i', '/<\/script>/i', '/[^A-Za-z0-9.\-\/=:;_?#&~%]/');
        $replace_pattern = array('', '', '');
        $entry = (string)preg_replace($search_pattern, $replace_pattern, $entry);

        if ($key === 'PHP_SELF') {
            $last_segment = strrchr($entry, '/');
            if ($last_segment !== false) {
                if (($last_segment !== '/hlstats.php') &&
                    ($last_segment !== '/show_graph.php') &&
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
                    // Resolve client host and protocol across reverse proxies, Cloudflare and Docker
                    $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_host)[0]));
                    if ($host === '') {
                        $host = 'localhost';
                    }
                    $f_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) : '';
                    $is_ssl = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                        || ($f_proto === 'https')
                        || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false);
                    $proto = $is_ssl ? 'https' : 'http';
                    $base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '')), '/');
                    header('Location: ' . $proto . '://' . $host . $base_dir . '/hlstats.php');
                    exit;
                }
            }
        }
        $_SERVER[$key] = $entry;
    }
}

require('config.php');
header('Content-Type: text/html; charset=utf-8');

// Check modern PHP version requirement
if (version_compare(phpversion(), '8.1.0', '<'))
{
    error('HLstats requires PHP version 8.1.0 or newer (you are running PHP version ' . phpversion() . ').');
}

// do not report NOTICE warnings
error_reporting(E_ALL ^ E_NOTICE ^ E_DEPRECATED);

///
/// Classes
///

// Load database classes
require(INCLUDE_PATH . "/class_db.php");
require(INCLUDE_PATH . "/functions.php");

///
/// Maps team codes to database win columns (1: map_ct_wins, 2: map_ts_wins) and fixes legacy CS/DoD score inversions.
///

function getTeamBucket($team_code, $team_idx) {
    $ucode = strtoupper((string)$team_code);
    if (in_array($ucode, array('CT', 'COUNTER-TERRORISTS', 'COUNTER-TERRORIST', 'ALLIES', 'SURVIVORS', 'SURVIVOR', 'U.S. MARINES', 'MARINES'))) {
        return 1; // map_ct_wins
    }
    if (in_array($ucode, array('TERRORIST', 'TERRORISTS', 'AXIS', 'INFECTED', 'UNDEAD', 'IRAQI INSURGENTS', 'INSURGENTS'))) {
        return 2; // map_ts_wins
    }
    return ($team_idx == 1) ? 1 : (($team_idx == 2) ? 2 : 0);
}

////
//// Initialisation
////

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
    $php_self = $_SERVER['PHP_SELF'] ?? '';
    $g_options['scripturl'] = (string)($php_self ?: getenv('PHP_SELF') ?: 'hlstats.php');
}

$g_options['scriptbase'] = rtrim((string)preg_replace('/\/[a-zA-Z0-9_\-]+\.php.*$/i', '', (string)$g_options['scripturl']), '/');

////
//// Main Config
////

$game = 'css';
if (isset($_GET['game']) && is_string($_GET['game'])) {
    $game = valid_game((string)$_GET['game']);
    if ($game === '') {
        $game = 'css';
    }
}

$game_escaped = $db->escape($game);

$server_id = 1;
if (isset($_GET['server_id']) && is_numeric($_GET['server_id'])) {
    $server_id = valid_request((int)$_GET['server_id'], true);
}

$width = 218;
if (isset($_GET['width']) && is_numeric($_GET['width'])) {
    $width = max(100, min(1000, (int)$_GET['width']));
}

$body_color = 'ECF8FF';
if (!empty($_GET['body_color']) && is_string($_GET['body_color'])) {
    $clean_hex = (string)preg_replace('/[^a-fA-F0-9]/', '', $_GET['body_color']);
    if (strlen($clean_hex) === 3 || strlen($clean_hex) === 6) {
        $body_color = $clean_hex;
    }
}

$background_color = 'ABCCD6';
if (!empty($_GET['bg_color']) && is_string($_GET['bg_color'])) {
    $clean_hex = (string)preg_replace('/[^a-fA-F0-9]/', '', $_GET['bg_color']);
    if (strlen($clean_hex) === 3 || strlen($clean_hex) === 6) {
        $background_color = $clean_hex;
    }
}

$color = '000000';
if (!empty($_GET['color']) && is_string($_GET['color'])) {
    $clean_hex = (string)preg_replace('/[^a-fA-F0-9]/', '', $_GET['color']);
    if (strlen($clean_hex) === 3 || strlen($clean_hex) === 6) {
        $color = $clean_hex;
    }
}

$border_width = 1;
if (isset($_GET['border_width']) && is_numeric($_GET['border_width'])) {
    $border_width = max(0, min(20, (int)$_GET['border_width']));
}

$border_color = 'ABCCD6';
if (!empty($_GET['border_color']) && is_string($_GET['border_color'])) {
    $clean_hex = (string)preg_replace('/[^a-fA-F0-9]/', '', $_GET['border_color']);
    if (strlen($clean_hex) === 3 || strlen($clean_hex) === 6) {
        $border_color = $clean_hex;
    }
}

$show_logo = '1';
if (isset($_GET['show_logo'])) {
    $show_logo = valid_request((string)$_GET['show_logo'], true);
}

$small_fonts = 1;
if (isset($_GET['small_fonts'])) {
    $small_fonts = valid_request((int)$_GET['small_fonts'], true);
}

$server_name = '1';
if (isset($_GET['server_name'])) {
    $server_name = valid_request((string)$_GET['server_name'], true);
}

$server_url = '1';
if (isset($_GET['server_url'])) {
    $server_url = valid_request((string)$_GET['server_url'], true);
}

$map_image = 1;
if (isset($_GET['map_image'])) {
    $map_image = valid_request((int)$_GET['map_image'], true);
}

$show_summary = 1;
if (isset($_GET['show_summary'])) {
    $show_summary = valid_request((int)$_GET['show_summary'], true);
}

$map_name = 1;
if (isset($_GET['map_name'])) {
    $map_name = valid_request((int)$_GET['map_name'], true);
}

$show_flags = 1;  
if (isset($_GET['show_flags'])) {
    $show_flags = valid_request((int)$_GET['show_flags'], true);
}

$show_players = 1;
if (isset($_GET['show_players'])) {
    $show_players = valid_request((int)$_GET['show_players'], true);
}

$show_teams = 1;
if (isset($_GET['show_teams'])) {
    $show_teams = valid_request((int)$_GET['show_teams'], true);
}

$show_team_wins = 1;
if (isset($_GET['show_team_wins'])) {
    $show_team_wins = valid_request((int)$_GET['show_team_wins'], true);
}

$show_map_wins = 1;
if (isset($_GET['show_map_wins'])) {
    $show_map_wins = valid_request((int)$_GET['show_map_wins'], true);
}

$top_players = 10;
if (isset($_GET['top_players'])) {
    $top_players = max(0, min(100, (int)valid_request((int)$_GET['top_players'], true)));
}

$players_images = 1;
if (isset($_GET['players_images'])) {
    $players_images = valid_request((int)$_GET['players_images'], true);
}

$show_password = '';
if (isset($_GET['show_password'])) {
    $show_password = valid_request((string)$_GET['show_password'], false);
}

//// Entries
$result = $db->query("
    SELECT
	IF(publicaddress != '', publicaddress, concat(address, ':', port)) AS addr,
	name, 
	publicaddress, 
	act_map, 
	players, 
	kills, 
	headshots, 
	map_started, 
	act_players, 
	max_players, 
	map_ct_wins, 
	map_ts_wins
    FROM 
	hlstats_Servers
    WHERE 
	serverId=$server_id");

$game_teams = array();
$teams_query = $db->query("
    SELECT code, name, playerlist_index
    FROM hlstats_Teams
    WHERE game = '{$game_escaped}'
    ORDER BY playerlist_index ASC
");
while ($t_row = $db->fetch_array($teams_query)) {
    $game_teams[$t_row['code']] = $t_row;
}

$server_data = $db->fetch_array($result);
if ($result) { $db->free_result($result); }
if ($teams_query) { $db->free_result($teams_query); }

if ($small_fonts == 1)
{
    $fsize = 'fSmall';
}
else
{
    $fsize = 'fNormal';
}

if ($server_data && isset($server_data['addr']) && $server_data['addr'] != '')  {
    echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">';
    echo '<html>';
    echo '<head>';
    echo '<title>'.htmlspecialchars((string)$g_options["sitename"]).'</title>';
    echo '<style type="text/css">body, table {margin:0px;padding:0px;}</style>';
    echo '<link rel="stylesheet" type="text/css" href="hlstats.css">';
    echo '<link rel="stylesheet" type="text/css" href="styles/'.htmlspecialchars((string)$g_options['style']).'">';
    echo '</head>';
    echo '<body style="background:#'.$body_color.';color:#'.$color.';"  class="'.$fsize.'">';
    echo '<table border="0" cellpadding="0" cellspacing="0" style="border:'.$border_width.'px solid #'.$border_color.';background:#'.$background_color.';color:#'.$color.';width:'.$width.'px;">';

    if ($show_logo == 1)
    {
	echo '<tr style="background-image:url('.IMAGE_PATH.'/icons/title-background.gif);"><td align="center" colspan="2" class="'.$fsize.'">';
	$logo_path = IMAGE_PATH.'/icons/shorttitle-'.$game.'.png';
	if (file_exists($logo_path)) {
	    if ($server_name == 1)
	    {
		echo '<a target="_blank" href="'.htmlspecialchars((string)$g_options["siteurl"]).'"><img src="'.$logo_path.'" style="width:'.$width.'px;border:0px;" alt="'.htmlspecialchars((string)$g_options['sitename']).'" title="'.htmlspecialchars((string)$g_options['sitename']).'" /></a>';
	    }
	    else
	    {
		echo '<a target="_blank" href="'.htmlspecialchars((string)$g_options["siteurl"]).'"><img src="'.$logo_path.'" style="width:'.$width.'px;border:0px;" alt="'.htmlspecialchars((string)$server_data['name']).'" title="'.htmlspecialchars((string)$server_data['name']).'" /></a>';
	    }
	}
	else
	{
	    echo '<a target="_blank" href="http://www.hlxcommunity.com" style="display:block;"><img src="'.IMAGE_PATH.'/icons/title-short.png" style="width:'.$width.'px;border:0px;" alt="Realtime player statistics for Halflife2 Source Engine" title="Realtime player statistics for Halflife2 Source Engine" /></a>';
	}
    echo '</td></tr>';
    }

    if ($server_name == 1)
    {
	echo '<tr><td align="center" colspan="2" class="'.$fsize.'">';
	echo '<a target="_blank" href="'.htmlspecialchars((string)$g_options['scriptbase']).'" title="View statistics"><b>'.htmlspecialchars((string)$server_data['name']).'</b></a>';
	echo '</td></tr>';
    }

    if ($server_url == 1)
    {
	echo '<tr><td align="center" colspan="2" class="'.$fsize.'">';
	echo '<a href="steam://connect/'.htmlspecialchars((string)$server_data['addr']).'" title="Connect to Server"><b>'.htmlspecialchars((string)$server_data['addr']).'</b></a>';
	echo '</td></tr>';
    }

    if ($show_password != '')
    {
        echo '<tr><td align="center" colspan="2" class="'.$fsize.'">';
        echo '<b>Password:&nbsp;'.hlx_h($show_password).'</b>';
        echo '</td></tr>';
    }

    if ($map_image == 1)
    {
        $mapimg = getImage("/games/{$game}/maps/{$server_data['act_map']}");
        if (!$mapimg || !file_exists($mapimg['path'])) {
            $mapimg = getImage("/games/{$game}/maps/default");
            if (!$mapimg || !file_exists($mapimg['path'])) {
                $mapimg = getImage("/nomap");
            }
        }
	
	echo '<tr><td align="center" colspan="2">';
        $map_url = isset($mapimg['url']) ? $mapimg['url'] : '';
	echo '<a target="_blank" href="'.htmlspecialchars((string)$g_options['scriptbase']).'/hlstats.php?mode=mapinfo&amp;map='.urlencode((string)$server_data['act_map']).'&amp;game='.$game.'"><img src="' . htmlspecialchars($map_url) . '" style="width:'.$width.'px;border:0px" alt="'.htmlspecialchars((string)$server_data['act_map']).'" title="'.htmlspecialchars((string)$server_data['act_map']).'" /></a>'; 
	echo '</td></tr>';
    }

    if ($show_summary == 1)
    {
	echo '<tr><td align="left" style="padding-left:2px" class="'.$fsize.'">';
	echo 'Players:'; 
	echo '</td><td align="right" style="padding-right:2px;" class="'.$fsize.'">';
	echo number_format((int)$server_data['players']); 
	echo '</td></tr>';

	echo '<tr><td align="left" style="padding-left:2px" class="'.$fsize.'">';
	echo 'Kills:'; 
	echo '</td><td align="right" style="padding-right:2px;" class="'.$fsize.'">';
	echo number_format((int)$server_data['kills']); 
	echo '</td></tr>';

	if ($server_data['headshots'] > 0)
	{
	    echo '<tr><td align="left" style="padding-left:2px" class="'.$fsize.'">';
	    echo 'Headshots:'; 
	    echo '</td><td align="right" style="padding-right:2px;" class="'.$fsize.'">';
	    echo number_format((int)$server_data['headshots']); 
	    echo '</td></tr>';
	}
    }

    if ($map_name == 1) {
	echo '<tr><td align="left" style="padding-left:2px" class="'.$fsize.'">';
	echo 'Map:'; 
	echo '</td><td align="right" style="padding-right:2px;" class="'.$fsize.'">';
	echo htmlspecialchars((string)$server_data['act_map']); 
	echo '</td></tr>';
    }
    
    $map_started = (int)$server_data['map_started'];
    $stamp = $map_started==0?0:time() - $map_started;
    $hours = sprintf("%02d", floor($stamp / 3600));
    $min   = sprintf("%02d", floor(($stamp % 3600) / 60));
    $sec   = sprintf("%02d", floor($stamp % 60)); 
    echo '<tr><td align="left" style="padding-left:2px" class="'.$fsize.'">';
    echo 'Map Time:'; 
    echo '</td><td align="right" style="padding-right:2px;" class="'.$fsize.'">';
    echo $hours.':'.$min.':'.$sec; 
    echo '</td></tr>';
    echo '<tr><td align="left" style="padding-left:2px;border-bottom:1px solid #000000;" class="'.$fsize.'">';
    echo 'Online:'; 
    echo '</td><td align="right" style="padding-right:2px;border-bottom:1px solid #000000;" class="'.$fsize.'">';
    echo $server_data['act_players'].'/'.$server_data['max_players']; 
    echo '</td></tr>';

    if ($show_players == 1)
    {
	echo '<tr><td colspan="2"><table width="100%" border="0" cellpadding="0" cellspacing="0">';

	unset($team_colors);
	$statsdata = $db->query("
	    SELECT 
		team, 
		name, 
		teamkills, 
		teamdeaths, 
		teamheadshots, 
		teamping, 
		teamskill, 
		teamshots, 
		teamhits, 
		teamjointime, 
		IFNULL(playerlist_bgcolor,'#D5D5D5') as playerlist_bgcolor, 
		IFNULL(playerlist_color,'#050505') AS playerlist_color, 
		IFNULL(playerlist_index, 99 ) AS playerlist_index
	    FROM 
		hlstats_Teams
	    RIGHT JOIN
		(SELECT 
		    team, 
		    sum( kills ) AS teamkills, 
		    sum( deaths ) AS teamdeaths, 
		    sum( headshots ) AS teamheadshots, 
		    avg( ping /2 ) AS teamping, 
		    avg( skill ) AS teamskill, 
		    sum( shots ) AS teamshots, 
		    sum( hits ) AS teamhits, 
		    sum( unix_timestamp( NOW( ) ) - connected ) AS teamjointime
		FROM 
		    hlstats_Livestats
		WHERE 
		    server_id = $server_id
		    AND connected >0
		GROUP BY 
		    team
		ORDER BY 
		    teamkills
		) teaminfo
	    ON
		code = team
	    AND
		hlstats_Teams.game = '{$game_escaped}'
	    ORDER BY 
		playerlist_index
	    LIMIT 0 , 30
	    ");

	$teamdata = array();
	$playerdata = array();
	$teamno = 0;

	while ($thisteam = $db->fetch_array($statsdata))
	{
	    $teamdata[$teamno] = $thisteam;
	    $thisteam_escaped = $db->escape($thisteam['team']);
	    $pldata = $db->query("
		SELECT
		    player_id, 
		    name, 
		    kills, 
		    deaths, 
		    headshots, 
		    ping, 
		    skill, 
		    shots, 
		    hits, 
		    connected, 
		    skill_change, 
		    cli_flag,
                    cli_country
		FROM 
		    hlstats_Livestats 
		WHERE 
		    server_id = $server_id 
		    AND team = '{$thisteam_escaped}'
		ORDER BY 
		    kills DESC
	    ");

            while ($thisplayer = $db->fetch_array($pldata))
            {
                $playerdata[$teamno][] = $thisplayer;
            }
            if ($pldata) { $db->free_result($pldata); }
            $teamno++;
        }
        if ($statsdata) { $db->free_result($statsdata); } 
	$curteam = 0;

	while (isset($teamdata[$curteam]))
	{
	    $j=0;
	    $thisteam = $teamdata[$curteam];
            $teamcolor = 'background:'.$thisteam['playerlist_bgcolor'].';color:'.$thisteam['playerlist_color'];
            $bordercolor = 'background:'. $thisteam['playerlist_bgcolor'].';color:'.$thisteam['playerlist_color'].';border-top:1px '.$thisteam['playerlist_color'].' solid';

            $team_name_str = isset($thisteam['name']) ? (string)$thisteam['name'] : '';
            $team_code_str = isset($thisteam['team']) ? (string)$thisteam['team'] : '';
            $team_display_name = $team_name_str ? htmlspecialchars($team_name_str) : ($team_code_str ? htmlspecialchars(ucfirst(strtolower($team_code_str))) : 'Unassigned');

            while (isset($playerdata[$curteam][$j]))
            {
                $thisplayer = $playerdata[$curteam][$j];
            echo '<tr style="'.$teamcolor.'">';
            echo '<td align="left" width="85%" style="'.$teamcolor.';padding-left:3px;" class="'.$fsize.'">';
                if (isset($thisplayer))
                {
                    // Multi-byte safe string truncation
                    if (mb_strlen((string)$thisplayer['name'], 'UTF-8') > 50)
                    {
                        $thisplayer['name'] = mb_substr((string)$thisplayer['name'], 0, 50, 'UTF-8');
                    }
                    echo '<a target="_blank" style="color:'.$thisteam['playerlist_color'].';" href="'.htmlspecialchars((string)$g_options['scriptbase']).'/hlstats.php?mode=playerinfo&amp;player='.$thisplayer['player_id'].'" title="Player Details">';
                    if ($show_flags == 1)
                    {
                        $country_name = !empty($thisplayer['cli_country']) ? strtolower((string)$thisplayer['cli_country']) : 'unknown';
                        $flag_code = !empty($thisplayer['cli_flag']) ? $thisplayer['cli_flag'] : 'ZZ';
                        echo '<img src="'.getFlag($flag_code).'" alt="'.ucfirst($country_name).'" title="'.ucfirst($country_name).'">&nbsp;';
                    }
                    echo '<span style="vertical-align:middle;">'.hlx_h((string)$thisplayer['name']).'</span></a>';
                }
                else
                {
                    echo '&nbsp;';
                }
            echo '</td>';
            echo '<td align="right" width="15%" style="'.$teamcolor.';padding-right:3px" class="'.$fsize.'">';
                if (isset($thisplayer))
                {
                    echo $thisplayer['kills'];
                }
                else
                {
                    echo '&nbsp;';
                }
            echo '&nbsp;:&nbsp;';
                if (isset($thisplayer))
                {
                    echo $thisplayer['deaths'];
                }
                else
                {
                    echo '&nbsp;';
                }
            echo '</td>';
            echo '</tr>';
            $j++;
            }

        if ($show_teams == 1)
        {
            if ($team_display_name)
            {
                echo '<tr style="'.$teamcolor.'">';
                echo '<td align="left" width="85%" style="'.$bordercolor.';'.$teamcolor.';padding-left:3px;" class="'.$fsize.'">';
                echo '&nbsp;<b>'.$team_display_name.'</b>';

                if ($show_team_wins == 1) {
                    $team_idx  = (int)$thisteam['playerlist_index'];
                    $team_code = (string)$thisteam['team'];
                    $bucket    = getTeamBucket($team_code, $team_idx);
                    $team_wins = 0;

                    if ($bucket === 1) {
                        $team_wins = (int)$server_data['map_ct_wins'];
                    } elseif ($bucket === 2) {
                        $team_wins = (int)$server_data['map_ts_wins'];
                    }

                    if ($team_wins > 0) {
                        echo '&nbsp;('.$team_wins.' wins)';
                    }
                }
                echo '</td>';
                echo '<td align="right" width="15%" style="'.$bordercolor.';'.$teamcolor.';padding-right:3px" class="'.$fsize.'">';
                if (count($teamdata[$curteam]) > 0)
                {
                    echo $teamdata[$curteam]['teamkills'];
                }
                else
                {
                    echo '&nbsp;';
                }
                echo '&nbsp;:&nbsp;';
                if (count($teamdata[$curteam]) > 0)
                {
                    echo $teamdata[$curteam]['teamdeaths'];
                }
                else
                {
                    echo '&nbsp;';
                }
                echo '</td>';
                echo '</tr>';
            }
        }
        $curteam++;
	}

        if (count($teamdata) == 0)
        {
            echo '<tr><td colspan="2" align="left" style="background:#EFEFEF;color:black" class="'.$fsize.'">';
            echo '&nbsp;No Players';
            echo '</td></tr>';
        }
        echo '</table></td></tr>';
        }

	if ($show_map_wins == 1 && isset($server_data['map_ct_wins']) && isset($server_data['map_ts_wins']))
        {
            $ct_val = (int)$server_data['map_ct_wins'];
            $ts_val = (int)$server_data['map_ts_wins'];

            $t1_name = 'Team 1';
            $t2_name = 'Team 2';

            foreach ($game_teams as $code => $tinfo) {
                $bucket = getTeamBucket($code, (int)$tinfo['playerlist_index']);
                if ($bucket === 1 && $t1_name === 'Team 1') {
                    $t1_name = $tinfo['name'];
                } elseif ($bucket === 2 && $t2_name === 'Team 2') {
                    $t2_name = $tinfo['name'];
                }
            }

            if ($ct_val > 0 || $ts_val > 0) {
                echo '<tr><td align="center" colspan="2" class="'.$fsize.'">';
                echo '<span style="font-weight:bold;">'.htmlspecialchars($t1_name).' Wins: '.$ct_val.'</span>';
                echo '&nbsp;<span style="color:black;">:</span>&nbsp;';
                echo '<span style="font-weight:bold;">'.htmlspecialchars($t2_name).' Wins: '.$ts_val.'</span>';
                echo '</td></tr>';
            }
        }
    if ($top_players > 0)
    {
	$top_result = $db->query("
	    SELECT 
		playerId, 
		unhex(replace(hex(lastName), 'E280AE', '')) as lastName,
		flag, 
		country, 
		skill, 
		IFNULL(ROUND(kills / IF(deaths=0, 1, deaths), 2), 0.00) AS kpd, 
		IFNULL(ROUND((hits / shots * 100), 1), 0.0) AS acc
	    FROM 
		hlstats_Players 
	    WHERE 
		game='{$game_escaped}'
		AND hideranking=0
	    ORDER BY
		skill DESC, 
		kpd DESC 
	    LIMIT 0,$top_players
	");
	echo '<tr><td colspan="2"><table border="0" cellpadding="0" cellspacing="0" style="width:100%">';
	echo '<tr><td align="center" colspan="2" style="border:1px solid #000000;" class="'.$fsize.'">';
	echo '<b>TOP '.$top_players.' Players</b>';
	echo '</td></tr>';

	while ($player = $db->fetch_array($top_result))
	{
	    echo '<tr><td align="left" width="85%" style="padding-left:2px" class="'.$fsize.'">';
	    $cut_pos = 15;
	    if ($small_fonts == 1)
		$cut_pos += 10;
            $display_name = $player['lastName'];
            // Multi-byte safe string truncation
            if (mb_strlen((string)$player['lastName'], 'UTF-8') > $cut_pos)
                $display_name = mb_substr((string)$player['lastName'], 0, $cut_pos, 'UTF-8');
	    echo '<a target="_blank" href="'.htmlspecialchars((string)$g_options["scriptbase"]).'/hlstats.php?mode=playerinfo&amp;player='.$player['playerId'].'" title="Player Details">';
	    if ($show_flags == 1)
	    {
                // PHP 8 Fix: Ensure string
		if (empty($player['country']))
		    $player['country'] = 'Unknown Country';
                $country = ucfirst((string)$player['country']);
		echo '<img src="'.getFlag($player['flag']).'" alt="'.$country.'" title="'.$country.'">&nbsp;';
	    }
	    else
	    {
		if ($players_images == 1)
		{
		    echo '<img src="'.IMAGE_PATH.'/player.gif" />&nbsp;';
		}
	    }
	    echo '<span style="vertical-align:middle;">'.hlx_h((string)$display_name).'</span></a>';
	    echo '</td><td align="right" width="15%" style="padding-right:2px;" class="'.$fsize.'">';
	    echo $player['skill'];
	    echo '</td></tr>'; 
	}
        if ($top_result) { $db->free_result($top_result); }
	echo '</table></td></tr>';
    }
    echo '</table>';
    echo '</body>';
    echo '</html>';
}
?>