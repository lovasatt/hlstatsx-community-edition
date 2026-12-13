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

    // Player Awards History
    // PHP 8 Fix: Strict casting
    $player_input = (isset($_GET['player']) && is_scalar($_GET['player'])) ? (int)$_GET['player'] : 0;
    $player = $player_input;

    if ($player <= 0) {
        error("No player ID specified.");
    }

    $db->query("
        SELECT
            unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS lastName,
            hlstats_Players.game
        FROM
            hlstats_Players
        WHERE
            hlstats_Players.playerId = $player
    ");

    if ($db->num_rows() != 1) {
        error("No such player '$player'.");
    }

    $playerdata = $db->fetch_array();
    $db->free_result();
    $raw_name = (string)($playerdata['lastName'] ?? '');

    // Multi-byte (UTF-8) safe truncation
    if (mb_strlen($raw_name, 'UTF-8') > 10) {
        $pl_shortname = mb_substr($raw_name, 0, 8, 'UTF-8') . '...';
    } else {
        $pl_shortname = $raw_name;
    }

    $pl_name = htmlspecialchars($raw_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $pl_shortname = htmlspecialchars($pl_shortname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $game = (string)($playerdata['game'] ?? '');
    $game_esc = $db->escape($game);

    $db->query("
        SELECT
            hlstats_Games.name
        FROM
            hlstats_Games
        WHERE
            hlstats_Games.code = '$game_esc'
    ");

    if ($db->num_rows() != 1) {
        $gamename = ucfirst($game);
        $db->free_result();
    } else {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row();
        $gamename = ($row) ? $row[0] : ucfirst($game);
        $db->free_result();
    }

    $scripturl = htmlspecialchars((string)($g_options['scripturl'] ?? 'hlstats.php'), ENT_QUOTES, 'UTF-8');

    pageHeader
    (
        array ($gamename, 'Awards History', $pl_name),
        array
        (
            $gamename => $scripturl . "?game=" . urlencode($game),
            'Player Rankings' => $scripturl . "?mode=players&amp;game=" . urlencode($game),
            'Player Details' => $scripturl . "?mode=playerinfo&amp;player=$player",
            'Awards History' => ''
        ),
        ""
    );

    flush();
    $cnttext = 'Earned';
    $lnktext = '&link=' . urlencode("mode=playerawards&player=" . $player . "&awardId=%k");

    $awardId = null;
    if (isset($_GET['awardId']) && is_numeric($_GET['awardId'])) {
        $awardId = (int)$_GET['awardId'];
        $cnttext = 'Kills on Day';
        $lnktext = '';
    }

    $table = new Table
    (
        array
        (
            new TableColumn
            (
                'awardTime',
                (isset($awardId))?'Date':'Date Last Earned',
                'width=17'
            ),
            new TableColumn(
                'name',
                'Name',
                'width=23'
            ),
            new TableColumn(
                'verb',
                'Description',
                'width=50'.$lnktext
            ),
            new TableColumn(
                'count',
                $cnttext,
                'width=10&align=right'
            )
        ),
        'awardId',
        'awardTime',
        'name',
        false,
        50,
        'page',
        'sort',
        'sortorder'
    );
    $surl = $g_options['scripturl'] ?? '';

    if (isset($awardId))
    {
        $result = $db->query
        ("
            SELECT
                hlstats_Players_Awards.awardTime,
                hlstats_Awards.name,
                hlstats_Awards.verb,
                hlstats_Players_Awards.count,
                hlstats_Awards.awardId
            FROM
                hlstats_Players_Awards
            INNER JOIN
                hlstats_Awards
            ON
                hlstats_Awards.awardId = hlstats_Players_Awards.awardId
            WHERE
                hlstats_Players_Awards.playerId = $player
                AND hlstats_Players_Awards.awardId = $awardId
            ORDER BY
                $table->sort $table->sortorder,
                $table->sort2 $table->sortorder
            LIMIT
                $table->startitem,
                $table->numperpage
        ");
        $resultCount = $db->query
        ("
            SELECT
                COUNT(hlstats_Players_Awards.awardId)
            FROM
                hlstats_Players_Awards
            WHERE
                hlstats_Players_Awards.playerId = $player
                AND hlstats_Players_Awards.awardId = $awardId
        ");
    }
    else
    {
        $result = $db->query
        ("
            SELECT
                MAX(hlstats_Players_Awards.awardTime) AS awardTime,
                hlstats_Awards.name,
                hlstats_Awards.verb,
                COUNT(hlstats_Players_Awards.awardId) AS count,
                hlstats_Awards.awardId
            FROM
                hlstats_Players_Awards
            INNER JOIN
                hlstats_Awards
            ON
                hlstats_Awards.awardId = hlstats_Players_Awards.awardId
            WHERE
                hlstats_Players_Awards.playerId = $player
            GROUP BY
                hlstats_Awards.awardId,
                hlstats_Awards.name,
                hlstats_Awards.verb
            ORDER BY
                $table->sort $table->sortorder,
                $table->sort2 $table->sortorder
            LIMIT
                $table->startitem,
                $table->numperpage
        ");
        $resultCount = $db->query
        ("
            SELECT
                COUNT(DISTINCT hlstats_Players_Awards.awardId)
            FROM
                hlstats_Players_Awards
            WHERE
                hlstats_Players_Awards.playerId = $player
        ");
    }

    // PHP 8 Fix: Safe num_rows check instead of list()
    $countRow = $db->fetch_row($resultCount);
    $db->free_result($resultCount);
    // For GROUP BY queries (the else block), num_rows returns the number of groups, which is what we want for pagination
    $numitems = ($countRow) ? (int)$countRow[0] : 0;
?>

<div class="block">
<?php
    printSectionTitle('Player Awards History');
    if ($numitems > 0)
    {
        $table->draw($result, $numitems, 95);
    }
    if ($result) {
        $db->free_result($result);
    }
?><br /><br />
    <div class="subblock">
        <div style="float:right;">
            Go to: <a href="<?php echo htmlspecialchars((string)($g_options['scripturl'] ?? 'hlstats.php'), ENT_QUOTES, 'UTF-8') . "?mode=playerinfo&amp;player=$player"; ?>"><?php echo $pl_name; ?>'s Statistics</a>
        </div>
    </div>
</div>