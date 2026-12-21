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

    global $db, $g_options;

    // Team and squad chat are only visible to logged-in admins
    $chat_is_admin = !empty($_SESSION['loggedin']) && (int)($_SESSION['acclevel'] ?? 0) >= 80;

    // Player Chat History

    // PHP 8 Fix: Null coalescing and type casting
    $player_in = isset($_GET['player']) ? $_GET['player'] : 0;
    $player = valid_request((int)$player_in, true);

    if (!$player || (int)$player <= 0) {
         error('No player ID specified.');
    }

    $player = (int)$player;

    $res_player = $db->query("
        SELECT
            unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) as lastName,
            hlstats_Players.game
        FROM
            hlstats_Players
        WHERE
            hlstats_Players.playerId = $player
    ");

    if ($db->num_rows($res_player) != 1) {
        error("No such player '$player'.");
    }

    $playerdata = $db->fetch_array($res_player);
    $db->free_result($res_player);

    // PHP 8 Fix: Ensure not null
    $raw_name = (string)($playerdata['lastName'] ?? '');

    if (mb_strlen($raw_name, 'UTF-8') > 10) {
        $pl_shortname = mb_substr($raw_name, 0, 8, 'UTF-8') . '...';
    } else {
        $pl_shortname = $raw_name;
    }

    $pl_name = htmlspecialchars($raw_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $pl_shortname = htmlspecialchars($pl_shortname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $game = isset($playerdata['game']) ? (string)$playerdata['game'] : '';

    // Security: Escape game
    $game_esc = $db->escape($game);
    $game_url = urlencode($game);
    $scripturl = htmlspecialchars((string)($g_options['scripturl'] ?? 'hlstats.php'), ENT_QUOTES, 'UTF-8');
    $deletedays = (int)($g_options['DeleteDays'] ?? 28);

    $res_game = $db->query
    ("
        SELECT
            hlstats_Games.name
        FROM
            hlstats_Games
        WHERE
            hlstats_Games.code = '$game_esc'
    ");

    if ($db->num_rows($res_game) != 1) {
        $gamename = ucfirst($game);
    } else {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($res_game);
        $gamename = ($row) ? (string)$row[0] : ucfirst($game);
    }
    $db->free_result($res_game);

    pageHeader
    (
        array ($gamename, 'Chat History', $pl_name),
        array
        (
            $gamename => $scripturl . "?game=$game_url",
            'Player Rankings' => $scripturl . "?mode=players&amp;game=$game_url",
            'Player Details' => $scripturl . "?mode=playerinfo&amp;player=$player",
            'Chat History' => ''
        ),
        ""
    );

    flush();

    $table = new Table(
        array(
            new TableColumn(
                'eventTime',
                'Date',
                'width=16'
            ),

            new TableColumn(
                'message',
                'Message',
                'width=44&sort=no&append=.&embedlink=yes&type=chatmessage'
            ),
            new TableColumn(
                'serverName',
                'Server',
                'width=24'
            ),
            new TableColumn(
                'map',
                'Map',
                'width=16'
            )
        ),
        'eventTime',
        'eventTime',
        'serverName',
        false,
        50,
        'page',
        'sort',
        'sortorder'
    );
    $surl = $g_options['scripturl'] ?? '';

    $whereclause = "hlstats_Events_Chat.playerId = $player ";

    if (!$chat_is_admin) {
        $whereclause .= "AND hlstats_Events_Chat.message_mode IN (0, 1) ";
    }

    // PHP 8 Fix: Null coalescing
    $filter = (isset($_REQUEST['filter']) && !is_array($_REQUEST['filter'])) ? trim((string)$_REQUEST['filter']) : "";

    if (!empty($filter))
    {
        $clean_filter = trim((string)preg_replace('/[()<>~"@]/', ' ', $filter));
        if ($clean_filter !== '') {
            $whereclause .= "AND MATCH (hlstats_Events_Chat.message) AGAINST ('" . $db->escape($clean_filter) . "' in BOOLEAN MODE)";
        }
    }

    $result = $db->query
    ("
        SELECT
            hlstats_Events_Chat.eventTime,
            hlstats_Events_Chat.message,
            hlstats_Events_Chat.message_mode,
            hlstats_Servers.name AS serverName,
            hlstats_Events_Chat.map
        FROM
            hlstats_Events_Chat
        LEFT JOIN
            hlstats_Servers
        ON
            hlstats_Events_Chat.serverId = hlstats_Servers.serverId
        WHERE
            $whereclause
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
            COUNT(*)
        FROM
            hlstats_Events_Chat
        LEFT JOIN
            hlstats_Servers
        ON
            hlstats_Events_Chat.serverId = hlstats_Servers.serverId
        WHERE
            $whereclause
    ");

    // PHP 8 Fix: Replace list()
    $row = $db->fetch_row($resultCount);
    $numitems = ($row) ? (int)$row[0] : 0;
    $db->free_result($resultCount);

?>
<div class="block">
<?php
    printSectionTitle('Player Chat History (Last ' . $deletedays . ' Days)');
?>
    <div class="subblock">
        <div style="float:left;">
            <span>
            <form method="get" action="<?php echo $scripturl; ?>" style="margin:0px;padding:0px;">
                <input type="hidden" name="mode" value="chathistory" />
                <input type="hidden" name="player" value="<?php echo (int)$player; ?>" />
                <strong>&#8226;</strong>
                Filter: <input type="text" name="filter" value="<?php echo hlx_h($filter); ?>" />
                <input type="submit" value="View" class="smallsubmit" />
                <?php if ($chat_is_admin): ?>
                    <span class="fSmall" style="margin-left:12px;">
                        🔒 <em>Admin view: TEAM and SQUAD chat lines are hidden from public visitors</em>
                    </span>
                <?php endif; ?>
            </form>
            </span>
        </div>
        <div style="clear:both;"></div>
    </div>
    <div style="clear: both; padding-top: 20px;"></div>
<?php
    $table->draw($result, $numitems, 95);
    if ($result) {
        $db->free_result($result);
    }
?><br /><br />
    <div class="subblock">
        <div style="float:right;">
            Go to: <a href="<?php echo $scripturl . '?mode=playerinfo&amp;player=' . (int)$player; ?>"><?php echo $pl_name; ?>'s Statistics</a>
        </div>
        <div style="clear:both;"></div>
    </div>
</div>