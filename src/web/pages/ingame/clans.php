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

    global $db, $game, $g_options;

    $game = (string)($game ?? '');

    // Security: Escape game variable
    $game_esc = $db->escape($game);

    // Clan Rankings
    $db->query("SELECT name FROM hlstats_Games WHERE code='$game_esc'");
    if ($db->num_rows() < 1) {
        error("No such game '$game'.");
    }

    // PHP 8 Fix: Replace list()
    $row = $db->fetch_row();
    $gamename = ($row) ? (string)$row[0] : '';
    $db->free_result();

    pageHeader(
        array($gamename, 'Clan Rankings'),
        array($gamename => "%s?game=" . urlencode($game), 'Clan Rankings' => '')
    );

    $minmembers = isset($_GET['minmembers']) ? valid_request((int)$_GET['minmembers'], true) : 3;
    if ($minmembers < 1) {
        $minmembers = 1;
    }

    $table = new Table(
        array(
            new TableColumn(
                'name',
                'Clan',
                'width=25&icon=clan&link=' . urlencode('mode=claninfo&clan=%k')
            ),
            new TableColumn(
                'tag',
                'Tag',
                'width=15&align=center'
            ),
            new TableColumn(
                'skill',
                'Avg. Points',
                'width=8&align=right&skill_change=1'
            ),
            new TableColumn(
                'nummembers',
                'Members',
                'width=5&align=right'
            ),
            new TableColumn(
                'activity',
                'Activity',
                'width=8&type=bargraph'
            ),
            new TableColumn(
                'connection_time',
                'Connection Time',
                'width=13&align=right&type=timestamp'
            ),
            new TableColumn(
                'kills',
                'Kills',
                'width=7&align=right'
            ),
            new TableColumn(
                'deaths',
                'Deaths',
                'width=7&align=right'
            ),
            new TableColumn(
                'kpd',
                'K:D',
                'width=7&align=right'
            )
        ),
        'clanId',
        'skill',
        'kpd',
        true
    );

    $result = $db->query("
        SELECT
            hlstats_Clans.clanId,
            unhex(replace(hex(hlstats_Clans.name), 'E280AE', '')) AS name,
            unhex(replace(hex(hlstats_Clans.tag), 'E280AE', '')) AS tag,
            COUNT(hlstats_Players.playerId) AS nummembers,
            SUM(hlstats_Players.kills) AS kills,
            SUM(hlstats_Players.deaths) AS deaths,
            SUM(hlstats_Players.connection_time) AS connection_time,
            ROUND(AVG(hlstats_Players.skill)) AS skill,
            IFNULL(ROUND(SUM(hlstats_Players.kills)/NULLIF(SUM(hlstats_Players.deaths), 0), 2), '-') AS kpd,
            TRUNCATE(AVG(activity),2) as activity
        FROM
            hlstats_Clans,
            hlstats_Players
        WHERE
            hlstats_Clans.game = '$game_esc'
            AND hlstats_Clans.hidden <> 1
            AND hlstats_Players.clan = hlstats_Clans.clanId
            AND hlstats_Players.hideranking = 0
        GROUP BY
            hlstats_Clans.clanId
        HAVING
            activity >= 0 AND
            nummembers >= $minmembers
        ORDER BY
            $table->sort $table->sortorder,
            $table->sort2 $table->sortorder,
            name ASC
        LIMIT
            $table->startitem,$table->numperpage
    ");

    $resultCount = $db->query("
        SELECT
            hlstats_Clans.clanId,
            AVG(hlstats_Players.activity) as activity
        FROM
            hlstats_Clans,
            hlstats_Players
        WHERE
            hlstats_Clans.game = '$game_esc'
            AND hlstats_Clans.hidden <> 1
            AND hlstats_Players.clan = hlstats_Clans.clanId
            AND hlstats_Players.hideranking = 0
        GROUP BY
            hlstats_Clans.clanId
        HAVING
            activity >= 0 AND
            COUNT(hlstats_Players.playerId) >= $minmembers
    ");

    // PHP 8 Fix: Use object method for num_rows
    $numitems = ($resultCount) ? $db->num_rows($resultCount) : 0;
    if ($resultCount) {
        $db->free_result($resultCount);
    }

    $table->draw($result, $numitems, 100);
    if ($result) {
        $db->free_result($result);
    }
?>