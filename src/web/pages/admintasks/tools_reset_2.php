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

    global $db, $auth, $task;

    // Only full administrators (Level 100) are permitted to clean up statistics
    if (($auth->userdata["acclevel"] ?? 0) < 100) {
        die ("Access denied!");
    }
?>

&nbsp;&nbsp;&nbsp;&nbsp;<img src="<?php echo IMAGE_PATH; ?>/downarrow.gif" width="9" height="6" class="imageformat" alt="" /><b>&nbsp;<?php echo htmlspecialchars($task->title ?? '', ENT_QUOTES, 'UTF-8'); ?></b><br /><br />

<?php
    if (isset($_POST['confirm'])) {
        @set_time_limit(300);
        @ignore_user_abort(true);

        echo "<ul>\n";

        $dbt = "Deleting all inactive Players";
        echo "<li>$dbt ... ";
        // PHP 8 Fix: Use time() instead of date("U")
        $minTimestamp = time() - (3600*24*30);
        $SQL = "DELETE FROM hlstats_Players WHERE last_event<$minTimestamp;";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting Clans without Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_Clans USING hlstats_Clans LEFT JOIN hlstats_Players ON (clan=clanId) WHERE isnull(clan);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting Names from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_PlayerNames USING hlstats_PlayerNames LEFT JOIN hlstats_Players ON (hlstats_PlayerNames.playerId=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting SteamIDs from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_PlayerUniqueIds USING hlstats_PlayerUniqueIds LEFT JOIN hlstats_Players ON (hlstats_PlayerUniqueIds.playerId=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting Awards from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_Players_Awards USING hlstats_Players_Awards LEFT JOIN hlstats_Players ON (hlstats_Players_Awards.playerId=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting Ribbons from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_Players_Ribbons USING hlstats_Players_Ribbons LEFT JOIN hlstats_Players ON (hlstats_Players_Ribbons.playerId=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting History from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_Players_History USING hlstats_Players_History LEFT JOIN hlstats_Players ON (hlstats_Players_History.playerId=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        $dbt = "Deleting Livestats from inactive Players";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_Livestats USING hlstats_Livestats LEFT JOIN hlstats_Players ON (hlstats_Livestats.player_id=hlstats_Players.playerId) WHERE isnull(hlstats_Players.playerId);";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";

        // Delete steam cache entries older than 30 days for inactive players
        if (!empty($g_options['steamcache_installed'])) {
            $dbt = "Deleting Steam Cache older than 30 days";
        echo "<li>$dbt ... ";
        $SQL = "DELETE FROM hlstats_SteamCache WHERE updated < $minTimestamp;";
        if ($db->query($SQL)) echo "OK</li>\n"; else echo "ERROR</li>\n";
        }

        echo "</ul>\n";

        echo "Done.<br /><br />";
    }
    else
    {
?>

<form method="post">
<table width="60%" border="0" cellspacing="0" cellpadding="0" class="border" style="margin:15px auto;">

<tr>
    <td>
        <table width="100%" border="0" cellspacing="1" cellpadding="10">

        <tr class="bg1">
            <td class="fNormal">

Are you sure you want to clean up all statistics? All inactive players, clans and events will be deleted from the database. (All other admin settings will be retained.)<br /><br />

<b>Note</b> You should kill <b>hlstats.pl</b> before resetting the stats. You can restart it after they are reset.<br /><br />

<input type="hidden" name="confirm" value="1" />
<div style="text-align:center;margin-top:15px;"><input type="submit" value="  Reset Stats  " class="submit" /></div>
</td>
        </tr>

        </table></td>
</tr>

</table>
</form>
<?php
    }
?>