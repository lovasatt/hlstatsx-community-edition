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

    global $db, $game, $realgame, $g_options;

     // Daily Awards - WeaponImages und auch als Icondarstellung

    // Security: Escape game variable
    $game = isset($game) ? (string)$game : '';
    $game_esc = $db->escape($game);
    $game_url = urlencode($game);
    $realgame = isset($realgame) ? (string)$realgame : '';

    $resultAwards = $db->query("
        SELECT
            hlstats_Awards.awardId,
            hlstats_Awards.awardType,
            hlstats_Awards.code,
            hlstats_Awards.name,
            hlstats_Awards.verb,
            hlstats_Awards.d_winner_id,
            hlstats_Awards.d_winner_count,
            unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS d_winner_name,
            hlstats_Players.flag AS flag,
            hlstats_Players.country AS country
        FROM
            hlstats_Awards
        LEFT JOIN hlstats_Players ON
            (hlstats_Players.playerId = hlstats_Awards.d_winner_id AND hlstats_Players.game = hlstats_Awards.game)
        WHERE
            hlstats_Awards.game = '$game_esc'
        ORDER BY
            hlstats_Awards.name
    ");

    $res_numdays = $db->query("
        SELECT
            IFNULL(value, 1)
        FROM
            hlstats_Options
        WHERE
            keyname='awards_numdays'
    ");

    if ($db->num_rows($res_numdays) == 1) {
        // PHP 8 Fix: Replace list()
        $row = $db->fetch_row($res_numdays);
        $awards_numdays = ($row) ? (int)$row[0] : 1;
    } else {
        $awards_numdays = 1;
    }
    $db->free_result($res_numdays);

    $res_date = $db->query("
        SELECT
            DATE_FORMAT(value, '%W %e %b'),
            DATE_FORMAT( DATE_SUB( value, INTERVAL " . (int)$awards_numdays . " DAY ) , '%W %e %b' )
        FROM
            hlstats_Options
        WHERE
            keyname='awards_d_date'
    ");

    // PHP 8 Fix: Replace list()
    $row = $db->fetch_row($res_date);
    $awards_d_date = ($row) ? (string)$row[0] : '';
    $awards_s_date = ($row) ? (string)$row[1] : '';
    $db->free_result($res_date);

?>
<div class="block">
    <?php printSectionTitle((($awards_numdays == 1) ? 'Daily' : $awards_numdays . ' Day') . " Awards ($awards_d_date)"); ?>
    <div class="subblock">
        <table class="data-table">

<?php
    // draw the daily award info table (5 columns)
    $i = 0;
    $cols = isset($g_options['awarddailycols']) ? (int)$g_options['awarddailycols'] : 5;
    if ($cols < 1 || $cols > 10)
    {
        $cols = 5;
    }
    $colwidth = round(100 / $cols);

    if (!$resultAwards || $db->num_rows($resultAwards) == 0)
    {
        echo '<tr class="bg1"><td colspan="' . $cols . '" class="fSmall" style="text-align:center;padding:15px;">No daily awards configured or achieved for this game yet.</td></tr>';
    }

    while ($r = $db->fetch_array($resultAwards))
    {
        if ($i == $cols)
        {
            echo '</tr>';
            $i = 0;
        }
        if ($i == 0)
        {
            echo '<tr class="bg1">';
        }

        // PHP 8 Fix: Cast to string for strtolower
        $img_name = strtolower((string)($r['awardType'] ?? '') . '_' . (string)($r['code'] ?? ''));

        if ($image = getImage("/games/$game/dawards/" . $img_name))
        {
            $img = $image['url'];
        }
        elseif ($realgame && $image = getImage("/games/$realgame/dawards/" . $img_name))
        {
            $img = $image['url'];
        }
        else
        {
            $img = IMAGE_PATH . '/award.png';
        }

        $award_id = (int)$r['awardId'];
        $weapon = '<a href="hlstats.php?mode=dailyawardinfo&amp;award=' . $award_id . '&amp;game=' . $game_url . '"><img src="' . htmlspecialchars($img, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars((string)($r['code'] ?? ''), ENT_QUOTES, 'UTF-8') . '" /></a>';

        if ((int)($r['d_winner_id'] ?? 0) > 0) {
            $countrydata = (int)($g_options['countrydata'] ?? 0);
            if ($countrydata === 1) {
                $flag_code = !empty($r['flag']) ? (string)$r['flag'] : '0';
                $country = htmlspecialchars((string)($r['country'] ?? 'Unknown Country'), ENT_QUOTES, 'UTF-8');
                $imagestring = '<img src="' . getFlag($flag_code) . '" alt="' . $country . '" title="' . $country . '" />&nbsp;&nbsp;';
            } else {
                $imagestring = '';
            }
            $d_winner_id = (int)$r['d_winner_id'];
            $winner_name_safe = htmlspecialchars((string)($r['d_winner_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $winnerstring = '<strong>' . $winner_name_safe . '</strong>';
            $achvd = "{$imagestring} <a href=\"hlstats.php?mode=playerinfo&amp;player={$d_winner_id}&amp;game={$game_url}\">{$winnerstring}</a>";
            $wincount = number_format((int)($r['d_winner_count'] ?? 0));
        } else {
            $achvd = "<em>No Award Winner</em>";
            $wincount = "0";
        }

        echo "<td style=\"text-align:center;vertical-align:top;width:$colwidth%;\">
            <strong>" . htmlspecialchars((string)($r['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</strong><br /><br />'
            ."$weapon<br /><br />"
            ."$achvd<br />"
            .'<span class="fSmall">' . $wincount . ' ' . htmlspecialchars((string)($r['verb'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>
            </td>';
        $i++;
    }
    if ($i != 0)
    {
        for (; $i < $cols; $i++)
        {
            echo '<td class="bg1">&nbsp;</td>';
        }
        echo '</tr>';
    }
    $db->free_result($resultAwards);

?>
        </table>
    </div>
</div>