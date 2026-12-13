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

    // Player Details

    // PHP 8 Fix: Null coalescing and type casting
    $player_in = $_GET['player'] ?? 0;
    $player = valid_request((int)$player_in, true);

    $uniqueid_in = $_GET['uniqueid'] ?? '';
    $uniqueid = valid_request((string)$uniqueid_in, false);

    $game_in = $_GET['game'] ?? '';
    $game = valid_request((string)$game_in, false);

    // Security: Escape variables
    $uniqueid_esc = $db->escape($uniqueid);
    $game_esc = $db->escape($game);

    if (!$player && $uniqueid) {
        if (!$game) {
            $redirect_url = ($g_options['scripturl'] ?? 'hlstats.php') . "?mode=search&st=uniqueid&q=" . urlencode($uniqueid);
            header("Location: $redirect_url");
            exit;
        }

        $uniqueid = preg_replace('/^STEAM_\d+?\:/i','',$uniqueid);
        $uniqueid_esc = $db->escape($uniqueid);

        $db->query("
            SELECT
                playerId
            FROM
                hlstats_PlayerUniqueIds
            WHERE
                uniqueId='$uniqueid_esc'
                AND game='$game_esc'
        ");

        if ($db->num_rows() > 1) {
            $redirect_url = ($g_options['scripturl'] ?? 'hlstats.php') . "?mode=search&st=uniqueid&q=" . urlencode($uniqueid) . "&game=" . urlencode($game);
            header("Location: $redirect_url");
            exit;
        } elseif ($db->num_rows() < 1) {
            error("No players found matching uniqueId '$uniqueid'");
        } else {
            // PHP 8 Fix: Replace list()
            $row = $db->fetch_row();
            $player = (int)($row[0] ?? 0);
            $db->free_result();
        }
    } elseif (!$player) {
        error('No player ID specified.');
    }

    $db->query("
        SELECT
            hlstats_Players.playerId,
            hlstats_Players.connection_time,
            unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS lastName,
            hlstats_Players.country,
            hlstats_Players.flag,
            hlstats_Players.clan,
            hlstats_Players.fullName,
            hlstats_Players.email,
            hlstats_Players.homepage,
            hlstats_Players.icq,
            hlstats_Players.game,
            hlstats_Players.skill,
            hlstats_Players.kills,
            hlstats_Players.deaths,
            IFNULL(ROUND(kills/NULLIF(deaths, 0), 2), '-') AS kpd,
            hlstats_Players.suicides,
            hlstats_Players.headshots,
            IFNULL(ROUND(headshots/NULLIF(kills, 0), 2), '-') AS hpk,
            hlstats_Players.shots,
            hlstats_Players.hits,
            hlstats_Players.teamkills,
            hlstats_Players.kill_streak,
            hlstats_Players.death_streak,
            IFNULL(ROUND((hits / NULLIF(shots, 0) * 100), 1), 0.0) AS acc,
            hlstats_Clans.name AS clan_name,
            activity
        FROM
            hlstats_Players
        LEFT JOIN hlstats_Clans ON
            hlstats_Clans.clanId = hlstats_Players.clan
        WHERE
            playerId='$player'
    ");

    if ($db->num_rows() != 1) {
        error("No such player '$player'.");
    }

    $playerdata = $db->fetch_array();
    $db->free_result();

    // Multi-byte safe string truncation and UTF-8 escaping
    $raw_name = (string)($playerdata['lastName'] ?? '');

    if (mb_strlen($raw_name, 'UTF-8') > 10) {
        $pl_shortname = mb_substr($raw_name, 0, 8, 'UTF-8') . '...';
    } else {
        $pl_shortname = $raw_name;
    }

    $pl_name = htmlspecialchars($raw_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $pl_shortname = htmlspecialchars($pl_shortname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $pl_urlname = urlencode((string)($playerdata['lastName'] ?? ''));

    $game = (string)($playerdata['game'] ?? $game ?? '');
    $game_esc = $db->escape($game);

    $db->query("SELECT name FROM hlstats_Games WHERE code='$game_esc'");

    if ($db->num_rows() != 1) {
        $gamename = ucfirst($game);
        $db->free_result();
    } else {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row();
        $gamename = ($row) ? (string)$row[0] : '';
        $db->free_result();
    }

?>
    <table class="data-table">
        <tr class="data-table-head">
            <td colspan="3" class="fSmall">Statistics Summary</td>
        </tr>
        <tr class="bg1">
            <td class="fSmall">Name:</td>
            <td colspan="2" class="fSmall"><?php
                if (($g_options['countrydata'] ?? 1) == 1) {
                    $country = strtolower((string)($playerdata['country'] ?? 'unknown'));
                    echo '<img src="' . getFlag($playerdata['flag']) . '" alt="' . htmlspecialchars($country, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($country, ENT_QUOTES, 'UTF-8') . '">&nbsp;';
                }
                echo '<strong>' . htmlspecialchars((string)($playerdata['lastName'] ?? ''), ENT_QUOTES, 'UTF-8') . '</strong>';
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Member of Clan:</td>
            <td colspan="2" class="fSmall"><?php
                if (!empty($playerdata['clan'])) {
                    echo '&nbsp;<a href="' . ($g_options['scripturl'] ?? 'hlstats.php')
                    . '?mode=claninfo&amp;clan=' . (int)$playerdata['clan']
                    . '">'
                    . htmlspecialchars((string)($playerdata['clan_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</a>';
                } else
                    echo '(None)';
            ?></td>
        </tr>
        <tr class="bg1">
            <td style="width:45%;" class="fSmall">Rank:</td>
            <td colspan="2" style="width:55%;" class="fSmall"><?php
                if ((float)($playerdata['activity'] ?? 0) > 0) {
                    $rank = get_player_rank($playerdata);
                } else {
                    $rank = 'Not active';
                }

                if (is_numeric($rank))
                    echo '<strong>' . number_format((float)$rank) . '</strong>';
                else
                    echo '<strong>' . htmlspecialchars((string)$rank, ENT_QUOTES, 'UTF-8') . '</strong>';
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Points:</td>
            <td colspan="2" class="fSmall"><?php
                echo '<strong>' . number_format((int)($playerdata['skill'] ?? 0)) . '</strong>';
            ?></td>
        </tr>
        <tr class="bg1">
            <td style="width:45%;" class="fSmall">Activity:*</td>
            <td style="width:45%;" class="fSmall">
                <meter min="0" max="100" low="25" high="50" optimum="75"
                value="<?php echo (float)($playerdata['activity'] ?? 0) ?>"></meter>
            </td>
            <td style="width:10%;" class="fSmall"><?php
                echo htmlspecialchars((string)($playerdata['activity'] ?? '0'), ENT_QUOTES, 'UTF-8') . '%';
            ?></td>
        </tr>
        <tr class="bg2">
            <td style="width:45%;" class="fSmall">Kills:</td>
            <td colspan="2" style="width:55%;" class="fSmall"><?php
                echo number_format((int)($playerdata['kills'] ?? 0));
                $db->query("
                    SELECT
                        COUNT(*)
                    FROM
                        hlstats_Events_Frags
                    LEFT JOIN hlstats_Servers ON
                        hlstats_Servers.serverId=hlstats_Events_Frags.serverId
                    WHERE
                        hlstats_Servers.game='$game_esc' AND killerId='$player'
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $realkills = ($row) ? (int)$row[0] : 0;
                $db->free_result();
                echo ' (' . number_format($realkills) . ')';
            ?></td>
        </tr>
        <tr class="bg1">
            <td class="fSmall">Deaths:</td>
            <td colspan="2" class="fSmall"><?php
                echo number_format((int)($playerdata['deaths'] ?? 0));
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Suicides:</td>
            <td colspan="2" class="fSmall"><?php
                echo number_format((int)($playerdata['suicides'] ?? 0));
            ?></td>
        </tr>
        <tr class="bg1">
            <td class="fSmall">Kills per Death:</td>
            <td colspan="2" class="fSmall"><?php
                $db->query("
                        SELECT
                            IFNULL(ROUND(SUM(killerId='$player')/NULLIF(SUM(victimId='$player'), 0), 2), '-') AS kpd
                        FROM
                            hlstats_Events_Frags,
                            hlstats_Servers
                        WHERE
                            hlstats_Servers.serverId=hlstats_Events_Frags.serverId
                            AND (hlstats_Events_Frags.killerId='$player' OR hlstats_Events_Frags.victimId='$player')
                            AND hlstats_Servers.game='$game_esc'
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $realkpd = ($row) ? (string)$row[0] : '-';
                $db->free_result();
                echo htmlspecialchars((string)($playerdata['kpd'] ?? '-'), ENT_QUOTES, 'UTF-8');
                echo ' (' . htmlspecialchars($realkpd, ENT_QUOTES, 'UTF-8') . ')';
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Headshots:</td>
            <td colspan="2" class="fSmall"><?php
                $db->query("
                    SELECT
                        COUNT(*)
                    FROM
                        hlstats_Events_Frags
                    LEFT JOIN hlstats_Servers ON
                        hlstats_Servers.serverId=hlstats_Events_Frags.serverId
                    WHERE
                        hlstats_Servers.game='$game_esc' AND killerId='$player'
                        AND headshot=1
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $realheadshots = ($row) ? (int)$row[0] : 0;
                $db->free_result();

                if (($playerdata['headshots'] ?? 0) == 0)
                    echo number_format($realheadshots);
                else
                    echo number_format((int)$playerdata['headshots']);
                echo ' (' . number_format($realheadshots) . ')';
            ?></td>
        </tr>
        <tr class="bg1">
            <td class="fSmall">Headshots per Kill:</td>
            <td colspan="2" class="fSmall"><?php
                $db->query("
                        SELECT
                            IFNULL(ROUND(SUM(headshot=1)/NULLIF(COUNT(*), 0), 2), '-') AS hpk
                        FROM
                            hlstats_Events_Frags
                        LEFT JOIN hlstats_Servers ON
                            hlstats_Servers.serverId=hlstats_Events_Frags.serverId
                        WHERE
                            hlstats_Servers.game='$game_esc' AND killerId='$player'
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $realhpk = ($row) ? (string)$row[0] : '-';
                $db->free_result();
                echo htmlspecialchars((string)($playerdata['hpk'] ?? '-'), ENT_QUOTES, 'UTF-8');
                echo ' (' . htmlspecialchars($realhpk, ENT_QUOTES, 'UTF-8') . ')';
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Weapon Accuracy:</td>
            <td colspan="2" class="fSmall"><?php
                $db->query("
                    SELECT
                        IFNULL(ROUND((SUM(hlstats_Events_Statsme.hits) / SUM(hlstats_Events_Statsme.shots) * 100), 1), 0.0) AS accuracy,
                        SUM(hlstats_Events_Statsme.shots) as shots,
                        SUM(hlstats_Events_Statsme.hits) as hits
                    FROM
                        hlstats_Events_Statsme
                    LEFT JOIN hlstats_Servers ON
                        hlstats_Servers.serverId=hlstats_Events_Statsme.serverId
                    WHERE
                        hlstats_Servers.game='$game_esc' AND playerId='$player'
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $playerdata['accuracy'] = ($row) ? (string)$row[0] : '0.0';
                $db->free_result();

                echo htmlspecialchars((string)($playerdata['acc'] ?? '0'), ENT_QUOTES, 'UTF-8') . '%';
                echo ' (' . htmlspecialchars($playerdata['accuracy'], ENT_QUOTES, 'UTF-8') . '%)';
            ?></td>
        </tr>
        <tr class="bg1">
            <td style="width:45%;" class="fSmall">Teammate Kills:</td>
            <td colspan="2" style="width:55%;" class="fSmall"><?php
                echo number_format((int)($playerdata['teamkills'] ?? 0));
                $db->query("
                    SELECT
                        COUNT(*)
                    FROM
                        hlstats_Events_Teamkills
                    LEFT JOIN hlstats_Servers ON
                        hlstats_Servers.serverId=hlstats_Events_Teamkills.serverId
                    WHERE
                        hlstats_Servers.game='$game_esc' AND killerId='$player'
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row();
                $realteamkills = ($row) ? (int)$row[0] : 0;
                $db->free_result();
                echo ' (' . number_format($realteamkills) . ')';
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Longest Kill Streak:</td>
            <td colspan="2" class="fSmall"><?php
                echo number_format((int)($playerdata['kill_streak'] ?? 0));
            ?></td>
        </tr>
        <tr class="bg1">
            <td class="fSmall">Longest Death Streak:</td>
            <td colspan="2" class="fSmall"><?php
                echo number_format((int)($playerdata['death_streak'] ?? 0));
            ?></td>
        </tr>
        <tr class="bg2">
            <td class="fSmall">Total Connection Time:</td>
            <td colspan="2" class="fSmall"><?php
                echo timestamp_to_str((int)($playerdata['connection_time'] ?? 0));
            ?></td>
        </tr>
    </table>