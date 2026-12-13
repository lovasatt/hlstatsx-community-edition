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

/**
 * @var DB_mysql $db
 * @var array<string, mixed> $g_options
 * @var array<string, mixed> $playerdata
 */
    if (!defined('IN_HLSTATS')) {
        die('Do not access this file directly.');
    }
    global $db, $game, $g_options, $player, $playerdata;
    $player = (int)($player ?? 0);
    $game = isset($game) ? (string)$game : '';
    $game_esc = $db->escape($game);
    $realgame = getRealGame($game);

    // PHP 8.2+ compatibility: initialize optional statistics if not defined in parent scope
    $realheadshots = isset($realheadshots) ? (int)$realheadshots : 0;
    $realkills     = isset($realkills) ? (int)$realkills : 0;
    $realdeaths    = isset($realdeaths) ? (int)$realdeaths : 0;
    $realteamkills = isset($realteamkills) ? (int)$realteamkills : 0;
?>

    <?php printSectionTitle('Player Information'); ?>
    <div class="subblock">
        <div style="float:left;vertical-align:top;width:48.5%;">
            <table class="data-table">
            <tr class="data-table-head">
                    <td style="vertical-align:top;">Player Profile<br /></td>
                    <td style="text-align:center; vertical-align:middle;" rowspan="7" id="player_avatar">
                        <?php
                            $db->query("
                                SELECT
                                    hlstats_PlayerUniqueIds.uniqueId,
                                    CASE
                                        WHEN hlstats_PlayerUniqueIds.uniqueId LIKE '7656119%'
                                            THEN hlstats_PlayerUniqueIds.uniqueId
                                        WHEN hlstats_PlayerUniqueIds.uniqueId LIKE '%U:1:%'
                                            THEN CAST('76561197960265728' AS unsigned) + CAST(REPLACE(REPLACE(SUBSTRING_INDEX(hlstats_PlayerUniqueIds.uniqueId, ':', -1), ']', ''), '[', '') AS unsigned)
                                        WHEN LEFT(hlstats_PlayerUniqueIds.uniqueId, 6) = 'STEAM_'
                                            THEN CAST('76561197960265728' AS unsigned) + CAST(SUBSTRING_INDEX(hlstats_PlayerUniqueIds.uniqueId, ':', -1) AS unsigned) * 2 + CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(hlstats_PlayerUniqueIds.uniqueId, ':', 2), ':', -1) AS unsigned)
                                        WHEN hlstats_PlayerUniqueIds.uniqueId LIKE '%:%' AND hlstats_PlayerUniqueIds.uniqueId NOT LIKE '-%'
                                            THEN CAST(LEFT(hlstats_PlayerUniqueIds.uniqueId, 1) AS unsigned) + CAST('76561197960265728' AS unsigned) + CAST(MID(hlstats_PlayerUniqueIds.uniqueId, 3, 10) * 2 AS unsigned)
                                        ELSE '76561197960265728'
                                    END AS communityId
                                FROM
                                    hlstats_PlayerUniqueIds
                                WHERE
                                    hlstats_PlayerUniqueIds.playerId = '$player'
                                LIMIT 1
                            ");

                            $row = $db->fetch_row();
                            $uqid = ($row) ? trim((string)$row[0]) : '';
                            $coid = ($row) ? trim((string)$row[1]) : '';
                            $db->free_result();

                            $status = 'Unknown';
                            $avatar_full = IMAGE_PATH . "/unknown.jpg";

                            // Strict bot and non-human identifier filter
                            $is_game_bot = (bool)preg_match('/^(BOT|STEAM_ID_LAN|STEAM_ID_PENDING|UNKNOWN)/i', $uqid)
                                || ($coid === '76561197960265728')
                                || !preg_match('/^7656119[0-9]{10}$/', $coid);

                            if ($is_game_bot) {
                                $status = 'Bot';
                            }

                            $is_avatar_blocked = !empty($playerdata['blockavatar']);

                            if (!$is_game_bot && !$is_avatar_blocked) {
                                $now = time();
                                $coid_esc = $db->escape($coid);
                                $p_cached = false;

                                // Backward compatibility: ensure table exists once, flag stored in hlstats_Options
                                if (empty($g_options['steamcache_installed'])) {
                                    $chk = $db->query("SHOW TABLES LIKE 'hlstats_SteamCache'");
                                    if ($chk && $db->num_rows($chk) == 0) {
                                        $db->query("
                                            CREATE TABLE IF NOT EXISTS `hlstats_SteamCache` (
                                                `communityId` varchar(32) NOT NULL DEFAULT '',
                                                `status` varchar(64) NOT NULL DEFAULT 'Unknown',
                                                `avatar` varchar(255) NOT NULL DEFAULT '',
                                                `updated` int(10) unsigned NOT NULL DEFAULT 0,
                                                PRIMARY KEY (`communityId`),
                                                KEY `idx_updated` (`updated`)
                                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
                                        ");
                                    }
                                    if ($chk) {
                                        $db->free_result($chk);
                                    }
                                    // opttype = 2: internal system option loaded by getOptions() into $g_options
                                    $db->query("INSERT INTO `hlstats_Options` (`keyname`, `value`, `opttype`)
                                                VALUES ('steamcache_installed', '1', 2)
                                                ON DUPLICATE KEY UPDATE `value` = '1'");
                                    $g_options['steamcache_installed'] = '1';
                                }

                                // Fetch record from cache
                                $res = $db->query("SELECT `status`, `avatar`, `updated` FROM `hlstats_SteamCache` WHERE `communityId` = '$coid_esc' LIMIT 1");
                                if ($res && ($row = $db->fetch_array($res))) {
                                    if (!empty($row['status'])) {
                                        $status = (string)$row['status'];
                                    }
                                    if (!empty($row['avatar']) && preg_match('/^https:\/\//i', (string)$row['avatar'])) {
                                        $avatar_full = (string)$row['avatar'];
                                    }
                                    // 15-minute validity window
                                    if (($now - (int)$row['updated']) < 900) {
                                        $p_cached = true;
                                    }
                                }
                                if ($res) { $db->free_result($res); }

                                // Ignore search engine indexers and crawlers
                                $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
                                $is_bot = ($ua === '') || (bool)preg_match('/bot|crawl|slurp|spider|mediapartners|semrush|ahrefs/i', $ua);

                                // Check persistent circuit breaker cooldown
                                $cooldown_until = 0;
                                $c_res = $db->query("SELECT `value` FROM `hlstats_Options` WHERE `keyname` = 'steam_api_cooldown' LIMIT 1");
                                if ($c_res && ($c_row = $db->fetch_row($c_res))) {
                                    $cooldown_until = (int)$c_row[0];
                                }
                                if ($c_res) { $db->free_result($c_res); }
                                $is_valve_available = ($now >= $cooldown_until);

                                if (!$p_cached && !$is_bot && $is_valve_available && function_exists('curl_init')) {
                                    // Outbound HTTPS request with strict TLS certificate verification
                                    $curl = curl_init();
                                    if ($curl !== false) {
                                        $curl_opts = [
                                            CURLOPT_URL => "https://steamcommunity.com/profiles/" . $coid . "?xml=1",
                                            CURLOPT_RETURNTRANSFER => true,
                                            CURLOPT_ENCODING => "",
                                            CURLOPT_USERAGENT => "Mozilla/5.0 (compatible; HLstatsX-SteamEngine/2.0)",
                                            CURLOPT_CONNECTTIMEOUT => 2,
                                            CURLOPT_TIMEOUT => 3,
                                            CURLOPT_FOLLOWLOCATION => false,
                                            CURLOPT_SSL_VERIFYPEER => true,
                                            CURLOPT_SSL_VERIFYHOST => 2,
                                            CURLOPT_PROTOCOLS_STR => 'https'
                                        ];

                                        curl_setopt_array($curl, $curl_opts);

                                        $xml = curl_exec($curl);
                                        $http_code = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
                                        $curl = null;
                                    } else {
                                        $xml = false;
                                        $http_code = 0;
                                    }

                                    // If Steam fails, activate cooldown and cache failure to prevent repeated page lag
                                    if ($http_code >= 500 || $http_code === 429 || $http_code === 0 || $xml === false) {
                                        $pause = $now + 180;
                                        $db->query("INSERT INTO `hlstats_Options` (`keyname`, `value`, `opttype`) VALUES ('steam_api_cooldown', '$pause', 0) ON DUPLICATE KEY UPDATE `value` = '$pause'");

                                        // Negative caching: mark player as updated to prevent repeated 2s timeouts for 15 minutes
                                        $db->query("
                                            INSERT INTO `hlstats_SteamCache` (`communityId`, `status`, `avatar`, `updated`)
                                            VALUES ('$coid_esc', 'Unknown', '', $now)
                                            ON DUPLICATE KEY UPDATE `updated` = $now
                                        ");
                                    } elseif ($http_code === 200 && is_string($xml) && $xml !== '') {
                                        // XXE Protection: disable external entities and inline DTD expansions
                                        $xmlDoc = (stripos($xml, '<!DOCTYPE') === false && stripos($xml, '<!ENTITY') === false)
                                            ? @simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
                                            : false;
                                        if ($xmlDoc) {
                                            if (isset($xmlDoc->onlineState)) {
                                                $state = trim((string)$xmlDoc->onlineState);
                                                if ($state !== '') {
                                                    $status = ucwords($state);
                                                }
                                            }
                                            if (!empty($xmlDoc->avatarFull)) {
                                                $raw_avatar = trim((string)$xmlDoc->avatarFull);
                                                // Validate URL and enforce trusted Steam CDN hostnames
                                                if (filter_var($raw_avatar, FILTER_VALIDATE_URL) && preg_match('/^https:\/\/[a-z0-9\.\-_]*\.(steamstatic\.com|steampowered\.com|steamcommunity\.com)\//i', $raw_avatar)) {
                                                    $avatar_full = $raw_avatar;
                                                }
                                            }

                                            // Atomically insert or update valid profile data
                                            $status_esc = $db->escape($status);
                                            $avatar_esc = $db->escape($avatar_full);
                                            $db->query("
                                                INSERT INTO `hlstats_SteamCache` (`communityId`, `status`, `avatar`, `updated`)
                                                VALUES ('$coid_esc', '$status_esc', '$avatar_esc', $now)
                                                ON DUPLICATE KEY UPDATE `status` = '$status_esc', `avatar` = '$avatar_esc', `updated` = $now
                                            ");
                                        }
                                    }
                                }

                                // Opportunistic cleanup: delete profiles inactive for over 30 days (1% chance)
                                if (!$is_bot && mt_rand(1, 100) === 1) {
                                    $expire_cutoff = $now - 2592000;
                                    $db->query("DELETE FROM `hlstats_SteamCache` WHERE `updated` < $expire_cutoff ORDER BY `updated` ASC LIMIT 200");
                                }
                            }

                            echo '<img src="' . htmlspecialchars((string)$avatar_full, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8') . '" style="height:158px;width:158px;" alt="Steam Community Avatar" />';
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>
                        <?php
                            echo '<img src="'.getFlag($playerdata['flag']).'" alt="'.htmlspecialchars((string)$playerdata['country'], ENT_QUOTES, 'UTF-8').'" title="'.htmlspecialchars((string)$playerdata['country'], ENT_QUOTES, 'UTF-8').'" />&nbsp;';
                            echo '<strong>' . htmlspecialchars((string)$playerdata['lastName'], ENT_QUOTES, 'UTF-8') . ' </strong>';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>
                        <?php
                            if ($playerdata['country'])
                            {
                                echo 'Location: ';
                                if ($playerdata['city']) {
                                    echo htmlspecialchars((string)$playerdata['city'], ENT_QUOTES, 'UTF-8') . ', ';
                                }
                                echo '<a href="'.htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8').'?mode=countryclansinfo&amp;flag='.htmlspecialchars((string)$playerdata['flag'], ENT_QUOTES, 'UTF-8').'&amp;game=' . htmlspecialchars($game, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string)$playerdata['country'], ENT_QUOTES, 'UTF-8') . '</a>';
                            }
                            else
                            {
                                echo 'Location: (Unknown)';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>
                        <?php
                            if (!$is_game_bot && $coid !== '76561197960265728') {
                                $prefix = (($g_options['Mode'] ?? '') === 'Normal' && !preg_match('/^STEAM_/i', $uqid)) ? 'STEAM_0:' : '';
                                echo "Steam: <a href=\"https://steamcommunity.com/profiles/" . htmlspecialchars((string)$coid, ENT_QUOTES, 'UTF-8') . "\" target=\"_blank\" rel=\"noopener noreferrer\">" . htmlspecialchars($prefix . $uqid, ENT_QUOTES, 'UTF-8') . "</a>";
                            } else {
                                echo "Steam: <em>" . htmlspecialchars((string)$uqid, ENT_QUOTES, 'UTF-8') . " (Bot / Non-Steam)</em>";
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>Status: <strong><?php echo htmlspecialchars((string)$status, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                </tr>
                <tr class="bg2">
                    <td>
                        <?php if (!$is_game_bot): ?>
                            <a href="steam://friends/add/<?php echo htmlspecialchars((string)$coid, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Click here to add as friend</a>
                        <?php else: ?>
                            <em>Not applicable for Bots</em>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td><?php echo "Karma: " . (isset($statusmsg) ? $statusmsg : 'Neutral'); ?></td>
                </tr>
                <tr class="bg2">
                    <td style="width:50%;">Member of Clan:</td>
                    <td style="width:50%;">
                        <?php
                            if ($playerdata['clan'])
                            {
                                echo '&nbsp;<a href="' . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . '?mode=claninfo&amp;clan=' . (int)$playerdata['clan'] . '">' . htmlspecialchars((string)$playerdata['clan_name'], ENT_QUOTES, 'UTF-8') . '</a>';
                            }
                            else
                                echo '(None)';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>Real Name:</td>
                    <td>
                        <?php
                            if ($playerdata['fullName'])
                            {
                                echo '<b>' . htmlspecialchars((string)$playerdata['fullName'], ENT_QUOTES, 'UTF-8') . '</b>';
                            }
                            else
                                echo "(<a href=\"" . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . '?mode=help#set"><em>Not Specified</em></a>)';
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>E-mail Address:</td>
                    <td>
                        <?php
                            if ($playerdata['email'])
                            {
                                $safe_email = htmlspecialchars((string)$playerdata['email'], ENT_QUOTES, 'UTF-8');
                                echo "<a href=\"mailto:$safe_email\">$safe_email</a>";
                            }
                            else
                                echo "(<a href=\"" . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . '?mode=help#set"><em>Not Specified</em></a>)';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>Home Page:</td>
                    <td>
                        <?php
                            if ($playerdata['homepage'] && preg_match('/^https?:\/\//i', (string)$playerdata['homepage']))
                            {
                                $safe_url = htmlspecialchars((string)$playerdata['homepage'], ENT_QUOTES, 'UTF-8');
                                echo "<a href=\"$safe_url\" target=\"_blank\" rel=\"nofollow noopener noreferrer\">$safe_url</a>";
                            }
                            else
                                echo "(<a href=\"" . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . '?mode=help#set"><em>Not Specified</em></a>)';
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>MM Rank:</td>
                    <td>
                        <?php
                            if ($playerdata['mmrank'])
                            {
                                echo '<img src="' . htmlspecialchars((string)IMAGE_PATH, ENT_QUOTES, 'UTF-8') . '/mmranks/' . (int)$playerdata['mmrank'] . '.png" alt="rank" style="height:20px;width:50px;" />';
                            }
                            else
                                echo '<img src="' . htmlspecialchars((string)IMAGE_PATH, ENT_QUOTES, 'UTF-8') . '/mmranks/0.png" alt="rank" style="height:20px;width:50px;" />';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>First Connect:</td>
                    <td>
                        <?php
                            $db->query
                            ("
                                SELECT
                                    DATE_FORMAT(MIN(eventTime), '%a. %b. %D, %Y @ %T')
                                FROM
                                    hlstats_Events_Connects
                                WHERE
                                    playerId = '$player'
                                    AND eventTime IS NOT NULL
                            ");
                            $row = $db->fetch_row();
                            $firstevent = ($row) ? $row[0] : null;
                            $db->free_result();

                            if ($firstevent)
                                echo htmlspecialchars((string)$firstevent, ENT_QUOTES, 'UTF-8');
                            else
                                echo '(Unknown)';
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>Last Connect:</td>
                    <td>
                        <?php
                            $db->query
                            ("
                                SELECT
                                    DATE_FORMAT(eventTime, '%a. %b. %D, %Y @ %T')
                                FROM
                                    hlstats_Events_Connects
                                WHERE
                                    hlstats_Events_Connects.playerId = '$player'
                                ORDER BY
                                    id desc
                                LIMIT
                                    1
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $lastevent = ($row) ? $row[0] : null;
                            $db->free_result();

                            if ($lastevent)
                                echo htmlspecialchars((string)$lastevent, ENT_QUOTES, 'UTF-8');
                            else
                                echo '(Unknown)';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>Total Connection Time:</td>
                    <td>
                        <?php echo timestamp_to_str((int)$playerdata['connection_time']); ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>Average Ping:*</td>
                    <td>
                        <?php
                            $db->query
                            ("
                                SELECT
                                    ROUND(SUM(hlstats_Events_Latency.ping) / COUNT(hlstats_Events_Latency.ping), 0) AS av_ping,
                                    ROUND(ROUND(SUM(hlstats_Events_Latency.ping) / COUNT(ping), 0) / 2, 0) AS av_latency
                                FROM
                                    hlstats_Events_Latency
                                WHERE
                                    hlstats_Events_Latency.playerId = '$player'
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $av_ping = ($row && $row[0] !== null) ? (int)$row[0] : null;
                            $av_latency = ($row && $row[1] !== null) ? (int)$row[1] : null;
                            $db->free_result();

                            if ($av_ping !== null)
                                echo htmlspecialchars((string)$av_ping, ENT_QUOTES, 'UTF-8')." ms (Latency: " . htmlspecialchars((string)$av_latency, ENT_QUOTES, 'UTF-8') . " ms)";
                            else
                                echo '-';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td>Favorite Server:*</td>
                    <td>
                        <?php
                            // leave this one
                            $db->query
                            ("
                                SELECT
                                    hlstats_Events_Entries.serverId,
                                    hlstats_Servers.name,
                                    COUNT(hlstats_Events_Entries.serverId) AS cnt
                                FROM
                                    hlstats_Events_Entries
                                INNER JOIN
                                    hlstats_Servers
                                ON
                                    hlstats_Servers.serverId = hlstats_Events_Entries.serverId
                                WHERE
                                    hlstats_Events_Entries.playerId = '$player'
                                GROUP BY
                                    hlstats_Events_Entries.serverId
                                ORDER BY
                                    cnt DESC
                                LIMIT
                                    1
                            ");

                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $db->free_result();
                            if ($row) {
                                $favServerId = (int)$row[0];
                                $favServerName = htmlspecialchars((string)$row[1], ENT_QUOTES, 'UTF-8');
                                echo "<a href='hlstats.php?game=" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8') . "&amp;mode=servers&amp;server_id=$favServerId'> $favServerName </a>";
                            } else {
                                echo '-';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td>Favorite Map:*</td>
                    <td>
                        <?php
                            $db->query
                            ("
                                SELECT
                                    hlstats_Events_Entries.map,
                                    COUNT(map) AS cnt
                                FROM
                                    hlstats_Events_Entries
                                WHERE
                                    hlstats_Events_Entries.playerId = '$player'
                                GROUP BY
                                    hlstats_Events_Entries.map
                                ORDER BY
                                    cnt DESC
                                LIMIT
                                    1
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $favMapRaw = ($row) ? (string)$row[0] : '';
                            $db->free_result();
                            if ($favMapRaw !== '') {
                                $favMap = htmlspecialchars($favMapRaw, ENT_QUOTES, 'UTF-8');
                                echo "<a href=\"hlstats.php?game=" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8') . "&amp;mode=mapinfo&amp;map=" . urlencode($favMapRaw) . "\"> $favMap </a>";
                            } else {
                                echo '-';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:50%;">Favorite Weapon:*</td>
                    <?php
                        $result = $db->query("
                            SELECT
                                hlstats_Events_Frags.weapon,
                                hlstats_Weapons.name,
                                COUNT(hlstats_Events_Frags.weapon) AS kills,
                                SUM(hlstats_Events_Frags.headshot=1) as headshots
                            FROM
                                hlstats_Events_Frags
                            LEFT JOIN
                                hlstats_Weapons
                            ON
                                hlstats_Weapons.code = hlstats_Events_Frags.weapon
                                AND hlstats_Weapons.game = '$game_esc'
                            WHERE
                                hlstats_Events_Frags.killerId = $player
                            GROUP BY
                                hlstats_Events_Frags.weapon,
                                hlstats_Weapons.name
                            ORDER BY
                                kills desc, headshots desc
                            LIMIT
                                1
                        ");

                        $fav_weapon = 'Unknown';
                        $weap_name = 'Unknown';

                        // Process single record directly on LIMIT 1
                        if ($rowdata = $db->fetch_row($result)) {
                            $fav_weapon = !empty($rowdata[0]) ? (string)$rowdata[0] : 'Unknown';
                            $weap_name = !empty($rowdata[1]) ? (string)$rowdata[1] : $fav_weapon;
                        }
                        if ($result) { $db->free_result($result); }

                        $image = getImage("/games/$game/weapons/$fav_weapon");
                        if (!$image) {
                            $image = getImage("/games/$game/weapons/" . strtolower($fav_weapon));
                        }
                        if (!$image && !empty($realgame)) {
                            $image = getImage("/games/$realgame/weapons/$fav_weapon");
                            if (!$image) {
                                $image = getImage("/games/$realgame/weapons/" . strtolower($fav_weapon));
                            }
                        }
                        $weapon_url = "hlstats.php?mode=weaponinfo&amp;weapon=" . urlencode($fav_weapon) . "&amp;game=" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8');
                        $has_image = (is_array($image) && !empty($image['url']));
                    ?>
                    <td style="<?php echo $has_image ? 'text-align:center;' : ''; ?>width:50%;">
                        <a href="<?php echo $weapon_url; ?>">
                            <?php if ($has_image): ?>
                                <img src="<?php echo htmlspecialchars((string)$image['url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($weap_name, ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($weap_name, ENT_QUOTES, 'UTF-8'); ?>" />
                            <?php else: ?>
                                <strong><?php echo htmlspecialchars($weap_name, ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php endif; ?>
                        </a>
                    </td>
                </tr>
            </table><br />
        </div>

        <div style="float:right;vertical-align:top;width:48.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td style="vertical-align:top;" colspan="3">Statistics Summary<br /></td>
                </tr>
                <tr class="bg1">
                    <td style="width:50%;">Activity:</td>
                    <td style="width:35%;">
                                    <meter min="0" max="100" low="25" high="50" optimum="75" value="<?php
                                        echo (float)$playerdata['activity'] ?>"></meter>
                    </td>
                    <td style="width:15%;"><?php echo htmlspecialchars((string)$playerdata['activity'], ENT_QUOTES, 'UTF-8').'%'; ?></td>
                </tr>
                <tr class="bg2">
                    <td>Points:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            echo '<b>' . number_format((int)$playerdata['skill']) . '</b>';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Rank:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            if (($playerdata['activity'] > 0) && ($playerdata['hideranking'] == 0))
                            {
                                $rank = get_player_rank($playerdata);
                            }
                            else
                            {
                                if ($playerdata['hideranking'] == 1)
                                {
                                    $rank = "Hidden";
                                }
                                elseif ($playerdata['hideranking'] == 2)
                                {
                                    $rank = "<span style=\"color:red;\">Banned</span>";
                                }
                                else
                                {
                                    $rank = 'Not active';
                                }
                            }
                            if (is_numeric($rank))
                            {
                                echo '<b>' . number_format((float)$rank) . '</b>';
                            }
                            else
                            {
                                echo "<b> $rank</b>";
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Kills per Minute:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            if ($playerdata['connection_time'] > 0)
                            {
                                echo sprintf('%.2f', ($playerdata['kills'] / ($playerdata['connection_time'] / 60)));
                            }
                            else
                            {
                                echo '-';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Kills per Death:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            $db->query
                            ("
                                SELECT
                                    IFNULL(ROUND(SUM(hlstats_Events_Frags.killerId = '$player') / NULLIF(SUM(hlstats_Events_Frags.victimId = '$player'), 0), 2), '-')
                                FROM
                                    hlstats_Events_Frags
                                WHERE
                                    (
                                        hlstats_Events_Frags.killerId = '$player'
                                        OR hlstats_Events_Frags.victimId = '$player'
                                    )
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $realkpd = ($row) ? $row[0] : '-';
                            $db->free_result();
                            echo htmlspecialchars((string)$playerdata['kpd'], ENT_QUOTES, 'UTF-8');
                            echo " (" . htmlspecialchars((string)$realkpd, ENT_QUOTES, 'UTF-8') . "*)";
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Headshots per Kill:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            $db->query
                            ("
                                SELECT
                                    IFNULL(ROUND(SUM(hlstats_Events_Frags.headshot = 1) / NULLIF(COUNT(*), 0), 2), '-')
                                FROM
                                    hlstats_Events_Frags
                                WHERE
                                    hlstats_Events_Frags.killerId = '$player'
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $realhpk = ($row) ? $row[0] : '-';
                            $db->free_result();
                            echo htmlspecialchars((string)$playerdata['hpk'], ENT_QUOTES, 'UTF-8');
                            echo " (" . htmlspecialchars((string)$realhpk, ENT_QUOTES, 'UTF-8') . "*)";
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Shots per Kill:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            $db->query
                            ("
                                SELECT
                                    IFNULL(ROUND((SUM(hlstats_Events_Statsme.hits) / SUM(hlstats_Events_Statsme.shots) * 100), 2), 0.0) AS accuracy,
                                    SUM(hlstats_Events_Statsme.shots) AS shots,
                                    SUM(hlstats_Events_Statsme.hits) AS hits,
                                    SUM(hlstats_Events_Statsme.kills) AS kills
                                FROM
                                    hlstats_Events_Statsme
                                WHERE
                                    hlstats_Events_Statsme.playerId='$player'
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $playerdata['accuracy'] = ($row) ? $row[0] : 0.0;
                            $sm_shots = ($row) ? $row[1] : 0;
                            $sm_hits = ($row) ? $row[2] : 0;
                            $sm_kills = ($row) ? $row[3] : 0;
                            $db->free_result();

                            if ($sm_kills > 0)
                            {
                                echo sprintf('%.2f', ($sm_shots / $sm_kills));
                            }
                            else
                            {
                                echo '-';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Weapon Accuracy:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            echo htmlspecialchars((string)$playerdata['acc'], ENT_QUOTES, 'UTF-8') . '%';
                            echo " (".sprintf('%.0f', (float)$playerdata['accuracy']).'%*)';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Headshots:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            if ($playerdata['headshots'] == 0) {
                                echo number_format((int)$realheadshots);
                            } else {
                                echo number_format((int)$playerdata['headshots']);
                                echo ' (' . number_format((int)$realheadshots) . '*)';
                            }
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Kills:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            echo number_format((int)$playerdata['kills']);
                            echo ' ('.number_format((int)$realkills).'*)';
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Deaths:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            echo number_format((int)$playerdata['deaths']);
                            echo ' ('.number_format((int)$realdeaths).'*)';
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Longest Kill Streak:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            $db->query
                            ("
                                SELECT
                                    hlstats_Players.kill_streak
                                FROM
                                    hlstats_Players
                                WHERE
                                    hlstats_Players.playerId = '$player'
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $kill_streak = ($row) ? (int)$row[0] : 0;
                            $db->free_result();
                            echo number_format($kill_streak);
                        ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Longest Death Streak:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            $db->query
                            ("
                                SELECT
                                    hlstats_Players.death_streak
                                FROM
                                    hlstats_Players
                                WHERE
                                    hlstats_Players.playerId = '$player'
                            ");
                            // PHP 8 Fix: Replace list()
                            $row = $db->fetch_row();
                            $death_streak = ($row) ? (int)$row[0] : 0;
                            $db->free_result();
                            echo number_format($death_streak);
                        ?>
                    </td>
                </tr>
                <tr class="bg2">
                    <td style="width:45%;">Suicides:</td>
                    <td style="width:55%;" colspan="2">
                        <?php echo number_format((int)$playerdata['suicides']); ?>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="width:45%;">Teammate Kills:</td>
                    <td style="width:55%;" colspan="2">
                        <?php
                            echo number_format((int)$playerdata['teamkills']);
                            echo ' ('.number_format((int)$realteamkills).'*)';
                        ?>
                    </td>
                </tr>
            </table><br />
            <?php
                echo '&nbsp;&nbsp;<img src="' . htmlspecialchars((string)IMAGE_PATH, ENT_QUOTES, 'UTF-8') . '/history.gif" style="padding-left:3px;padding-right:3px;" alt="History" />&nbsp;<b>'
                    . htmlspecialchars((string)$playerdata['lastName'], ENT_QUOTES, 'UTF-8') . '</b>\'s History:<br />';
                echo '&nbsp;&nbsp;<a href="' . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . "?mode=playerhistory&amp;player=$player\">Events</a>&nbsp;|&nbsp;";
                echo '<a href="' . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . "?mode=playersessions&amp;player=$player\">Sessions</a>&nbsp;|&nbsp;";
                $resultCount = $db->query
                ("
                    SELECT
                        COUNT(*)
                    FROM
                        hlstats_Players_Awards
                    WHERE
                        hlstats_Players_Awards.playerId = $player
                ");
                // PHP 8 Fix: Replace list()
                $row = $db->fetch_row($resultCount);
                $numawards = ($row) ? (int)$row[0] : 0;
                $db->free_result($resultCount);

                echo "<a href=\"" . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . "?mode=playerawards&amp;player=$player\">Awards&nbsp;($numawards)</a>&nbsp;|&nbsp;";
                if (($g_options["nav_globalchat"] ?? 0) == 1)
                {
                    echo "<a href=\"" . htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8') . "?mode=chathistory&amp;player=$player\">Chat</a>";
                }
            ?>
            <br />&nbsp;&nbsp;<a href="<?php echo htmlspecialchars((string)$g_options['scripturl'], ENT_QUOTES, 'UTF-8'); ?>?mode=search&amp;st=player&amp;q=<?php echo isset($pl_urlname) ? htmlspecialchars((string)$pl_urlname, ENT_QUOTES, 'UTF-8') : rawurlencode((string)$playerdata['lastName']); ?>"><img src="<?php echo htmlspecialchars((string)IMAGE_PATH, ENT_QUOTES, 'UTF-8'); ?>/search.gif" style="margin-left:3px;margin-right:3px;" alt="Search" />&nbsp;Find other players with the same name</a>
        </div>
    </div>
    <br /><br />
    <div style="clear:both;padding-top:24px;"></div>
    <?php printSectionTitle('Miscellaneous Statistics'); ?>
    <div class="subblock">
        <div style="float:left;vertical-align:top;width:48.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td>Player Trend</td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;">
                        <?php echo "<img src=\"trend_graph.php?bgcolor=".htmlspecialchars((string)($g_options['graphbg_trend'] ?? '282828'), ENT_QUOTES, 'UTF-8').'&amp;color='.htmlspecialchars((string)($g_options['graphtxt_trend'] ?? 'FFFFFF'), ENT_QUOTES, 'UTF-8')."&amp;player=$player\" alt=\"Player Trend Graph\" />"; ?>
                    </td>
                </tr>
            </table>
        </div>
        <div style="float:right;vertical-align:top;width:48.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td>Forum Signature</td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;">
                        <br /><br />
                        <?php
                            // Universal Protocol & Proxy Resolver (Direct SSL, Cloudflare, Traefik, Nginx, AWS ALB)
                            $forwarded_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) 
                                ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) 
                                : '';
                            $cf_visitor = $_SERVER['HTTP_CF_VISITOR'] ?? '';
                            $is_cf_ssl = (is_string($cf_visitor) && strpos($cf_visitor, '"scheme":"https"') !== false);

                            $is_https = (
                                (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                                || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
                                || ($forwarded_proto === 'https')
                                || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
                                || (!empty($_SERVER['HTTP_X_FORWARDED_PORT']) && (int)$_SERVER['HTTP_X_FORWARDED_PORT'] === 443)
                                || $is_cf_ssl
                            );

                            // Normalize script base URL across reverse proxies, rewrites, and custom installation paths
                            if (!empty($g_options['scripturl']) && preg_match('~^https?://~i', (string)$g_options['scripturl'])) {
                                // Strip script filename if present in configured scripturl to avoid double-extension paths
                                $script_path = rtrim((string)preg_replace('/\/[a-zA-Z0-9_\-]+\.php.*$/i', '', (string)$g_options['scripturl']), '/');
                            } else {
                                $protocol = $is_https ? 'https://' : 'http://';
                                $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
                                // Sanitize host against header injection and XSS
                                $host = (string)preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_host)[0]));
                                if ($host === '') {
                                    $host = 'localhost';
                                }
                                $script_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '')), '/');
                                $script_path = $protocol . $host . $script_dir;
                            }

                            $bg_choice = htmlspecialchars((string)($g_options['sigbackground'] ?? 'random'), ENT_QUOTES, 'UTF-8');
                            $bg_raw    = (string)($g_options['sigbackground'] ?? 'random');

                            $imglink = "sig.php?player_id=$player&amp;background=" . $bg_choice;

                            if (($g_options['modrewrite'] ?? 0) == 0)
                            {
                                $jimglink      = $script_path . "/sig.php?player_id=$player&background=" . $bg_raw;
                                $forum_imglink = $script_path . "/sig.php?player_id=$player&amp;background=" . $bg_choice;
                            }
                            else
                            {
                                $jimglink      = $script_path . "/sig-$player-" . $bg_raw . ".png";
                                $forum_imglink = $jimglink;
                            }

                            echo "<img src=\"$imglink\" title=\"Copy &amp; Paste the whole URL below in your forum signature\" alt=\"forum sig image\"/>";
                        ?>
                        <br /><br />
                        <script type="text/javascript">
                            /* <![CDATA[ */
                            function setForumText(val)
                            {
                                var txtArea = document.getElementById('siglink');
                                switch(val)
                                {
                                    case 0:
                                        txtArea.value = <?php echo json_encode($jimglink, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                                        break;
                                    case 1:
                                        txtArea.value = <?php echo json_encode('[url=' . $script_path . '/hlstats.php?mode=playerinfo&game=' . rawurlencode($game) . '&player=' . $player . '][img]' . $jimglink . '[/img][/url]', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                                        break;
                                    case 2:
                                        txtArea.value = <?php echo json_encode('[![HLstatsX Signature](' . $jimglink . ')](' . $script_path . '/hlstats.php?mode=playerinfo&game=' . rawurlencode($game) . '&player=' . $player . ')', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                                        break;
                                    case 3:
                                        <?php
                                            $discord_card_url = (($g_options['modrewrite'] ?? 0) == 0)
                                                ? $script_path . "/card.php?player_id=$player"
                                                : $script_path . "/card-$player.png";
                                        ?>
                                        txtArea.value = <?php echo json_encode($discord_card_url, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                                        break;
                                }
                            }
                            /* ]]> */
                        </script>
                        <a href="" onclick="setForumText(1);return false">BBCode (Forums)</a>&nbsp;|&nbsp;<a href="" onclick="setForumText(2);return false">Markdown</a>&nbsp;|&nbsp;<a href="" onclick="setForumText(0);return false">Direct Image</a>&nbsp;|&nbsp;<a href="" onclick="setForumText(3);return false">Discord Card</a>
                        <?php echo '<textarea style="width: 95%; height: 50px;" rows="2" cols="70" id="siglink" readonly="readonly" onclick="document.getElementById(\'siglink\').select();">[url='."$script_path/hlstats.php?mode=playerinfo&game=" . rawurlencode($game) . "&player=$player"."][img]$forum_imglink".'[/img][/url]</textarea>'; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <br /><br />
<?php
// Current rank & rank history
    $db->query
    ("
        SELECT
            hlstats_Ranks.rankName,
            hlstats_Ranks.image,
            hlstats_Ranks.minKills
        FROM
            hlstats_Ranks
        WHERE
            hlstats_Ranks.minKills <= ".(int)$playerdata['kills']."
            AND hlstats_Ranks.game = '$game_esc'
        ORDER BY
            hlstats_Ranks.minKills DESC
        LIMIT
            1
    ");
    $result = $db->fetch_array();
    $db->free_result();
    if (!is_array($result)) {
        $result = array();
    }
    $rankimage = getImage('/ranks/' . (string)($result['image'] ?? ''));
    $rankImageUrl = (is_array($rankimage) && !empty($rankimage['url'])) ? $rankimage['url'] : (IMAGE_PATH . '/award.png');
    $rankName = (string)($result['rankName'] ?? '');
    $rankCurMinKills = (int)($result['minKills'] ?? 0);
    $db->query
    ("
        SELECT
            hlstats_Ranks.rankName,
            hlstats_Ranks.minKills
        FROM
            hlstats_Ranks
        WHERE
            hlstats_Ranks.minKills > ".(int)$playerdata['kills']."
            AND hlstats_Ranks.game = '$game_esc'
        ORDER BY
            hlstats_Ranks.minKills
        LIMIT
            1
    ");
    if ($db->num_rows() == 0)
    {
        $rankKillsNeeded = 0;
        $rankPercent = 0;
        $db->free_result();
    }
    else
    {
        $result = $db->fetch_array();
        $db->free_result();
        if (is_array($result)) {
            $rankKillsNeeded = (int)($result['minKills'] ?? 0) - (int)$playerdata['kills'];
            $denom = (int)($result['minKills'] ?? 0) - $rankCurMinKills;
            $rankPercent = ($denom > 0) ? (((int)$playerdata['kills'] - $rankCurMinKills) * 100 / $denom) : 0;
        } else {
            $rankKillsNeeded = 0;
            $rankPercent = 0;
        }
    }
    $db->query
    ("
        SELECT
            hlstats_Ranks.rankName,
            hlstats_Ranks.image
        FROM
            hlstats_Ranks
        WHERE
            hlstats_Ranks.minKills <= ".(int)$playerdata['kills']."
            AND hlstats_Ranks.game = '$game_esc'
        ORDER BY
            hlstats_Ranks.minKills
    ");

    $rankHistory = "";
    $db_num_rows = $db->num_rows();

    for ($i = 1; $i < $db_num_rows; $i++) {
        $result = $db->fetch_array();
        if (!is_array($result)) {
            continue;
        }

        $histimage = getImage('/ranks/' . (string)($result['image'] ?? '') . '_small');
        $histurl = is_array($histimage) ? ($histimage['url'] ?? '') : '';
        $rankHistory .= '<img src="' . htmlspecialchars((string)$histurl, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars((string)($result['rankName'] ?? ''), ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars((string)($result['rankName'] ?? ''), ENT_QUOTES, 'UTF-8') . '" /> ';
    }
    $db->free_result();
?>

    <div style="clear:both;padding-top:24px;"></div>
    <?php printSectionTitle('Ranks'); ?>
    <div class="subblock">
        <div style="float:left;vertical-align:top;width:48.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td colspan="2">
                        Current rank: <b><?php echo htmlspecialchars((string)$rankName, ENT_QUOTES, 'UTF-8'); ?></b>
                    </td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;" colspan="2">
                        <?php echo '<img src="' . htmlspecialchars((string)$rankImageUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars((string)$rankName, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars((string)$rankName, ENT_QUOTES, 'UTF-8') . '" />'; ?>
                    </td>
                </tr>
                <tr class="data-table-head">
                    <td style="width:60%;">
                        <meter min="0" max="100" low="25" high="50" optimum="75" value="<?php
                                        echo (float)$rankPercent ?>"></meter>

                    </td>
                    <td style="width:40%;">
                        Kills needed: <b><?php echo "$rankKillsNeeded (".number_format((float)$rankPercent, 0, '.', '');?>%)</b>
                    </td>
                </tr>
            </table>
        </div>
        <div style="float:right;vertical-align:top;width:48.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td>Rank history</td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;"><?php echo $rankHistory; ?></td>
                </tr>
            </table>
        </div>
    </div>
    <br /><br />

<?php
// Awards
    $res = $db->query
    ("
        SELECT
            hlstats_Ribbons.awardCode AS ribbonCode,
            hlstats_Ribbons.ribbonName AS ribbonName,
            IF(ISNULL(hlstats_Players_Ribbons.playerId), 'noaward.png', hlstats_Ribbons.image) AS image,
            hlstats_Ribbons.special,
            hlstats_Ribbons.image AS imagefile,
            hlstats_Ribbons.awardCount
        FROM
            hlstats_Ribbons
        LEFT JOIN
        (
            SELECT
                hlstats_Players_Ribbons.playerId,
                hlstats_Ribbons.awardCode,
                hlstats_Players_Ribbons.ribbonId
            FROM
                hlstats_Players_Ribbons
            INNER JOIN
                hlstats_Ribbons
            ON
                hlstats_Ribbons.ribbonId = hlstats_Players_Ribbons.ribbonId
                AND hlstats_Ribbons.game = hlstats_Players_Ribbons.game
            WHERE
                hlstats_Players_Ribbons.playerId = ".(int)$playerdata['playerId']."
                AND hlstats_Players_Ribbons.game = '$game_esc'
            ORDER BY
                hlstats_Ribbons.awardCount DESC
        ) AS hlstats_Players_Ribbons
        ON
            hlstats_Players_Ribbons.ribbonId = hlstats_Ribbons.ribbonId
        WHERE
            hlstats_Ribbons.game = '$game_esc'
            AND
            (
                ISNULL(hlstats_Players_Ribbons.playerId)
                OR hlstats_Players_Ribbons.playerId = ".(int)$playerdata['playerId']."
            )
        ORDER BY
            hlstats_Ribbons.awardCode,
            hlstats_Players_Ribbons.playerId DESC,
            hlstats_Ribbons.special,
            hlstats_Ribbons.awardCount DESC
    ");
    $ribbonList = '';
    $lastImage = '';
    $awards_done = array ();
    while ($result = $db->fetch_array($res))
    {
        $ribbonCode=$result['ribbonCode'];
        $ribbonName=$result['ribbonName'];
        if(!isset($awards_done[$ribbonCode]))
        {
            if (file_exists(IMAGE_PATH."/games/$game/ribbons/".$result['image']))
            {
                $image = IMAGE_PATH."/games/$game/ribbons/".$result['image'];
            }
            elseif (!empty($realgame) && file_exists(IMAGE_PATH."/games/$realgame/ribbons/".$result['image']))
            {
                $image = IMAGE_PATH."/games/$realgame/ribbons/".$result['image'];
            }
            else
            {
                $image = IMAGE_PATH."/award.png";
            }
            $ribbonList .= '<img src="'.htmlspecialchars((string)$image, ENT_QUOTES, 'UTF-8').'" style="border:0px;" alt="'.htmlspecialchars((string)$result['ribbonName'], ENT_QUOTES, 'UTF-8').'" title="'.htmlspecialchars((string)$result["ribbonName"], ENT_QUOTES, 'UTF-8').'" /> ';
            $awards_done[$ribbonCode]=$ribbonCode;
        }
    }
    if ($res) { $db->free_result($res); }

    $awards = array ();
    $res_gawards = $db->query
    ("
    SELECT
        hlstats_Awards.awardType,
        hlstats_Awards.code,
        hlstats_Awards.name
    FROM
        hlstats_Awards
    WHERE
        hlstats_Awards.game = '$game_esc'
        AND hlstats_Awards.g_winner_id = $player
    ORDER BY
        hlstats_Awards.name
    ");

    while ($r1 = $db->fetch_array($res_gawards)) {
        // PHP 8 Fix: No need to unset, just initialize object
        $tmp_arr = new stdClass();

        $tmp_arr->aType = $r1['awardType'];
        $tmp_arr->code = $r1['code'];
        $tmp_arr->ribbonName = $r1['name'];

        array_push($awards, $tmp_arr);
    }
    if ($res_gawards) { $db->free_result($res_gawards); }

    $GlobalAwardsList = '';
    foreach ($awards as $a)
    {
        if ($image = getImage("/games/$game/gawards/".strtolower($a->aType."_$a->code")))
        {
            $image = $image['url'];
        }
        elseif (!empty($realgame) && $image = getImage("/games/$realgame/gawards/".strtolower($a->aType."_$a->code")))
        {
            $image = $image['url'];
        }
        else
        {
            $image = IMAGE_PATH."/award.png";
        }
        $GlobalAwardsList .= "<img src=\"".htmlspecialchars((string)$image, ENT_QUOTES, 'UTF-8')."\" alt=\"".htmlspecialchars((string)$a->ribbonName, ENT_QUOTES, 'UTF-8')."\" title=\"".htmlspecialchars((string)$a->ribbonName, ENT_QUOTES, 'UTF-8')."\" /> ";
    }
    if ($ribbonList != '' || $GlobalAwardsList != '')
    {
?>

    <div style="clear:both;padding-top:24px;"></div>
    <?php printSectionTitle('Awards (hover over image to see name)'); ?>
    <div class="subblock">
        <div style="float:left;vertical-align:top;width:68.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td>Ribbons</td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;"><?php echo $ribbonList; ?></td>
                </tr>
            </table>
        </div>
        <div style="float:right;vertical-align:top;width:28.5%;">
            <table class="data-table">
                <tr class="data-table-head">
                    <td>Global Awards</td>
                </tr>
                <tr class="bg1">
                    <td style="text-align:center;"><?php echo $GlobalAwardsList; ?></td>
                </tr>
            </table>
        </div>
    </div>
    <br /><br />
<?php
    }
?>
<div style="clear:both;padding-top:24px;"></div>