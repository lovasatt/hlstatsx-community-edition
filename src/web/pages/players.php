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

// Initialize variables
    $game = isset($game) ? (string)$game : '';
    $game_esc = $db->escape($game);
    $game_url = urlencode($game);
    $scripturl = htmlspecialchars((string)($g_options['scripturl'] ?? 'hlstats.php'), ENT_QUOTES, 'UTF-8');

    // Player Rankings
    $db->query("
        SELECT
            hlstats_Games.name
        FROM
            hlstats_Games
        WHERE
            hlstats_Games.code = '$game_esc'
    ");

    if ($db->num_rows() < 1) {
        error("No such game '" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8') . "'.");
    }

    $row = $db->fetch_row();
    $gamename = ($row) ? (string)$row[0] : '';
    $db->free_result();

    $minkills = 1;
    if (isset($_GET['minkills'])) {
        $minkills = max(0, (int)$_GET['minkills']);
    }

    pageHeader
    (
        array ($gamename, 'Player Rankings'),
        array ($gamename => ($g_options['scripturl'] ?? 'hlstats.php') . "?game=$game_url", 'Player Rankings' => '')
    );

    $rank_type = 0;
    if (isset($_GET['rank_type'])) {
        $rank_type = (int)$_GET['rank_type'];
    }

// Autocomplete function below implemented by KingJ. Heavy modified to use HTML request instead of JSON.
?>

<div class="block">
    <?php printSectionTitle('Player Rankings'); ?>
    <div class="subblock">
        <div style="float:left;">
            <script type="text/javascript" src="<?php echo INCLUDE_PATH; ?>/js/Observer.js"></script>
            <script type="text/javascript" src="<?php echo INCLUDE_PATH; ?>/js/Autocompleter.js"></script>
            <script type="text/javascript" src="<?php echo INCLUDE_PATH; ?>/js/Autocompleter.Request.js"></script>
            <script type="text/javascript">
                document.addEvent('domready', function() {
                    new Autocompleter.Request.HTML('playersearch', 'autocomplete.php?game=<?php echo $game_url; ?>', {
                        'indicatorClass': 'autocompleter-loading'
                    });
                });
            </script>

            <form method="get" action="<?php echo $scripturl; ?>" style="margin:0px;padding:0px;">
                <input type="hidden" name="mode" value="search" />
                <input type="hidden" name="game" value="<?php echo htmlspecialchars($game, ENT_QUOTES, 'UTF-8'); ?>" />
                <input type="hidden" name="st" value="player" />
                <strong>&#8226;</strong> Find a player:
                <input type="text" name="q" size="20" maxlength="64" class="textbox" id="playersearch" />
                <input type="submit" value="Search" class="smallsubmit" />
            </form>
        </div>
        <div style="float:right;">
            <form method="get" action="<?php echo $scripturl; ?>" style="margin:0px;padding:0px;">
                <input type="hidden" name="mode" value="players" />
                <input type="hidden" name="game" value="<?php echo htmlspecialchars($game, ENT_QUOTES, 'UTF-8'); ?>" />
                <strong>&#8226;</strong> Ranking View
                <?php
                    $result = $db->query
                    ("
                        SELECT
                            hlstats_Players_History.eventTime
                        FROM
                            hlstats_Players_History
                        WHERE
                            hlstats_Players_History.game = '$game_esc'
                        GROUP BY
                            hlstats_Players_History.eventTime
                        ORDER BY
                            hlstats_Players_History.eventTime DESC
                        LIMIT
                            0,
                            50
                    ");
                    echo '<select name="rank_type"><option value="0"' . ($rank_type === 0 ? ' selected="selected"' : '') . '>Total Ranking</option>';
                    echo '<option value="-1"' . ($rank_type === -1 ? ' selected="selected"' : '') . '>Last Week</option>';
                    echo '<option value="-2"' . ($rank_type === -2 ? ' selected="selected"' : '') . '>Last Month</option>';
                    $i = 1;
                    $dates = array ();
                    while ($rowdata = $db->fetch_array($result))
                    {
                        $dates[] = $rowdata;
                        $formatted_date = htmlspecialchars((string)$rowdata['eventTime'], ENT_QUOTES, 'UTF-8');
                        $selected = ($rank_type === $i) ? ' selected="selected"' : '';
                        echo '<option value="' . $i . '"' . $selected . '>' . $formatted_date . '</option>';
                        $i++;
                    }
                    $db->free_result($result);
                    echo '</select>';
                ?>
                <input type="submit" value="View" class="smallsubmit" />
            </form>
        </div>
        <div style="clear:both;"></div><br /><br />
    </div>
    <?php
        if ($g_options['rankingtype']!='kills')
        {
            $table = new Table
            (
                array
                (
                    new TableColumn
                    (
                        'lastName',
                        'Player',
                        'width=26&flag=1&link=' . urlencode('mode=playerinfo&player=%k')
                    ),
                                        new TableColumn
                                        (
                                                'mmrank',
                                                'Rank',
                                                'width=4&type=elorank'
                                        ),
                    new TableColumn
                    (
                        'skill',
                        'Points',
                        'width=7&align=right&skill_change=1'
                    ),
                    new TableColumn
                    (
                        'activity',
                        'Activity',
                        'width=10&sort=no&type=bargraph'
                    ),
                    new TableColumn
                    (
                        'connection_time',
                        'Connection Time',
                        'width=10&align=right&type=timestamp'
                    ),
                    new TableColumn
                    (
                        'kills',
                        'Kills',
                        'width=7&align=right'
                    ),
                    new TableColumn
                    (
                        'deaths',
                        'Deaths',
                        'width=7&align=right'
                    ),
                    new TableColumn
                    (
                        'kpd',
                        'K:D',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'headshots',
                        'Headshots',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'hpk',
                        'HS:K',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'acc',
                        'Accuracy',
                        'width=6&align=right&append=' . urlencode('%')
                    )
                ),
                'playerId',
                $g_options['rankingtype'],
                'kpd',
                true
            );
        }
        else
        {
            $table = new Table
            (
                array
                (
                    new TableColumn
                    (
                        'lastName',
                        'Player',
                        'width=30&flag=1&link=' . urlencode('mode=playerinfo&player=%k')
                    ),
                    new TableColumn
                    (
                        'activity',
                        'Activity',
                        'width=10&sort=no&type=bargraph'
                        ),
                    new TableColumn
                    (
                        'kills',
                        'Kills',
                        'width=7&align=right'
                    ),
                    new TableColumn
                    (
                        'deaths',
                        'Deaths',
                        'width=7&align=right'
                    ),
                    new TableColumn
                    (
                        'kpd',
                        'K:D',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'headshots',
                        'Headshots',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'hpk',
                        'HS:K',
                        'width=6&align=right'
                    ),
                    new TableColumn
                    (
                        'acc',
                        'Accuracy',
                        'width=6&align=right&append=' . urlencode('%')
                    ),
                    new TableColumn
                    (
                        'skill',
                        'Points',
                        'width=7&align=right&skill_change=1'
                    ),
                    new TableColumn
                    (
                        'connection_time',
                        'Connection Time',
                        'width=10&align=right&type=timestamp'
                    )
                ),
            'playerId',
            $g_options['rankingtype'],
            'kpd',
            true
            );
        }
        if ($rank_type == 0)
        {
            $kpd_expr = '(hlstats_Players.kills / IF(hlstats_Players.deaths = 0, 1, hlstats_Players.deaths))';
            $order_sort  = ($table->sort === 'kpd')  ? $kpd_expr : $table->sort;
            $order_sort2 = ($table->sort2 === 'kpd') ? $kpd_expr : $table->sort2;

            $result = $db->query
            ("
                SELECT
                    SQL_CALC_FOUND_ROWS
                    hlstats_Players.playerId,
                    hlstats_Players.connection_time,
                                        unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) as lastName,
                    hlstats_Players.flag,
                    hlstats_Players.country,
                    hlstats_Players.skill,
                    hlstats_Players.mmrank,
                    hlstats_Players.kills,
                    hlstats_Players.deaths,
                    hlstats_Players.last_skill_change,
                    IFNULL(ROUND(hlstats_Players.kills / NULLIF(hlstats_Players.deaths, 0), 2), '-') AS kpd,
                    hlstats_Players.headshots,
                    IFNULL(ROUND(hlstats_Players.headshots / NULLIF(hlstats_Players.kills, 0), 2), '-') AS hpk,
                    IFNULL(ROUND((hlstats_Players.hits / NULLIF(hlstats_Players.shots, 0) * 100), 1), 0.0) AS acc,
                    activity
                FROM
                    hlstats_Players
                WHERE
                    hlstats_Players.game = '$game_esc'
                    AND hlstats_Players.hideranking = 0
                    AND hlstats_Players.kills >= $minkills
                ORDER BY
                    $order_sort $table->sortorder,
                    $order_sort2 $table->sortorder,
                    hlstats_Players.lastName ASC,
                    hlstats_Players.playerId ASC
                LIMIT
                    $table->startitem,
                    $table->numperpage
            ");

            $resultCount = $db->query("SELECT FOUND_ROWS()");
            // PHP 8 Fix: Replace list()
            $row = $db->fetch_row($resultCount);
            $db->free_result($resultCount);
            $numitems = ($row) ? (int)$row[0] : 0;
        }
        else
        {
            if ($rank_type === -1)
            {
                $maxEvent = mktime(23, 59, 59, (int)date("m"), (int)date("d"), (int)date("Y"));
                $minEvent = $maxEvent - (86400 * 7);
            }
            elseif ($rank_type === -2)
            {
                $maxEvent = mktime(23, 59, 59, (int)date("m"), (int)date("d"), (int)date("Y"));
                $minEvent = $maxEvent - (86400 * 30);
            }
            else
            {
                $targetIndex = $rank_type - 1;
                if ($targetIndex >= 0 && isset($dates[$targetIndex]['eventTime'])) {
                    $minEventParts = explode("-", (string)$dates[$targetIndex]['eventTime']);
                    if (count($minEventParts) === 3) {
                        $minEvent = mktime(0, 0, 0, (int)$minEventParts[1], (int)$minEventParts[2], (int)$minEventParts[0]);
                        $maxEvent = $minEvent + 86399;
                    } else {
                        $minEvent = 0;
                        $maxEvent = time();
                    }
                } else {
                    $minEvent = 0;
                    $maxEvent = time();
                }
            }

            $minDate = $db->escape(date('Y-m-d', (int)$minEvent));
            $maxDate = $db->escape(date('Y-m-d', (int)$maxEvent));

            $kpd_hist_expr = '(SUM(hlstats_Players_History.kills) / IF(SUM(hlstats_Players_History.deaths) = 0, 1, SUM(hlstats_Players_History.deaths)))';
            $order_sort  = ($table->sort === 'kpd')  ? $kpd_hist_expr : $table->sort;
            $order_sort2 = ($table->sort2 === 'kpd') ? $kpd_hist_expr : $table->sort2;

            $result = $db->query
            ("
                SELECT
                    SQL_CALC_FOUND_ROWS
                    hlstats_Players_History.playerId,
                    unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS lastName,
                    hlstats_Players.flag,
                    hlstats_Players.country,
                    hlstats_Players.mmrank,
                    SUM(hlstats_Players_History.connection_time) AS connection_time,
                    SUM(hlstats_Players_History.skill_change) AS skill,
                    SUM(hlstats_Players_History.skill_change) AS skill_change,
                    SUM(hlstats_Players_History.skill_change) AS last_skill_change,
                    SUM(hlstats_Players_History.kills) AS kills,
                    SUM(hlstats_Players_History.deaths) AS deaths,
                    IFNULL(ROUND(SUM(hlstats_Players_History.kills) / NULLIF(SUM(hlstats_Players_History.deaths), 0), 2), '-') AS kpd,
                    SUM(hlstats_Players_History.headshots) AS headshots,
                    IFNULL(ROUND(SUM(hlstats_Players_History.headshots) / NULLIF(SUM(hlstats_Players_History.kills), 0), 2), '-') AS hpk,
                    IFNULL(ROUND((SUM(hlstats_Players_History.hits) / NULLIF(SUM(hlstats_Players_History.shots), 0) * 100), 1), 0.0) AS acc,
                    activity
                FROM
                    hlstats_Players_History
                INNER JOIN
                    hlstats_Players
                ON
                    hlstats_Players_History.playerId = hlstats_Players.playerId
                WHERE
                    hlstats_Players_History.game = '$game_esc'
                    AND hlstats_Players.hideranking = 0
                    AND activity > 0
                    AND hlstats_Players_History.eventTime >= '$minDate'
                    AND hlstats_Players_History.eventTime <= '$maxDate'
                GROUP BY
                    hlstats_Players_History.playerId,
                    hlstats_Players.lastName,
                    hlstats_Players.flag,
                    hlstats_Players.country,
                    hlstats_Players.mmrank,
                    hlstats_Players.activity
                HAVING
                    SUM(hlstats_Players_History.kills) >= $minkills
                ORDER BY
                    $order_sort $table->sortorder,
                    $order_sort2 $table->sortorder,
                    hlstats_Players.lastName ASC,
                    hlstats_Players_History.playerId ASC
                LIMIT
                    $table->startitem,
                    $table->numperpage
            ");
            $resultCount = $db->query("SELECT FOUND_ROWS()");
            $row = $db->fetch_row($resultCount);
            $db->free_result($resultCount);
            $numitems = ($row) ? (int)$row[0] : 0;
        }
        $table->draw($result, $numitems, 95);
        if ($result) {
            $db->free_result($result);
        }
    ?><br /><br />
    <div class="subblock">
        <div style="float:left;">
            <form method="get" action="<?php echo $scripturl; ?>">
                <?php
                    foreach ($_GET as $k => $v) {
                        if (is_array($v)) {
                            continue;
                        }
                        $k = (string)$k;
                        $v = (string)$v;

                        if ($k !== 'minkills') {
                            echo "<input type=\"hidden\" name=\"" . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . "\" value=\"" . htmlspecialchars($v, ENT_QUOTES, 'UTF-8') . "\" />\n";
                        }
                    }
                ?>
                <strong>&#8226;</strong> Only show players with
                    <input type="text" name="minkills" size="6" maxlength="6" value="<?php echo (int)$minkills; ?>" class="textbox" /> or more kills.
                    <input type="submit" value="Apply" class="smallsubmit" />
            </form>
        </div>
        <div style="float:right;">
            Go to: <a href="<?php echo $scripturl . '?mode=clans&amp;game=' . $game_url; ?>">Clan Rankings</a>
        </div>
        <div style="clear:both;"></div>
    </div>
</div>