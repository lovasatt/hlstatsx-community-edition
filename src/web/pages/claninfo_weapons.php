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

    if (!defined('IN_HLSTATS')) {
        die('Do not access this file directly.');
    }

    global $db, $game, $g_options, $clan, $realkills, $realheadshots;

    flush();

    // Security: Escape & Typecast
    $clan = isset($clan) ? (int)$clan : 0;
    $game = isset($game) ? (string)$game : '';
    $game_esc = $db->escape($game);
    $game_url = urlencode($game);
    
    // Prevent division by zero
    $div_realkills = ($realkills > 0) ? (int)$realkills : 1;
    $div_realheadshots = ($realheadshots > 0) ? (int)$realheadshots : 1;
    
    $realgame = getRealGame($game);
    
    $result  = $db->query("SELECT `code`,`name` FROM hlstats_Weapons WHERE game='$game_esc'");
    
    $fname = array();
    while ($result && ($rowdata = $db->fetch_row($result))) {
        $code = $rowdata[0];
        $fname[strtolower((string)$code)] = htmlspecialchars((string)$rowdata[1], ENT_QUOTES, 'UTF-8');
    }
    $db->free_result();
    
    $tblWeapons = new Table(
	array(
	    new TableColumn(
		'weapon',
		'Weapon',
		'width=15&type=weaponimg&align=center&link=' . urlencode("mode=weaponinfo&weapon=%k&game=$game_url"),
		$fname
	    ),
	    new TableColumn(
		'modifier',
		'Modifier',
		'width=10&align=right'
	    ),
	    new TableColumn(
		'kills',
		'Kills',
		'width=11&align=right'
	    ),
	    new TableColumn(
		'kpercent',
		'%',
		'width=5&sort=no&align=right&append=' . urlencode('%')
	    ),
	    new TableColumn(
		'kpercent',
		'Ratio',
		'width=18&sort=no&type=bargraph'
	    ),
	    new TableColumn(
		'headshots',
		'Headshots',
		'width=8&align=right'
	    ),
	    new TableColumn(
		'hpercent',
		'%',
		'width=5&sort=no&align=right&append=' . urlencode('%')
	    ),
	    new TableColumn(
		'hpercent',
		'Ratio',
		'width=18&sort=no&type=bargraph'
	    ),
	    new TableColumn(
		'hpk',
		'HS:K',
		'width=5&align=right'
	    )
	),
	'weapon',
	'kills',
	'weapon',
	true,
	9999,
	'weap_page',
	'weap_sort',
	'weap_sortorder',
	'tabweapons',
	'desc',
	true
    );
    
    $result = $db->query("
	SELECT
	    hlstats_Events_Frags.weapon,
	    IFNULL(hlstats_Weapons.modifier, 1.00) AS modifier,
	    COUNT(hlstats_Events_Frags.weapon) AS kills,
	    ROUND(COUNT(hlstats_Events_Frags.weapon) / $div_realkills * 100, 2) AS kpercent,
	    SUM(hlstats_Events_Frags.headshot=1) as headshots,
	    ROUND(SUM(hlstats_Events_Frags.headshot=1) / IF(COUNT(hlstats_Events_Frags.weapon) = 0, 1, COUNT(hlstats_Events_Frags.weapon)), 2) AS hpk,
	    ROUND(SUM(hlstats_Events_Frags.headshot=1) / $div_realheadshots * 100, 2) AS hpercent
	FROM
	    hlstats_Events_Frags
	LEFT JOIN hlstats_Weapons ON
	    hlstats_Weapons.code = hlstats_Events_Frags.weapon
	LEFT JOIN hlstats_Players ON
	    hlstats_Players.playerId=hlstats_Events_Frags.killerId
	WHERE
	    hlstats_Players.clan = $clan
	    AND hlstats_Players.hideranking = 0
        AND
        (
            hlstats_Weapons.game = '$game_esc'
            OR hlstats_Weapons.weaponId IS NULL
        )
	GROUP BY
	    hlstats_Events_Frags.weapon,
	    hlstats_Weapons.modifier
	ORDER BY
	    $tblWeapons->sort $tblWeapons->sortorder,
	    $tblWeapons->sort2 $tblWeapons->sortorder
    ");

    $numitems = ($result) ? (int)$db->num_rows($result) : 0;
    if ($numitems > 0) {
        printSectionTitle('Weapon Usage *');
        $tblWeapons->draw($result, $numitems, 95);
?>
    <br /><br />
<?php
    }
    if ($result) {
        $db->free_result($result);
    }
?>
<!-- Begin StatsMe Addon 1.0 by JustinHoMi@aol.com -->
<?php

    flush();

    $tblWeaponstats = new Table(
        array(
            new TableColumn(
                'smweapon',
                'Weapon',
                'width=15&type=weaponimg&align=center&link=' . urlencode("mode=weaponinfo&weapon=%k&game=$game_url"),
                $fname
            ),
            new TableColumn(
                'smshots',
                'Shots',
                'width=8&align=right'
            ),
            new TableColumn(
                'smhits',
                'Hits',
                'width=8&align=right'
            ),
            new TableColumn(
                'smdamage',
                'Damage',
                'width=8&align=right'
            ),
            new TableColumn(
                'smheadshots',
                'Headshots',
                'width=8&align=right'
            ),
            new TableColumn(
                'smkills',
                'Kills',
                'width=8&align=right'
            ),
            new TableColumn(
                'smkdr',
                'K:D',
                'width=10&align=right'
            ),
            new TableColumn(
                'smaccuracy',
                'Accuracy',
                'width=10&align=right&append=' . urlencode('%')
            ),
            new TableColumn(
                'smdhr',
                'Damage per Hit',
                'width=10&align=right'
            ),
            new TableColumn(
                'smspk',
                'Shots per Kill',
                'width=10&align=right'
            )
        ),
        'smweapon',
        'smkills',
        'smweapon',
        true,
        9999,
        'weap_page',
        'weap_sort',
        'weap_sortorder',
        'tabweapons',
        'desc',
        true
    );

    $result = $db->query("
        SELECT
            hlstats_Events_Statsme.weapon AS smweapon,
            SUM(hlstats_Events_Statsme.kills) AS smkills,
            SUM(hlstats_Events_Statsme.hits) AS smhits,
            SUM(hlstats_Events_Statsme.shots) AS smshots,
            SUM(hlstats_Events_Statsme.headshots) AS smheadshots,
            SUM(hlstats_Events_Statsme.deaths) AS smdeaths,
            SUM(hlstats_Events_Statsme.damage) AS smdamage,
            ROUND((SUM(hlstats_Events_Statsme.damage) / (IF( SUM(hlstats_Events_Statsme.hits)=0, 1, SUM(hlstats_Events_Statsme.hits) ))), 1) as smdhr,
            SUM(hlstats_Events_Statsme.kills) / IF((SUM(hlstats_Events_Statsme.deaths)=0), 1, (SUM(hlstats_Events_Statsme.deaths))) as smkdr,
            ROUND((SUM(hlstats_Events_Statsme.hits) / SUM(hlstats_Events_Statsme.shots) * 100), 1) as smaccuracy,
            ROUND(( (IF(SUM(hlstats_Events_Statsme.kills)=0, 0, SUM(hlstats_Events_Statsme.shots))) / (IF( SUM(hlstats_Events_Statsme.kills)=0, 1, SUM(hlstats_Events_Statsme.kills) ))), 1) as smspk
        FROM
            hlstats_Events_Statsme
        INNER JOIN hlstats_Players ON
            hlstats_Players.playerId=hlstats_Events_Statsme.playerId
        WHERE
            hlstats_Players.clan = $clan
            AND hlstats_Players.hideranking = 0
        GROUP BY
            hlstats_Events_Statsme.weapon
        HAVING
          SUM(hlstats_Events_Statsme.shots)>0
        ORDER BY
            $tblWeaponstats->sort $tblWeaponstats->sortorder,
            $tblWeaponstats->sort2 $tblWeaponstats->sortorder
    ");

$num_statsme = ($result) ? (int)$db->num_rows($result) : 0;
if ($num_statsme > 0)
{
    printSectionTitle('Weapon Stats *');
    $tblWeaponstats->draw($result, $num_statsme, 95);
?>
    <br /><br />
<!-- End StatsMe Addon 1.0 by JustinHoMi@aol.com -->
<?php
}
// Always free query result even if stats are empty
if ($result) {
    $db->free_result($result);
}

    flush();
    // Defensive schema check: Ensure compatibility with un-migrated legacy databases
    static $has_neck_col = null;
    static $has_generic_col = null;
    if ($has_neck_col === null) {
        $res = $db->query("SHOW COLUMNS FROM `hlstats_Events_Statsme2` LIKE 'neck'");
        $has_neck_col = ($res && $db->num_rows($res) > 0);
        if ($res) {
            $db->free_result($res);
        }
    }
    if ($has_generic_col === null) {
        $res = $db->query("SHOW COLUMNS FROM `hlstats_Events_Statsme2` LIKE 'generic'");
        $has_generic_col = ($res && $db->num_rows($res) > 0);
        if ($res) {
            $db->free_result($res);
        }
    }

    // Dynamic field replacement: Use column if exists, fallback to 0 if missing in DB
    $neck_sel    = $has_neck_col ? "SUM(hlstats_Events_Statsme2.neck)" : "0";
    $generic_sel = $has_generic_col ? "SUM(hlstats_Events_Statsme2.generic)" : "0";

    $raw_sort    = $_GET['weaponstats2_sort'] ?? $_GET['weap_sort'] ?? 'smhits';
    $raw_order   = $_GET['weaponstats2_sortorder'] ?? $_GET['weap_sortorder'] ?? 'desc';

    $allowed_sorts = array('smweapon', 'smhits', 'smhead', 'smneck', 'smchest', 'smstomach', 'smleftarm', 'smrightarm', 'smleftleg', 'smrightleg', 'smgeneric', 'smleft', 'smright', 'smmiddle');
    $sort_field    = in_array($raw_sort, $allowed_sorts, true) ? $raw_sort : 'smhits';
    $sort_order    = (is_string($raw_order) && strtolower($raw_order) === 'asc') ? 'ASC' : 'DESC';

    // Query weapon targets with self-healing column fallbacks
    $query = "
        SELECT
            hlstats_Events_Statsme2.weapon AS smweapon,
            SUM(hlstats_Events_Statsme2.head) AS smhead,
            {$neck_sel} AS smneck,
            SUM(hlstats_Events_Statsme2.chest) AS smchest,
            SUM(hlstats_Events_Statsme2.stomach) AS smstomach,
            SUM(hlstats_Events_Statsme2.leftarm) AS smleftarm,
            SUM(hlstats_Events_Statsme2.rightarm) AS smrightarm,
            SUM(hlstats_Events_Statsme2.leftleg) AS smleftleg,
            SUM(hlstats_Events_Statsme2.rightleg) AS smrightleg,
            {$generic_sel} AS smgeneric,
            SUM(hlstats_Events_Statsme2.head)
                + {$neck_sel}
                + SUM(hlstats_Events_Statsme2.chest)
                + SUM(hlstats_Events_Statsme2.stomach)
                + SUM(hlstats_Events_Statsme2.leftarm)
                + SUM(hlstats_Events_Statsme2.rightarm)
                + SUM(hlstats_Events_Statsme2.leftleg)
                + SUM(hlstats_Events_Statsme2.rightleg)
                + {$generic_sel} AS smhits,
            IFNULL(ROUND((SUM(hlstats_Events_Statsme2.leftarm) + SUM(hlstats_Events_Statsme2.leftleg)) / (SUM(hlstats_Events_Statsme2.head) + {$neck_sel} + SUM(hlstats_Events_Statsme2.chest) + SUM(hlstats_Events_Statsme2.stomach) + SUM(hlstats_Events_Statsme2.leftarm) + SUM(hlstats_Events_Statsme2.rightarm) + SUM(hlstats_Events_Statsme2.leftleg) + SUM(hlstats_Events_Statsme2.rightleg) + {$generic_sel}) * 100, 1), 0.0) AS smleft,
            IFNULL(ROUND((SUM(hlstats_Events_Statsme2.rightarm) + SUM(hlstats_Events_Statsme2.rightleg)) / (SUM(hlstats_Events_Statsme2.head) + {$neck_sel} + SUM(hlstats_Events_Statsme2.chest) + SUM(hlstats_Events_Statsme2.stomach) + SUM(hlstats_Events_Statsme2.leftarm) + SUM(hlstats_Events_Statsme2.rightarm) + SUM(hlstats_Events_Statsme2.leftleg) + SUM(hlstats_Events_Statsme2.rightleg) + {$generic_sel}) * 100, 1), 0.0) AS smright,
            IFNULL(ROUND((SUM(hlstats_Events_Statsme2.head) + {$neck_sel} + SUM(hlstats_Events_Statsme2.chest) + SUM(hlstats_Events_Statsme2.stomach) + {$generic_sel}) / (SUM(hlstats_Events_Statsme2.head) + {$neck_sel} + SUM(hlstats_Events_Statsme2.chest) + SUM(hlstats_Events_Statsme2.stomach) + SUM(hlstats_Events_Statsme2.leftarm) + SUM(hlstats_Events_Statsme2.rightarm) + SUM(hlstats_Events_Statsme2.leftleg) + SUM(hlstats_Events_Statsme2.rightleg) + {$generic_sel}) * 100, 1), 0.0) AS smmiddle
        FROM
            hlstats_Events_Statsme2
        INNER JOIN
            hlstats_Players
        ON
            hlstats_Players.playerId = hlstats_Events_Statsme2.playerId
        WHERE
            hlstats_Players.clan = $clan
            AND hlstats_Players.hideranking = 0
        GROUP BY
            hlstats_Events_Statsme2.weapon
        HAVING
            smhits > 0
        ORDER BY
            {$sort_field} {$sort_order}, smhits DESC
    ";

    $result = $db->query($query);

    if ($result && $db->num_rows($result) != 0)
    {
        printSectionTitle('Weapon Targets *');

        $hitbox_interactive = isset($g_options['show_weapon_target_flash']) && $g_options['show_weapon_target_flash'] == 1;
        // Open the all-weapons table right away when it was sorted by a zone column
        $detail_open = $hitbox_interactive && isset($_GET['weap_sort']) && is_string($_GET['weap_sort'])
            && in_array($_GET['weap_sort'], array('smhead', 'smneck', 'smchest', 'smstomach', 'smleftarm', 'smrightarm', 'smleftleg', 'smrightleg', 'smgeneric'), true);
        if ($hitbox_interactive)
        {
            $tblWeaponstats2 = new Table(
                array(
                    new TableColumn(
                        'smweapon',
                        'Weapon',
                        'width=35&type=weaponimg&align=center&link='.urlencode("javascript:switch_weapon('%k');"),
                        $fname
                    ),
                    new TableColumn(
                        'smhits',
                        'Hits',
                        'width=15&align=right'
                    ),
                    new TableColumn(
                        'smleft',
                        'Left',
                        'width=15&align=right&append=' . urlencode('%')
                    ),
                    new TableColumn(
                        'smmiddle',
                        'Middle',
                        'width=15&align=right&append=' . urlencode('%')
                    ),
                    new TableColumn(
                        'smright',
                        'Right',
                        'width=15&align=right&append=' . urlencode('%')
                    )
                ),
                'smweapon',
                'smhits',
                'smweapon',
                true,
                9999,
                'weap_page',
                'weap_sort',
                'weap_sortorder',
                'tabweapons',
                'desc',
                true
            );
?>
    <div class="subblock">
        <div style="float:left;vertical-align:top;width:52%;">
            <script type="text/javascript">
            /* <![CDATA[ */
            <?php
            $weapon_data = array();
            $weapon_total = array(
                'head' => 0, 'leftarm' => 0, 'rightarm' => 0, 'chest' => 0, 'neck' => 0,
                'stomach' => 0, 'leftleg' => 0, 'rightleg' => 0,
                'generic' => 0,
                'model' => ''
            );

            $css_models = array('ct', 'ct2', 'ct3', 'ct4', 'ts', 'ts2', 'ts3', 'ts4');
            $css_ct_weapons = array('usp', 'tmp', 'm4a1', 'aug', 'famas', 'sig550', 'm4a1_silencer', 'usp_silencer', 'mp9', 'mag7', 'scar20', 'fiveseven');
            $css_ts_weapons = array('glock', 'elite', 'mac10', 'ak47', 'sg552', 'galil', 'galilar', 'g3sg1', 'sg556', 'tec9', 'sawedoff');
            $css_random_weapons = array('knife', 'deagle', 'p228', 'm3', 'xm1014', 'mp5navy', 'p90', 'scout', 'awp', 'm249', 'hegrenade', 'flashbang', 'ump45', 'smokegrenade_projectile', 'ssg08', 'bizon', 'nova', 'p250', 'revolver', 'mp5sd', 'negev', 'taser', 'cz75a');
            $dods_models = array('allies', 'axis');
            $dods_allies_weapons = array('thompson', 'colt', 'spring', 'garand', 'riflegren_us', 'm1carbine', 'bar', 'amerknife', '30cal', 'bazooka', 'frag_us', 'smoke_us');
            $dods_axis_weapons = array('spade', 'riflegren_ger', 'k98', 'mp40', 'p38', 'frag_ger', 'smoke_ger', 'mp44', 'k98_scoped', 'mg42', 'pschreck', 'c96');
            $l4d_models = array('zombie1', 'zombie2', 'zombie3');
            $insmod_models = array('insmod1', 'insmod2');
            $fof_models = array('fof1', 'fof2');
            $ges_models = array('ges-bond', 'ges-boris');
            $dinodday_models = array('ddd_allies', 'ddd_axis');
            $dinodday_allies_weapons = array('garand', 'greasegun', 'thompson', 'shotgun', 'sten', 'carbine', 'bar', 'mosin', 'p38', 'piat', 'nagant', 'flechette', 'pistol', 'trigger');
            $dinodday_axis_weapons = array('mp40', 'k98', 'mp44', 'k98sniper', 'luger', 'stygimoloch', 'mg42', 'trex');

            while ($rowdata = $db->fetch_array($result)) {
                $w_code = (string)$rowdata['smweapon'];
                if ($w_code === 'total') {
                    continue;
                }
                $w_head     = (int)$rowdata['smhead'];
                $w_leftarm  = (int)$rowdata['smleftarm'];
                $w_rightarm = (int)$rowdata['smrightarm'];
                $w_chest    = (int)$rowdata['smchest'];
                $w_neck     = (int)($rowdata['smneck'] ?? 0);
                $w_stomach  = (int)$rowdata['smstomach'];
                $w_leftleg  = (int)$rowdata['smleftleg'];
                $w_rightleg = (int)$rowdata['smrightleg'];
                $w_generic  = (int)$rowdata['smgeneric'];

                $weapon_total['head']     += $w_head;
                $weapon_total['leftarm']  += $w_leftarm;
                $weapon_total['rightarm'] += $w_rightarm;
                $weapon_total['chest']    += $w_chest;
                $weapon_total['neck']     += $w_neck;
                $weapon_total['stomach']  += $w_stomach;
                $weapon_total['leftleg']  += $w_leftleg;
                $weapon_total['rightleg'] += $w_rightleg;
                $weapon_total['generic']  += $w_generic;

                $weapon_data[$w_code] = array(
                    'head'     => $w_head,
                    'leftarm'  => $w_leftarm,
                    'rightarm' => $w_rightarm,
                    'chest'    => $w_chest,
                    'neck'     => $w_neck,
                    'stomach'  => $w_stomach,
                    'leftleg'  => $w_leftleg,
                    'rightleg' => $w_rightleg,
                    'generic'  => $w_generic,
                    'model'    => ''
                );

                switch ($realgame) {
                    case 'dods':
                        $weapon_data[$rowdata['smweapon']]['model'] = 'allies';
                        break;
                    case 'l4d':
                    case 'l4d2':
                        $weapon_data[$rowdata['smweapon']]['model'] = 'zombie1';
                        break;
                    case 'hl2mp':
                        $weapon_data[$rowdata["smweapon"]]['model'] = 'alyx';
                        break;
                    case 'insmod':
                        $weapon_data[$rowdata['smweapon']]['model'] = 'insmod1';
                        break;
                    case 'zps':
                        $weapon_data[$rowdata["smweapon"]]['model'] = 'zps1';
                        break;
                    case 'ges':
                        $weapon_data[$rowdata["smweapon"]]['model'] = 'ges-bond';
                        break;
                    case 'tfc':
                        $weapon_data[$rowdata["smweapon"]]['model'] = 'pyro';
                        break;
                    case 'fof':
                        $weapon_data[$rowdata['smweapon']]['model'] = 'fof1';
                        break;
                    case 'dinodday':
                        $weapon_data[$rowdata['smweapon']]['model'] = 'ddd_allies';
                        break;
                    default:
                        $weapon_data[$rowdata['smweapon']]['model'] = 'ct';
                }

                if ($realgame == 'css' || $realgame == 'cstrike' || $realgame == 'csgo' || $realgame == 'cs2' || $realgame == 'csp') {
                    if (in_array($rowdata['smweapon'], $css_random_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $css_models[array_rand($css_models)];
                    } elseif (in_array($rowdata['smweapon'], $css_ct_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $css_models[rand(0, 2) + 3];
                    } elseif (in_array($rowdata['smweapon'], $css_ts_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $css_models[rand(0, 2)];
                    }
                } elseif ($realgame == 'dods') {
                    if (in_array($rowdata['smweapon'], $dods_allies_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $dods_models[1];
                    } elseif (in_array($rowdata['smweapon'], $dods_axis_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $dods_models[0];
                    }
                } elseif ($realgame == 'dinodday') {
                    if (in_array($rowdata['smweapon'], $dinodday_allies_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $dinodday_models[1];
                    } elseif (in_array($rowdata['smweapon'], $dinodday_axis_weapons)) {
                        $weapon_data[$rowdata['smweapon']]['model'] = $dinodday_models[0];
                    }
                }
            }

            switch ($realgame) {
                case 'dods':
                    $start_model = $dods_models[array_rand($dods_models)];
                    break;
                case 'l4d':
                case 'l4d2':
                    $start_model = $l4d_models[array_rand($l4d_models)];
                    break;
                case 'hl2mp':
                    $start_model = 'alyx';
                    break;
                case 'insmod':
                    $start_model = $insmod_models[array_rand($insmod_models)];
                    break;
                case 'zps':
                    $start_model = 'zps1';
                    break;
                case 'ges':
                    $start_model = $ges_models[array_rand($ges_models)];
                    break;
                case 'tfc':
                    $start_model = 'pyro';
                    break;
                case 'fof':
                    $start_model = $fof_models[array_rand($fof_models)];
                    break;
                case 'dinodday':
                    $start_model = $dinodday_models[array_rand($dinodday_models)];
                    break;
                default:
                    $start_model = $css_models[array_rand($css_models)];
            }
            $weapon_total['model'] = $start_model;

            echo "var data_array = {};\n";

            foreach (array('total' => $weapon_total) + $weapon_data as $key => $entry) {
                $display_name = ($key === 'total') ? 'All Weapons' : ucfirst((string)$key);
                $js_key       = ($key === 'total') ? 'All Weapons' : (string)$key;

                $head     = (int)($entry['head'] ?? 0);
                $leftarm  = (int)($entry['leftarm'] ?? 0);
                $rightarm = (int)($entry['rightarm'] ?? 0);
                $chest    = (int)($entry['chest'] ?? 0);
                $neck     = (int)($entry['neck'] ?? 0);
                $stomach  = (int)($entry['stomach'] ?? 0);
                $leftleg  = (int)($entry['leftleg'] ?? 0);
                $rightleg = (int)($entry['rightleg'] ?? 0);
                $generic  = (int)($entry['generic'] ?? 0);
                $model    = (string)$entry['model'];

                $jsData = json_encode([
                    $display_name, $head, $leftarm, $rightarm, $chest,
                    $stomach, $leftleg, $rightleg, $generic, $model, $neck
                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                echo "data_array[" . json_encode($js_key, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "] = " . $jsData . ";\n";
            }

            // Reset pointer for table draw
            if ($db->num_rows($result) > 0) {
                $db->data_seek(0, $result);
            }
?>
            function switch_weapon(weapon)
                {
                    var d, box, zones, total = 0, i, z, tbl, row, head, cell, pct, bar, heads, widths, aligns;

                    function addCell(tr, col, content, align)
                    {
                        var td = document.createElement('td');
                        td.className = 'bg' + ((col % 2) + 1);
                        td.style.textAlign = align;
                        td.appendChild(typeof content === 'string' ? document.createTextNode(content) : content);
                        tr.appendChild(td);
                    }

                    try { weapon = decodeURIComponent(weapon); } catch (e) {}
                    d = data_array[weapon];
                    box = document.getElementById('hitbox');
                    if (!d || !box)
                    {
                        return;
                    }
                    // data_array layout: [name, head, leftarm, rightarm, chest, stomach, leftleg, rightleg, generic, model, neck]
                    zones = [
                        ['Head', Number(d[1]) || 0], ['Neck', Number(d[10]) || 0],
                        ['Chest', Number(d[4]) || 0], ['Stomach', Number(d[5]) || 0],
                        ['Left Arm', Number(d[2]) || 0], ['Right Arm', Number(d[3]) || 0],
                        ['Left Leg', Number(d[6]) || 0], ['Right Leg', Number(d[7]) || 0],
                        ['Body', Number(d[8]) || 0]
                    ];
                    for (i = 0; i < zones.length; i++)
                    {
                        total += zones[i][1];
                    }

                    tbl = document.createElement('table');
                    tbl.className = 'data-table';
                    heads  = ['Targets: ' + d[0], 'Hits', '%', 'Ratio'];
                    widths = [40, 20, 20, 20];
                    aligns = ['left', 'right', 'right', 'left'];
                    head = document.createElement('tr');
                    head.className = 'data-table-head';
                    for (i = 0; i < heads.length; i++)
                    {
                        cell = document.createElement('td');
                        cell.className = 'fSmall';
                        cell.style.width = widths[i] + '%';
                        cell.style.textAlign = aligns[i];
                        cell.appendChild(document.createTextNode(heads[i]));
                        head.appendChild(cell);
                    }
                    tbl.appendChild(head);

                    for (i = 0; i < zones.length; i++)
                    {
                        z = zones[i];
                        // Neck and the generic "Body" zone are only listed when hits were recorded
                        if ((z[0] === 'Neck' || z[0] === 'Body') && z[1] === 0)
                        {
                            continue;
                        }
                        pct = total > 0 ? (z[1] / total * 100) : 0;
                        bar = document.createElement('meter');
                        bar.setAttribute('min', '0');
                        bar.setAttribute('max', '100');
                        bar.setAttribute('low', '25');
                        bar.setAttribute('high', '50');
                        bar.setAttribute('optimum', '75');
                        bar.setAttribute('value', pct.toFixed(2));
                        row = document.createElement('tr');
                        addCell(row, 0, z[0], 'left');
                        addCell(row, 1, String(z[1]), 'right');
                        addCell(row, 2, pct.toFixed(1) + '%', 'right');
                        addCell(row, 3, bar, 'left');
                        tbl.appendChild(row);
                    }

                    while (box.firstChild)
                    {
                        box.removeChild(box.firstChild);
                    }
                    box.appendChild(tbl);

                    // Dim the "total" link while the totals are already shown
                    if (document.getElementById('target_total_link'))
                    {
                        document.getElementById('target_total_link').style.opacity = (weapon === 'All Weapons') ? '0.5' : '1';
                        document.getElementById('target_total_link').style.cursor = (weapon === 'All Weapons') ? 'default' : 'pointer';
                    }
                }
            // Keep the function reachable from javascript: links even when this script is eval()'d in a local scope
            window.switch_weapon = switch_weapon;
            /* ]]> */
        </script>
<?php
        $numtargetitems = ($result) ? $db->num_rows($result) : 0;
        $tblWeaponstats2->draw($result, $numtargetitems, 100);
        $db->free_result($result);
?>
        </div>
        <div style="float:right;vertical-align:top;width:46%;">
            <div id="hitbox"></div>
            <div style="text-align:center;margin-top:8px;">
                <a href="#" id="target_total_link" style="opacity:0.5;cursor:default;" onclick="switch_weapon('All Weapons'); return false;">Show total target statistics</a>
                &#8226;
                <a href="#" onclick="var t = document.getElementById('targets_detail'); if (t) { var o = (t.style.display === 'none'); t.style.display = o ? 'block' : 'none'; this.textContent = o ? 'Hide all weapons table' : 'Show all weapons table'; } return false;"><?php echo $detail_open ? 'Hide all weapons table' : 'Show all weapons table'; ?></a>
            </div>
            <script type="text/javascript">switch_weapon('All Weapons');</script>
        </div>
        <div style="clear:both;"></div>
    </div>
<?php
    }
    if ($hitbox_interactive)
    {
        // The drawing above consumed the result set: run the query again for the detail table
        $result = $db->query($query);
        echo '<div id="targets_detail" style="display:' . ($detail_open ? 'block' : 'none') . ';margin-top:20px;">';
    }
    // Zone table: the only table in HTML mode, collapsible detail table in interactive mode
    if ($result)
    {
        // Inspect rows for active neck and generic hits
        $has_neck_data    = false;
        $has_generic_data = false;

        while ($row = $db->fetch_array($result))
        {
            if (!empty($row['smneck']) && (int)$row['smneck'] > 0)
            {
                $has_neck_data = true;
            }
            if (!empty($row['smgeneric']) && (int)$row['smgeneric'] > 0)
            {
                $has_generic_data = true;
            }
        }
        $db->data_seek(0, $result);

        // Calculate active zone count and balanced column widths
        $zone_count = 7 + ($has_neck_data ? 1 : 0) + ($has_generic_data ? 1 : 0);

        if ($zone_count == 9) {
            $zone_w = 5; $l_w = 9; $m_w = 10; $r_w = 9;
        } elseif ($zone_count == 8) {
            $zone_w = 6; $l_w = 8; $m_w = 9;  $r_w = 8;
        } else {
            $zone_w = 7; $l_w = 8; $m_w = 8;  $r_w = 8;
        }

        // Build dynamic column list in anatomical order
        $body_cols = array();
        $body_cols[] = new TableColumn('smweapon', 'Weapon', 'width=15&type=weaponimg&align=center&link=' . urlencode("mode=weaponinfo&weapon=%k&game=$game_url"), $fname);
        $body_cols[] = new TableColumn('smhits', 'Hits', 'width=7&align=right');

        // Head
        $body_cols[] = new TableColumn('smhead', 'Head', "width={$zone_w}&align=right");

        // Neck (only if data exists)
        if ($has_neck_data) {
            $body_cols[] = new TableColumn('smneck', 'Neck', "width={$zone_w}&align=right");
        }

        // Torso & Limbs
        $body_cols[] = new TableColumn('smchest', 'Chest', "width={$zone_w}&align=right");
        $body_cols[] = new TableColumn('smstomach', 'Stomach', "width={$zone_w}&align=right");
        $body_cols[] = new TableColumn('smleftarm', 'Left Arm', "width={$zone_w}&align=right");
        $body_cols[] = new TableColumn('smrightarm', 'Right Arm', "width={$zone_w}&align=right");
        $body_cols[] = new TableColumn('smleftleg', 'Left Leg', "width={$zone_w}&align=right");
        $body_cols[] = new TableColumn('smrightleg', 'Right Leg', "width={$zone_w}&align=right");

        // Body / Generic (only if data exists)
        if ($has_generic_data) {
            $body_cols[] = new TableColumn('smgeneric', 'Body', "width={$zone_w}&align=right");
        }

        // Directions
        $body_cols[] = new TableColumn('smleft', 'Left', "width={$l_w}&align=right&append=" . urlencode('%'));
        $body_cols[] = new TableColumn('smmiddle', 'Middle', "width={$m_w}&align=right&append=" . urlencode('%'));
        $body_cols[] = new TableColumn('smright', 'Right', "width={$r_w}&align=right&append=" . urlencode('%'));

        $tblWeaponstats2 = new Table(
            $body_cols,
            'smweapon',
            'smhits',
            'smweapon',
            true,
            9999,
            'weap_page',
            'weap_sort',
            'weap_sortorder',
            'weaponstats2',
            'desc',
            true
        );

        $numtargetitems = ($result) ? (int)$db->num_rows($result) : 0;
        $tblWeaponstats2->draw($result, $numtargetitems, 95);
        $db->free_result($result);
    }
    if ($hitbox_interactive)
    {
        echo '</div>';
    }
?>
    <br /><br />
<div style="text-align: center; width: 95%;">
    <p class="note"><b>Note:</b> The Weapon Targets table automatically displays the `Neck` and `Body` (Generic) hitgroups when hits are recorded. These hitgroups are supported by Source 2 games, such as Counter-Strike 2</p>
</div>
<?php
    } else {
        if ($result) {
            $db->free_result($result);
        }
    }
?>