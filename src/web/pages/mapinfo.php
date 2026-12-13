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

    // Map Details
    $map_in = (isset($_GET['map']) && is_string($_GET['map'])) ? $_GET['map'] : '';
    $map = valid_request($map_in, false);

    if (empty($map)) {
        error('No map specified.');
    }

    // Initialize variables
    $game = isset($game) ? (string)$game : '';
    $game_esc = $db->escape($game);
    $game_url = urlencode($game);
    $map_esc  = $db->escape(htmlspecialchars_decode((string)$map, ENT_QUOTES));
    $map_url  = urlencode((string)$map);
    $scripturl = htmlspecialchars((string)($g_options['scripturl'] ?? 'hlstats.php'), ENT_QUOTES, 'UTF-8');
    $deletedays = (int)($g_options['DeleteDays'] ?? 28);

    // Fetch Name and Realgame (needed for image logic)
    $db->query("SELECT name, realgame FROM hlstats_Games WHERE code = '$game_esc'");
    if ($db->num_rows() != 1) {
        error("No such game '" . htmlspecialchars($game, ENT_QUOTES, 'UTF-8') . "'.");
    }

    $row = $db->fetch_row();
    $gamename = ($row) ? (string)$row[0] : ucfirst($game);
    $realgame = ($row) ? (string)$row[1] : $game;
    $db->free_result();

    pageHeader(
        array($gamename, 'Map Details', $map),
        array(
            $gamename => $scripturl . "?game=$game_url",
            'Map Statistics' => $scripturl . "?mode=maps&amp;game=$game_url",
            'Map Details' => ''
        ),
        $map
    );

    $table = new Table(
        array(
            new TableColumn(
                'killerName',
                'Player',
                'width=50&align=left&flag=1&link=' . urlencode('mode=playerinfo&player=%k')
            ),
            new TableColumn(
                'frags',
                "Kills on " . htmlspecialchars($map, ENT_QUOTES, 'UTF-8'),
                'width=25&align=right'
            ),
            new TableColumn(
                'headshots',
                'Headshots',
                'width=15&align=right'
            ),
            new TableColumn(
                'hpk',
                'Hpk',
                'width=5&align=right'
            )
        ),
        'killerId', // keycol
        'frags', // sort_default
        'killerName', // sort_default2
        true, // showranking
        50 // numperpage
    );

    $result = $db->query("
        SELECT
            hlstats_Events_Frags.killerId,
            unhex(replace(hex(hlstats_Players.lastName), 'E280AE', '')) AS killerName,
            hlstats_Players.flag AS flag,
            COUNT(hlstats_Events_Frags.id) AS frags,
            IFNULL(SUM(hlstats_Events_Frags.headshot = 1), 0) AS headshots,
            ROUND(IFNULL(SUM(hlstats_Events_Frags.headshot = 1) / COUNT(hlstats_Events_Frags.id), 0), 2) AS hpk
        FROM
            hlstats_Events_Frags
        INNER JOIN
            hlstats_Players
            ON hlstats_Players.playerId = hlstats_Events_Frags.killerId
        WHERE
            hlstats_Events_Frags.map = '$map_esc'
            AND hlstats_Players.game = '$game_esc'
            AND hlstats_Players.hideranking = 0
        GROUP BY
            hlstats_Events_Frags.killerId,
            hlstats_Players.lastName,
            hlstats_Players.flag
        ORDER BY
            $table->sort $table->sortorder,
            $table->sort2 $table->sortorder
        LIMIT
            $table->startitem, $table->numperpage
    ");

    $resultCount = $db->query("
        SELECT
            COUNT(DISTINCT hlstats_Events_Frags.killerId),
            COUNT(hlstats_Events_Frags.id)
        FROM
            hlstats_Events_Frags
        INNER JOIN
            hlstats_Players
            ON hlstats_Players.playerId = hlstats_Events_Frags.killerId
        WHERE
            hlstats_Events_Frags.map = '$map_esc'
            AND hlstats_Players.game = '$game_esc'
            AND hlstats_Players.hideranking = 0
    ");

    $row = $db->fetch_row($resultCount);
    $numitems   = ($row) ? (int)$row[0] : 0;
    $totalkills = ($row) ? (int)$row[1] : 0;
    if ($resultCount) {
        $db->free_result($resultCount);
    }
?>

<div class="block">
    <?php printSectionTitle('Map Details'); ?>
    <div class="subblock">
        <div style="float:left;">
            <strong><?php echo htmlspecialchars($map, ENT_QUOTES, 'UTF-8'); ?></strong>: From a total of <strong><?php echo number_format($totalkills); ?></strong> kills (Last <?php echo $deletedays; ?> Days)
        </div>
        <div style="float:right;">
            Back to <a href="<?php echo $scripturl . '?mode=maps&amp;game=' . $game_url; ?>">Map Statistics</a>
        </div>
        <div style="clear:both;"></div>
    </div>
</div>
<br /><br />
<div class="block">
<?php
    $mapimg = '';
    if ($img_data = getImage("/games/$game_url/maps/$map")) {
        $mapimg = (string)$img_data['url'];
    } elseif (!empty($realgame) && ($img_data = getImage("/games/" . urlencode($realgame) . "/maps/$map"))) {
        $mapimg = (string)$img_data['url'];
    } else {
        $mapimg = IMAGE_PATH . "/nomap.png";
    }

    $heatmap = getImage("/games/$game_url/heatmaps/$map-kill");
    $heatmapthumb = getImage("/games/$game_url/heatmaps/$map-kill-thumb");
    $map_dlurl_setting = (string)($g_options['map_dlurl'] ?? '');

    if ($mapimg || $map_dlurl_setting !== '' || $heatmap)
    {
?>
    <div class="subblock">
        <div style="float:left;width:74%;">
            <?php $table->draw($result, $numitems, 100, 'center'); ?>
        </div>
        <div style="float:right;width:24%;text-align:center;">
<?php
            if (!empty($mapimg))
            {
                echo "<img src=\"" . htmlspecialchars($mapimg, ENT_QUOTES, 'UTF-8') . "\" alt=\"" . htmlspecialchars($map, ENT_QUOTES, 'UTF-8') . "\" style=\"max-width:100%; height:auto;\" />";
            }

            if ($map_dlurl_setting !== '' && stripos($map_dlurl_setting, 'yoursite.com') === false)
            {
                $map_lower = strtolower((string)$map);

                // Registry of built-in official stock maps per game (games with workshop integration)
                $stock_maps = [
                    'cs2' => [
                        'de_dust2', 'de_mirage', 'de_inferno', 'de_nuke', 'de_overpass',
                        'de_ancient', 'de_ancient_night', 'de_anubis', 'de_vertigo', 'de_train',
                        'de_cache', 'de_debris', 'cs_office', 'cs_italy',
                        'ar_baggage', 'ar_pool_day', 'ar_shoots', 'ar_shoots_night',
                        'rush_001'
                    ]
                    // Future Source 2 games/mods can be cleanly registered here:
                    // 'newmod' => ['map_a', 'map_b']
                ];

                $is_stock_map = (isset($stock_maps[$game]) && in_array($map_lower, $stock_maps[$game], true));

                if (!$is_stock_map) {
                    $map_dlurl = str_ireplace(array("%MAP%", "%GAME%"), array($map, $game), $map_dlurl_setting);
                    $is_workshop = (stripos($map_dlurl, 'steamcommunity.com') !== false);
                    $link_text = $is_workshop ? "Subscribe on Steam Workshop..." : "Download this map...";

                    echo "<p style=\"margin-top:10px;\"><a href=\"" . htmlspecialchars($map_dlurl, ENT_QUOTES, 'UTF-8') . "\" target=\"_blank\" rel=\"noopener noreferrer\" style=\"font-weight:bold;\">" . htmlspecialchars($link_text, ENT_QUOTES, 'UTF-8') . "</a></p>";
                }
            }
            // Check if heatmap exists and render clean single thumbnail with dynamic GLightbox gallery
            if ($heatmap && !empty($heatmap['url']) && $heatmapthumb && !empty($heatmapthumb['url']))
            {
                // Robust server-side filesystem path resolution for sections manifest
                $base_img_path = defined('IMAGE_PATH') ? IMAGE_PATH : 'hlstatsimg';
                $fs_manifest_dir = is_dir($base_img_path) ? realpath($base_img_path) : realpath(dirname(__DIR__) . '/' . $base_img_path);
                $web_manifest = ($fs_manifest_dir) ? $fs_manifest_dir . "/games/$game_url/heatmaps/{$map}_sections.json" : '';

                $sections = [];
                if (!empty($web_manifest) && is_file($web_manifest)) {
                    $raw_sec = @file_get_contents($web_manifest);
                    if ($raw_sec) {
                        $decoded = json_decode($raw_sec, true);
                        $sections = is_array($decoded) ? $decoded : [];
                    }
                }

                $gallery_id = "heatmap-" . htmlspecialchars((string)$map, ENT_QUOTES, 'UTF-8');
                $has_multilevel = (count($sections) > 1);

                // Dynamically extract primary layer title from the manifest (e.g. Upper Level instead of Default Level)
                $primary_title = (string)$map;
                if ($has_multilevel) {
                    foreach ($sections as $sItem) {
                        if (($sItem['suffix'] ?? '') === '') {
                            $layer_title = !empty($sItem['title'])
                                ? (string)$sItem['title']
                                : 'Default Level';
                            $primary_title .= ' (' . $layer_title . ')';
                            break;
                        }
                    }
                }

                // Visible primary thumbnail with clean multi-level subtitle
                echo "<div style=\"margin-top:10px; text-align:center;\">
                        <a href=\"" . htmlspecialchars((string)$heatmap['url'], ENT_QUOTES, 'UTF-8') . "\" class=\"glightbox\" data-gallery=\"$gallery_id\" data-glightbox=\"title: " . htmlspecialchars($primary_title, ENT_QUOTES, 'UTF-8') . "\">
                            <img src=\"" . htmlspecialchars((string)$heatmapthumb['url'], ENT_QUOTES, 'UTF-8') . "\" alt=\"" . htmlspecialchars($map, ENT_QUOTES, 'UTF-8') . "\" style=\"max-width:100%; height:auto; border:1px solid #444; border-radius:3px;\" />
                        </a>
                        " . ($has_multilevel ? "<div class=\"fSmall\" style=\"margin-top:6px; font-weight:bold;\">Multi-Level Radar - Click to browse</div>" : "") . "
                      </div>";

                // Hidden slides for secondary levels (auto-discovered by GLightbox for carousel navigation)
                if ($has_multilevel) {
                    foreach ($sections as $sItem) {
                        $sSuffix = (string)($sItem['suffix'] ?? '');
                        if ($sSuffix === '') continue; // Skip default layer as it is already the primary visible link

                        $sTitle = (string)($sItem['title'] ?? ucfirst(trim($sSuffix, '_')) . ' Level');
                        $l_heat = getImage("/games/$game_url/heatmaps/{$map}{$sSuffix}-kill");

                        if ($l_heat && !empty($l_heat['url'])) {
                            echo "<a href=\"" . htmlspecialchars((string)$l_heat['url'], ENT_QUOTES, 'UTF-8') . "\" class=\"glightbox\" data-gallery=\"$gallery_id\" data-glightbox=\"title: " . htmlspecialchars($map . ' (' . $sTitle . ')', ENT_QUOTES, 'UTF-8') . "\" style=\"display:none;\"></a>";
                        }
                    }
                }
            }
?>
        </div>
        <div style="clear:both;"></div>
    </div>
<?php
    }
    else
    {
        $table->draw($result, $numitems, 95, 'center');
    }

    if ($result) {
        $db->free_result($result);
    }
?>
</div>