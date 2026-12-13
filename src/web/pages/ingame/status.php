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

/** @var DB_mysql $db */
    if (!defined('IN_HLSTATS')) {
        die('Do not access this file directly.');
    }

    require(PAGE_PATH.'/livestats.php');

    global $db, $game;

    // PHP 8 Fix: Null coalescing and casting
    $server_id = (int)($_GET['server_id'] ?? 1);
    if ($server_id <= 0) $server_id = 1;

    $game = (string)($game ?? '');
    // Security: Escape game variable
    $game_esc = $db->escape($game);

    $query= "
            SELECT
                count(*)
            FROM
                hlstats_Players
            WHERE
                game='$game_esc'
    ";

    $result = $db->query($query);
    // PHP 8 Fix: Replace list()
    $row = $db->fetch_row($result);
    $total_players = ($row) ? (int)$row[0] : 0;
    if ($result) {
        $db->free_result($result);
    }

    $query= "
            SELECT
                SUM(kills),
                SUM(headshots),
                count(serverId)
            FROM
                hlstats_Servers
            WHERE
                game='$game_esc'
    ";

    $result = $db->query($query);
    // PHP 8 Fix: Replace list()
    $row = $db->fetch_row($result);
    $total_kills = ($row) ? (int)$row[0] : 0;
    $total_headshots = ($row) ? (int)$row[1] : 0;
    $total_servers = ($row) ? (int)$row[2] : 0;
    if ($result) {
        $db->free_result($result);
    }

    // Security: Escape server_id
    $server_id_esc = $db->escape((string)$server_id);

    $query= "
            SELECT
                serverId,
                name,
                IF(publicaddress != '',
                    publicaddress,
                    concat(address, ':', port)
                ) AS addr,
                kills,
                headshots,
                act_players,
                max_players,
                act_map,
                map_started,
                map_ct_wins,
                map_ts_wins
            FROM
                hlstats_Servers
            WHERE
                serverId='$server_id_esc'
            ORDER BY
                name ASC,
                addr ASC
        ";
        $db->query($query);
        $servers = array();

        while ($rowdata = $db->fetch_array()) {
            $servers[] = $rowdata;
        }
        $db->free_result();

        $server_count = count($servers);
        for ($i = 0; $i < $server_count; $i++) {
            $rowdata = $servers[$i];
            $current_srv_id = (int)$rowdata['serverId'];
            $c = ($i % 2) + 1;
            $addr = (string)($rowdata['addr'] ?? '');
            $kills     = (int)($rowdata['kills'] ?? 0);
            $headshots = (int)($rowdata['headshots'] ?? 0);
            $player_string = ((int)($rowdata['act_players'] ?? 0)) . "/" . ((int)($rowdata['max_players'] ?? 0));
            $map_teama_wins = (int)($rowdata['map_ct_wins'] ?? 0);
            $map_teamb_wins = (int)($rowdata['map_ts_wins'] ?? 0);
?>

    <table class="data-table">
        <tr class="data-table-head">
            <td style="width:37%;" class="fSmall">&nbsp;Server</td>
            <td style="width:23%;" class="fSmall">&nbsp;Address</td>
            <td style="width:6%;text-align:center;" class="fSmall">&nbsp;Map</td>
            <td style="width:6%;text-align:center;" class="fSmall">&nbsp;Played</td>
            <td style="width:10%;text-align:center;" class="fSmall">&nbsp;Players</td>
            <td style="width:6%;text-align:center;" class="fSmall">&nbsp;Kills</td>
            <td style="width:6%;text-align:center;" class="fSmall">&nbsp;Headshots</td>
            <td style="width:6%;text-align:center;" class="fSmall">&nbsp;Hpk</td>
        </tr>
        <tr class="bg1" valign="middle">
            <td class="fSmall"><?php
                echo '<strong>' . htmlspecialchars((string)($rowdata['name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</strong>';
            ?></td>
            <td class="fSmall"><?php
                echo htmlspecialchars($addr, ENT_QUOTES, 'UTF-8');
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                echo htmlspecialchars((string)($rowdata['act_map'] ?? ''), ENT_QUOTES, 'UTF-8');
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                $map_started = (int)($rowdata['map_started'] ?? 0);
                // Prevent negative timer on clock skew
                $stamp = ($map_started > 0) ? max(0, time() - $map_started) : 0;
                $hours = sprintf('%02d', floor($stamp / 3600));
                $min   = sprintf('%02d', floor(($stamp % 3600) / 60));
                $sec   = sprintf('%02d', floor($stamp % 60));
                echo "$hours:$min:$sec";
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                echo htmlspecialchars((string)$player_string, ENT_QUOTES, 'UTF-8');
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                echo number_format($kills);
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                echo number_format($headshots);
            ?></td>
            <td style="text-align:center;" class="fSmall"><?php
                if ($kills > 0)
                    echo sprintf('%.4f', ($headshots / $kills));
                else
                    echo sprintf('%.4f', 0);
            ?></td>
        </tr>
    </table>

<?php
    printserverstats($current_srv_id);

    }  // for servers
?>