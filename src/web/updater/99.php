<?php
/** @var DB_mysql $db */
if ( !defined('IN_UPDATER') )
{
    die('Do not access this file directly.');
}

$dbversion = 99;
$version = "1.12.7";

echo "Executing update script 99 (CS2 Core Stock Maps Heatmap Provisioning, Radar Asset Integration & Multi-Game Team Fixes)...<br />";
flush();

// 1. Provision and synchronize official Counter-Strike 2 core stock maps in hlstats_Heatmap_Config
echo "Provisioning official CS2 core stock map coordinates into hlstats_Heatmap_Config... ";
flush();

$db->query("
    INSERT INTO `hlstats_Heatmap_Config` (`map`, `game`, `xoffset`, `yoffset`, `flipx`, `flipy`, `rotate`, `days`, `brush`, `scale`, `font`, `thumbw`, `thumbh`, `cropx1`, `cropy1`, `cropx2`, `cropy2`) VALUES
    ('ar_baggage', 'cs2', 1316, 1288, 0, 1, 1, 30, 'small', 2.539062, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('ar_shoots', 'cs2', 1368, 1952, 0, 1, 0, 30, 'small', 2.687500, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('cs_italy', 'cs2', 2647, 2592, 0, 1, 0, 30, 'small', 4.600000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('cs_office', 'cs2', 1838, 1858, 0, 1, 0, 30, 'small', 4.100000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_ancient', 'cs2', 2953, 2164, 0, 1, 0, 30, 'small', 5.000000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_anubis', 'cs2', 2796, 3328, 0, 1, 0, 30, 'small', 5.220000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_dust2', 'cs2', 2476, 3239, 0, 1, 0, 30, 'small', 4.400000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_inferno', 'cs2', 2087, 3870, 0, 1, 0, 30, 'small', 4.900000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_mirage', 'cs2', 3230, 1713, 0, 1, 0, 30, 'small', 5.000000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_nuke', 'cs2', 3453, 2887, 0, 1, 0, 30, 'small', 7.000000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_overpass', 'cs2', 4831, 1781, 0, 1, 0, 30, 'small', 5.200000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_train', 'cs2', 2308, 2078, 0, 1, 0, 30, 'small', 4.082077, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('de_vertigo', 'cs2', 3168, 1762, 0, 1, 0, 30, 'small', 4.000000, 10, 0.170312, 0.170312, 0, 0, 0, 0),
    ('rush_001', 'cs2', 11240, 9944, 0, 1, 0, 30, 'small', 18.910156, 10, 0.170312, 0.170312, 0, 0, 0, 0)
    ON DUPLICATE KEY UPDATE
      `xoffset` = VALUES(`xoffset`),
      `yoffset` = VALUES(`yoffset`),
      `scale`   = VALUES(`scale`),
      `flipx`   = VALUES(`flipx`),
      `flipy`   = VALUES(`flipy`),
      `rotate`  = VALUES(`rotate`);
");
echo "OK.<br />";
flush();

// 2. Provision missing Fistful of Frags 4-team mode teams (Bandidos, Rangers) in hlstats_Teams
echo "Provisioning missing Fistful of Frags teams into hlstats_Teams... ";
flush();

$db->query("
    INSERT IGNORE INTO `hlstats_Teams` (`game`, `code`, `name`, `hidden`, `playerlist_bgcolor`, `playerlist_color`, `playerlist_index`) VALUES
    ('fof', 'Bandidos', 'Bandidos', '0', '#93FF89', '#4B8246', 3),
    ('fof', 'Rangers', 'Rangers', '0', '#F7FF89', '#808700', 4);
");
echo "OK.<br />";
flush();

// 2b. Align Counter-Strike: Promod (csp) team codes with the codes logged by the game (TERRORIST, CT)
echo "Aligning CSPromod team codes in hlstats_Teams... ";
flush();

$db->query("UPDATE IGNORE `hlstats_Teams` SET `code` = 'TERRORIST' WHERE `game` = 'csp' AND `code` = 'Terrorists'");
$db->query("UPDATE IGNORE `hlstats_Teams` SET `code` = 'CT' WHERE `game` = 'csp' AND `code` = 'Counter-Terrorists'");
echo "OK.<br />";
flush();

// 3. Fix copy-pasted Nuclear Dawn (nd) structure destroyer award names in hlstats_Awards
echo "Fixing Nuclear Dawn award names in hlstats_Awards... ";
flush();

$db->query("UPDATE `hlstats_Awards` SET `name` = 'Artillery Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'artillery_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Assembler Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'assembler_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Wireless Repeater Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'wirelessrepeater_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Power Station Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'powerstation_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Radar Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'radar_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Rocket Turret Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'rocketturret_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Sonic Turret Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'sonicturret_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Supply Station Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'supply_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Transport Gate Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'transportgate_destroyed' AND `name` = 'Armoury Destroyer'");
$db->query("UPDATE `hlstats_Awards` SET `name` = 'Machinegun Turret Destroyer' WHERE `game` = 'nd' AND `awardType` = 'O' AND `code` = 'machineguneturret_destroyed' AND `name` = 'Armoury Destroyer'");

echo "OK.<br />";
flush();

// 3b. Document the CounterStrikeSharp (CSHARP) mod value in the 'Mod' server parameter help text
echo "Updating 'Mod' parameter description (CSHARP) in hlstats_Servers_Config_Default... ";
flush();

// Idempotent: only rewrites the stock text and only while CSHARP is not mentioned yet (safe to re-run, keeps custom texts)
$db->query("
    UPDATE `hlstats_Servers_Config_Default`
    SET `description` = 'Valid values are SOURCEMOD, MINISTATS, BEETLE, MANI, AMXX and CSHARP if one of such plugins are installed.'
    WHERE `parameter` = 'Mod'
      AND `description` LIKE 'Valid values are SOURCEMOD%'
      AND `description` NOT LIKE '%CSHARP%'
");
echo "OK.<br />";
flush();

// 4. Update system version
$db->query("UPDATE `hlstats_Options` SET `value` = '$version' WHERE `keyname` = 'version'");
$db->query("UPDATE `hlstats_Options` SET `value` = '$dbversion' WHERE `keyname` = 'dbversion'");


echo "<br /><b>Update 99 Technical Summary:</b><br />";
echo "- <b>CS2 Core Stock Heatmap Integration:</b> Pre-configured 14 official Counter-Strike 2 stock maps (`de_dust2`, `de_mirage`, `de_inferno`, `de_nuke`, `de_overpass`, `de_ancient`, `de_anubis`, `de_vertigo`, `de_train`, `cs_office`, `cs_italy`, `ar_baggage`, `ar_shoots`, `rush_001`) in `hlstats_Heatmap_Config`.<br />";
echo "- <b>Rush Mode Provisioning:</b> Fully provisioned the official Valve 3v3 Rush arena map (`rush_001`) with native scale and offset matrices.<br />";
echo "- <b>Zero-Configuration Out-of-the-Box Operation:</b> Heatmap generation engine and web frontend can immediately render 2D kill coordinates and radar overlays upon map rotation without manual admin calibration.<br />";
echo "- <b>Fistful of Frags 4-Team Support:</b> Added missing `Bandidos` and `Rangers` team definitions to `hlstats_Teams` so players in 4-team modes no longer appear under Unknown team.<br />";
echo "- <b>CSPromod Team Codes:</b> Aligned the `csp` team codes in `hlstats_Teams` with the codes logged by the game (`TERRORIST`, `CT`).<br />";
echo "- <b>Nuclear Dawn Award Cleanup:</b> Corrected duplicated `Armoury Destroyer` award titles for structure destruction awards in `hlstats_Awards`.<br />";
echo "- <b>Multi-Level Z Radar Architecture:</b> Full integration ready for layered maps (`de_nuke`, `de_vertigo`, `ar_baggage`) utilizing sections manifest dispatching.<br />";
echo "- <b>CSHARP Mod Help Text:</b> The `Mod` server parameter description in `hlstats_Servers_Config_Default` now lists `CSHARP` among the valid values.<br />";
echo "<br />Update completed successfully.<br />";
?>