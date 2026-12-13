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

    // Action Details

    // Addon created by Rufus (rufus@nonstuff.de)

    // PHP 8 Fix: Null coalescing and casting
    $action_in = (isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : '';
    $action = valid_request($action_in, false);

    if (!$action) {
        error('No action ID specified.');
    }

    $game = (string)($game ?? '');
    $action_escaped = $db->escape($action);
    $game_escaped = $db->escape($game);

    $res_act = $db->query("
        SELECT
            for_PlayerActions, for_PlayerPlayerActions, description
        FROM
            hlstats_Actions
        WHERE
            code='{$action_escaped}'
            AND game='{$game_escaped}'
        LIMIT 1
    ");

    if ($db->num_rows($res_act) < 1)
    {
        $act_name = ucfirst($action);
        $actiondata['for_PlayerActions'] = 1; // dummy these out, this should never happen?
        $actiondata['for_PlayerPlayerActions'] = 0;
        $db->free_result($res_act);
    }
    else
    {
        $actiondata = $db->fetch_array($res_act);
        $db->free_result($res_act);
        $act_name = $actiondata['description'];
    }

    $gamename = ucfirst($game);
    $res_game = $db->query("SELECT name FROM hlstats_Games WHERE code='{$game_escaped}'");
    if ($db->num_rows($res_game) != 1) {
        error('Invalid or no game specified.');
    } else {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($res_game);
        $gamename = ($row && (string)$row[0] !== '') ? (string)$row[0] : ucfirst($game);
        $db->free_result($res_game);
    }

    pageHeader(
        array($gamename, 'Action Details', $act_name),
        array(
            $gamename => ($g_options['scripturl'] ?? 'hlstats.php') . "?game=" . urlencode($game),
            'Action Statistics' => ($g_options['scripturl'] ?? 'hlstats.php') . "?mode=actions&game=" . urlencode($game),
            'Action Details' => ''
        ),
        $act_name
    );

    $table = new Table(
        array(
            new TableColumn(
                'playerName',
                'Player',
                'width=45&align=left&flag=1&link=' . urlencode('mode=playerinfo&player=%k')
            ),
            new TableColumn(
                'obj_count',
                'Achieved',
                'width=25&align=right'
            ),
            new TableColumn(
                'obj_bonus',
                'Skill Bonus Total',
                'width=25&align=right&sort=no'
            )
        ),
        'playerId',
        'obj_count',
        'playerName',
        true,
        40
    );

    // Initialize counts
    $numitems = 0;
    $totalact = 0;

    // PHP 8 Fix: Check key existence
    if (isset($actiondata['for_PlayerActions']) && $actiondata['for_PlayerActions'] == 1)
    {
        $result = $db->query("
            SELECT
                hlstats_Events_PlayerActions.playerId,
                unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS playerName,
                hlstats_Players.flag as flag,
                COUNT(hlstats_Events_PlayerActions.id) AS obj_count,
                COUNT(hlstats_Events_PlayerActions.id) * hlstats_Actions.reward_player AS obj_bonus
            FROM
                hlstats_Events_PlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerActions.playerId AND
                hlstats_Events_PlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
            GROUP BY
                hlstats_Events_PlayerActions.playerId,
                hlstats_Players.lastName,
                hlstats_Players.flag,
                hlstats_Actions.reward_player
            ORDER BY
                $table->sort $table->sortorder,
                $table->sort2 $table->sortorder
            LIMIT $table->startitem,$table->numperpage
        ");

        $resultCount = $db->query("
            SELECT
                COUNT(DISTINCT hlstats_Events_PlayerActions.playerId),
                COUNT(hlstats_Events_PlayerActions.id)
            FROM
                hlstats_Events_PlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerActions.playerId AND
                hlstats_Events_PlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
        ");
    }

    elseif (isset($actiondata['for_PlayerPlayerActions']) && $actiondata['for_PlayerPlayerActions'] == 1)
    {
        $result = $db->query("
            SELECT
                hlstats_Events_PlayerPlayerActions.playerId,
                unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS playerName,
                hlstats_Players.flag as flag,
                COUNT(hlstats_Events_PlayerPlayerActions.id) AS obj_count,
                COUNT(hlstats_Events_PlayerPlayerActions.id) * hlstats_Actions.reward_player AS obj_bonus
            FROM
                hlstats_Events_PlayerPlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerPlayerActions.playerId AND
                hlstats_Events_PlayerPlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
            GROUP BY
                hlstats_Events_PlayerPlayerActions.playerId,
                hlstats_Players.lastName,
                hlstats_Players.flag,
                hlstats_Actions.reward_player
            ORDER BY
                $table->sort $table->sortorder,
                $table->sort2 $table->sortorder
            LIMIT $table->startitem,$table->numperpage
        ");

        $resultCount = $db->query("
            SELECT
                COUNT(DISTINCT hlstats_Events_PlayerPlayerActions.playerId),
                COUNT(hlstats_Events_PlayerPlayerActions.id)
            FROM
                hlstats_Events_PlayerPlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerPlayerActions.playerId AND
                hlstats_Events_PlayerPlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
        ");
    }

    if (isset($resultCount)) {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($resultCount);
        $numitems = ($row) ? (int)$row[0] : 0;
        $totalact = ($row) ? (int)$row[1] : 0;
        $db->free_result($resultCount);
    }

    if ($totalact == 0)
    {
        // Free previously assigned empty result before querying TeamBonuses
        if (isset($result) && $result) {
            $db->free_result($result);
            $result = null;
        }

        $resultCount = $db->query("
            SELECT
                COUNT(DISTINCT hlstats_Events_TeamBonuses.playerId),
                COUNT(hlstats_Events_TeamBonuses.id)
            FROM
                hlstats_Events_TeamBonuses, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_TeamBonuses.playerId AND
                hlstats_Events_TeamBonuses.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
        ");

        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($resultCount);
        $numitems = ($row) ? (int)$row[0] : 0;
        $totalact = ($row) ? (int)$row[1] : 0;
        $db->free_result($resultCount);

        if ($totalact > 0) {
            $result = $db->query("
                SELECT
                    hlstats_Events_TeamBonuses.playerId,
                    unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS playerName,
                    hlstats_Players.flag as flag,
                    COUNT(hlstats_Events_TeamBonuses.id) AS obj_count,
                    COUNT(hlstats_Events_TeamBonuses.id) * hlstats_Actions.reward_player AS obj_bonus
                FROM
                    hlstats_Events_TeamBonuses, hlstats_Players, hlstats_Actions
                WHERE
                    hlstats_Actions.code = '{$action_escaped}' AND
                    hlstats_Players.game = '{$game_escaped}' AND
                    hlstats_Players.playerId = hlstats_Events_TeamBonuses.playerId AND
                    hlstats_Events_TeamBonuses.actionId = hlstats_Actions.id AND
                    hlstats_Players.hideranking = '0'
                GROUP BY
                    hlstats_Events_TeamBonuses.playerId,
                    hlstats_Players.lastName,
                    hlstats_Players.flag,
                    hlstats_Actions.reward_player
                ORDER BY
                    $table->sort $table->sortorder,
                    $table->sort2 $table->sortorder
                LIMIT $table->startitem,$table->numperpage
            ");
        }
    }
?>
<div class="block">
    <?php printSectionTitle('Action Details'); ?>

    <div class="subblock">
        <div style="float:left;">
            <strong><?php echo htmlspecialchars((string)$act_name, ENT_QUOTES, 'UTF-8'); ?></strong> from a total of <strong><?php echo number_format((int)$totalact); ?></strong> achievements (Last <?php echo htmlspecialchars((string)($g_options['DeleteDays'] ?? 28), ENT_QUOTES, 'UTF-8'); ?> Days)
        </div>
        <div style="float:right;">
            Back to <a href="<?php echo htmlspecialchars((string)($g_options['scripturl'] ?? ''), ENT_QUOTES, 'UTF-8') . "?mode=actions&amp;game=" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8'); ?>">Action Statistics</a>
        </div>
    </div>
    <div style="clear:both;padding:2px;"></div>
</div>
<?php
    if (!empty($result)) {
        $table->draw($result, $numitems, 95, 'center');
        $result = null;
    }

    if (isset($actiondata['for_PlayerPlayerActions']) && $actiondata['for_PlayerPlayerActions'] == 1)
    {
        $table = new Table(
        array(
            new TableColumn(
                'playerName',
                'Player',
                'width=45&align=left&flag=1&link=' . urlencode('mode=playerinfo&player=%k')
            ),
            new TableColumn(
                'obj_count',
                'Times Victimized',
                'width=25&align=right'
            ),
            new TableColumn(
                'obj_bonus',
                'Skill Bonus Total',
                'width=25&align=right&sort=no'
            )
        ),
        'victimId',
        'obj_count',
        'playerName',
        true,
        40,
        'vpage'
        );

        $result = $db->query("
            SELECT
                hlstats_Events_PlayerPlayerActions.victimId,
                unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS playerName,
                hlstats_Players.flag as flag,
                COUNT(hlstats_Events_PlayerPlayerActions.id) AS obj_count,
                COUNT(hlstats_Events_PlayerPlayerActions.id) * hlstats_Actions.reward_player * -1 AS obj_bonus
            FROM
                hlstats_Events_PlayerPlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerPlayerActions.victimId AND
                hlstats_Events_PlayerPlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
            GROUP BY
                hlstats_Events_PlayerPlayerActions.victimId,
                hlstats_Players.lastName,
                hlstats_Players.flag,
                hlstats_Actions.reward_player
            ORDER BY
                $table->sort $table->sortorder,
                $table->sort2 $table->sortorder
            LIMIT $table->startitem,$table->numperpage
        ");

        $resultCount = $db->query("
            SELECT
                COUNT(DISTINCT hlstats_Events_PlayerPlayerActions.victimId),
                COUNT(hlstats_Events_PlayerPlayerActions.id)
            FROM
                hlstats_Events_PlayerPlayerActions, hlstats_Players, hlstats_Actions
            WHERE
                hlstats_Actions.code = '{$action_escaped}' AND
                hlstats_Players.game = '{$game_escaped}' AND
                hlstats_Players.playerId = hlstats_Events_PlayerPlayerActions.victimId AND
                hlstats_Events_PlayerPlayerActions.actionId = hlstats_Actions.id AND
                hlstats_Players.hideranking = '0'
        ");

        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($resultCount);
        $numitems = ($row) ? (int)$row[0] : 0;
        $totalact = ($row) ? (int)$row[1] : 0;
        $db->free_result($resultCount);
?>
<div class="block">
    <a name="victims"><?php printSectionTitle("Action Victim Details"); ?></a>
    <div class="subblock">
        <div style="float:left;">
            <strong>Victims of <?php echo htmlspecialchars((string)$act_name, ENT_QUOTES, 'UTF-8'); ?></strong> (Last <?php echo htmlspecialchars((string)($g_options['DeleteDays'] ?? 28), ENT_QUOTES, 'UTF-8'); ?> Days)
        </div>
    </div>
    <div style="clear:both;padding:2px;"></div>
</div>
<?php
        $table->draw($result, $numitems, 95, 'center');
        if ($result) {
            $db->free_result($result);
        }
    }
?>