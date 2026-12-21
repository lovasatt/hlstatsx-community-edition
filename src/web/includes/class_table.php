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
 * Table
 * Generates an HTML table.
 *
 * @package HLstatsX Community Edition
 * @author Nicholas Hastings (nshastings@gmail.com)
 * @copyright HLstatsX Community Edition
 * @version 2008
 * @access public
 */

#[AllowDynamicProperties]
class Table
{
    /** @var list<TableColumn> */
    public $columns;
    /** @var string */
    public $keycol;
    /** @var string */
    public $sort;
    /** @var string */
    public $sortorder;
    /** @var string */
    public $sort2;
    /** @var int */
    public $page;
    /** @var bool */
    public $showranking;
    /** @var int */
    public $numperpage;
    /** @var string */
    public $var_page;
    /** @var string */
    public $var_sort;
    /** @var string */
    public $var_sortorder;
    /** @var string */
    public $sorthash;
    /** @var bool */
    public $ajax;

    /** @var list<string> */
    public $columnlist;
    /** @var int */
    public $startitem;
    /** @var string */
    public $sort_default_order;

    /** @var int */
    public $maxpagenumbers = 20;

    /**
     * @param list<TableColumn> $columns
     * @param string $keycol
     * @param string $sort_default
     * @param string $sort_default2
     * @param bool $showranking
     * @param int $numperpage
     * @param string $var_page
     * @param string $var_sort
     * @param string $var_sortorder
     * @param string $sorthash
     * @param string $sort_default_order
     * @param bool $ajax
     */
    function __construct($columns, $keycol, $sort_default, $sort_default2,
                    $showranking=false, $numperpage=50, $var_page='page',
                    $var_sort='sort', $var_sortorder='sortorder', $sorthash='',
                    $sort_default_order='desc', $ajax = false)
    {

	global $g_options;
	
	$this->columns = $columns;
	$this->keycol  = $keycol;
	$this->showranking = $showranking;
	$this->numperpage  = $numperpage;
	$this->var_page = $var_page;
	$this->var_sort = $var_sort;
	$this->var_sortorder = $var_sortorder;
	$this->sorthash = $sorthash;
	$this->sort_default_order = $sort_default_order;
        // PHP 8 Fix: Check if key exists
	$this->ajax = ( isset($g_options['playerinfo_tabs']) && $g_options['playerinfo_tabs'] ) ? $ajax : false;

	$this->page = valid_request(intval($_GET[$var_page] ?? 0), true);
	$this->sort = valid_request($_GET[$var_sort] ?? '', false);
	$this->sortorder = valid_request($_GET[$var_sortorder] ?? '', false);

	if ($this->page < 1)
	{
	    $this->page = 1;
	}
	$this->startitem = ($this->page - 1) * $this->numperpage;

	$this->columnlist = array();
        foreach ($columns as $col)
        {
            if ($col->sort != 'no')
            {
                $this->columnlist[] = $col->name;
            }
        }

	if (!in_array($this->sort, $this->columnlist, true))
	{
	    $this->sort = $sort_default;
	}

	if ($this->sortorder != 'asc' && $this->sortorder != 'desc')
	{
	    $this->sortorder = $this->sort_default_order;
	}

	if ($this->sort == $sort_default2)
	{
	    $this->sort2 = $sort_default;
	}
	else
	{
	    $this->sort2 = $sort_default2;
	}
    }

    /**
     * @param mixed $numitems
     * @param int $width
     * @param string $align
     * @return void
     */
    function start($numitems, $width=100, $align='center')
    {
	global $g_options, $game, $realgame, $db;
        $perpage  = max(1, (int)$this->numperpage);
        $numpages = (int)ceil($numitems / $perpage);
?>

<div class="subblock">

<table class="data-table">
    <tr class="data-table-head">
<?php
	$totalwidth = 0;

	if ($this->showranking)
	{
	    $totalwidth += 5;
	    echo "<td style=\"width:5%;text-align:right;\" class=\"fSmall\">Rank</td>\n";
	}

	foreach ($this->columns as $col)
	{
	    $totalwidth += $col->width;
	    echo "<td style=\"width:$col->width%;text-align:$col->align;\" class=\"fSmall\">";
	    if ($col->sort != 'no')
	    {
		echo getSortArrow($this->sort, $this->sortorder, $col->name,
		    $col->title, $this->var_sort, $this->var_sortorder,
		    $this->sorthash);
	    }
	    else
	    {
		echo $col->title;
	    }
	    echo "</td>\n";
	}
?>
    </tr>

<?php
	if ($totalwidth != 100)
	{
	    error("Warning: Column widths do not add to 100%! (=$totalwidth%)", false);
	}

	$rank = ($this->page - 1) * $this->numperpage + 1;

    }

    /**
     * @param mixed $result
     * @param mixed $numitems
     * @param int $width
     * @param string $align
     * @return void
     */
    function draw ($result, $numitems, $width=100, $align='center')
    {
	global $g_options, $game, $realgame, $db;
        $perpage  = max(1, (int)$this->numperpage);
        $numpages = (int)ceil($numitems / $perpage);
?>

<div class="subblock" style="text-align:<?php echo $align; ?>;">

<table class="data-table">

	<tr class="data-table-head">
<?php
	$totalwidth = 0;

	if ($this->showranking)
	{
	    $totalwidth += 5;
	    echo "<td style=\"width:5%;text-align:right;\" class=\"fSmall\">Rank</td>\n";
	}

	foreach ($this->columns as $col)
	{
	    $totalwidth += $col->width;
	    echo "<td style=\"width:$col->width%;text-align:$col->align;\" class=\"fSmall\">";
	    if ($col->sort != 'no')
	    {
		echo getSortArrow($this->sort, $this->sortorder, $col->name,
		    $col->title, $this->var_sort, $this->var_sortorder,
		    $this->sorthash, $this->ajax);
	    }
	    else
	    {
		echo $col->title;
	    }
	    echo "</td>\n";
	}
?>
	</tr>

<?php
	if ($totalwidth != 100)
	{
	    error("Warning: Column widths do not add to 100%! (=$totalwidth%)", false);
	}

	$rank = ($this->page - 1) * $this->numperpage + 1;

	while ($rowdata = $db->fetch_array($result))
	{
	    echo "<tr>\n";
	    $i = 0;

	    if ($this->showranking)
	    {
		$c = ($i % 2) + 1;
		$i++;
		echo "<td style=\"text-align:right;\" class=\"bg$c\">$rank</td>\n";
	    }

	    foreach ($this->columns as $col)
	    {
		$c = ($i % 2) + 1;
		$class = "";

		$cellbody = '';
                
                // PHP 8 Fix: Ensure key exists
                $colval = isset($rowdata[$col->name]) ? $rowdata[$col->name] : null;
                $colval_lower = (!empty($colval)) ? mb_strtolower((string)$colval, 'UTF-8') : '';

		if ($col->align != 'left')
		{
		    $colalign = " style=\"text-align:$col->align;\"";
		}
		else
		{
		    $colalign = "";
		}

		$class = "bg$c";

		if (($col->icon) || ($col->flag))
		{
		    $cellbody = '&nbsp;';
		}

		if ($col->link)
		{
		    if (strpos($col->link, 'javascript:') === false) {
		    $link = str_ireplace('%k', urlencode((string)($rowdata[$this->keycol] ?? '')), $col->link);
		    $cellbody .= "<a href=\"" . hlx_h($g_options['scripturl'] . '?' . $link) . "\">";
		    }
		    else
		    {              
		    $col->link = str_replace('\\\\', '', $col->link);
		    $link      = str_ireplace('%k', rawurlencode((string)($rowdata[$this->keycol] ?? '')), $col->link);
		    $cellbody .= "<a href=\"" . hlx_h($link) . "\">";
		    }
		}

		if ($col->icon)
		{
		    $image = getImage("/$col->icon");
		    if ($image)
		    {
			$cellbody .= '<img src="'.$image['url']. "\" class=\"tableicon\" alt=\"$col->icon\" />";
		    }
		}
		elseif ($col->flag)
		{
		    #$link = ereg_replace("%f", $col->link);
		    if ($g_options['countrydata'] == 1) { 
			if (!isset($rowdata['flag']) || $rowdata['flag'] == '') {
			    $rowdata['flag'] = '0';
			    $alt_text        = 'No Country';
			} else {
			    $alt_text        = hlx_h(ucfirst(mb_strtolower((string)($rowdata['country'] ?? ''), 'UTF-8')));
			}

			$cellbody .= '<img src="' . getFlag($rowdata['flag'])."\" class=\"tableicon\" alt=\"$alt_text\" title=\"$alt_text\" />";
		    }
		    else
		    {
			$col->flag = 'player';
			$cellbody .= '<img src="' . IMAGE_PATH . "/$col->flag.gif\" class=\"tableicon\" alt=\"player\" />";
		    }
		}
		if ($col->type === 'chatmessage') {
		    // Admin-only chat tag, derived from the message_mode column (never from the message text)
		    $chat_mode = (int)($rowdata['message_mode'] ?? 1);
		    if ($chat_mode === 2 || $chat_mode === 3) {
		        $chat_tag_name  = ($chat_mode === 2) ? 'TEAM' : 'SQUAD';
		        $chat_tag_color = ($chat_mode === 2) ? '#2980b9' : '#8e44ad';
		        $cellbody .= '<span title="' . (($chat_mode === 2) ? 'Team' : 'Squad') . ' chat (visible to admins only)" '
		            . 'style="display:inline-block;padding:0 5px;border-radius:3px;font-size:9px;font-weight:bold;'
		            . 'letter-spacing:.5px;line-height:15px;vertical-align:1px;color:#fff;background:' . $chat_tag_color . ';">'
		            . $chat_tag_name . '</span> ';
		    }
		}
		switch ($col->type) {
		    case 'elorank':
                        if (empty($colval)) {
                              $colval = '0';
                        }

			$cellbody .= '<img src="' . IMAGE_PATH  . "/mmranks/" . (int)$colval . ".png\" class=\"tableicon\" alt=\"elorank\" style=\"height:20px;width:50px;\" />";
			break;
		    case 'timestamp':
			$cellbody .= timestamp_to_str($colval);
			break;

		    case 'roleimg':
		    	    $image = getImage("/games/$game/roles/" . $colval_lower);
		    	    $role_name = (is_array($col->fname) && $colval_lower !== '' && isset($col->fname[$colval_lower])) ? (string)$col->fname[$colval_lower] : ucwords(str_replace('_', ' ', (string)$colval));
		    	    // check if image exists for game -- otherwise check realgame
		    	    if ($image)
		    	    {
		    		    $cellbody .= '<img src="' . hlx_h($image['url']) . '" alt="' . hlx_h($role_name) . '" title="' . hlx_h($role_name) . '" />&nbsp;';
		    	    }
		    	    elseif (!empty($realgame) && ($image = getImage("/games/$realgame/roles/" . $colval_lower)))
		    	    {
		    	        $cellbody .= '<img src="' . hlx_h($image['url']) . '" alt="' . hlx_h($role_name) . '" title="' . hlx_h($role_name) . '" />&nbsp;';
		    	    }
		    	    
		    	    $cellbody .= '<b>' . hlx_h($role_name) . '</b>';
		    	    break;
		      
		    case 'weaponimg':
                        // Check if game has the image -- if not, failback to real game.  If not, no image.
                        // PHP 8 Fix: Safe ternary operator priority
                        $fname_val = hlx_h((!empty($col->fname) && isset($col->fname[$colval_lower])) ? $col->fname[$colval_lower] : ucwords(str_replace('_', ' ', (string)$colval)));
			$image = getImage("/games/$game/weapons/" . $colval_lower);
			if ($image)
			{
			    $cellbody .= '<img src="' . $image['url'] . '" ' . $image['size'] . ' alt="' . $fname_val . '" title="' . $fname_val . '" />';
			}
			elseif (!empty($realgame) && $image = getImage("/games/$realgame/weapons/" . $colval_lower))
			{
			    $cellbody .= '<img src="' . $image['url'] . '" ' . $image['size'] . ' alt="' . $fname_val . '" title="' . $fname_val . '" />';
			}
			else
			{
			    $cellbody .= '<b>' . $fname_val . '</b>';
			}
			break;

		    case 'bargraph':
			$cellbody .= '<meter min="0" max="100" low="25" high="50" optimum="75" value="'.(float)$colval.'"></meter>';
			break;
                    case 'heatmap':
                        $heatmap = getImage("/games/$game/heatmaps/$colval-kill");
                        $heatmapthumb = getImage("/games/$game/heatmaps/$colval-kill-thumb");
                        if ($heatmap && $heatmapthumb) {
                            $base_img_path = defined('IMAGE_PATH') ? IMAGE_PATH : 'hlstatsimg';
                            $fs_manifest_dir = is_dir($base_img_path) ? realpath($base_img_path) : realpath(dirname(__DIR__) . '/' . $base_img_path);
                            $web_manifest = ($fs_manifest_dir) ? $fs_manifest_dir . "/games/$game/heatmaps/{$colval}_sections.json" : '';
                            $sub_layers = array();

                            if (!empty($web_manifest) && is_file($web_manifest)) {
                                $raw_sec = @file_get_contents($web_manifest);
                                if ($raw_sec) {
                                    $decoded = json_decode($raw_sec, true);
                                    $sec_list = is_array($decoded) ? $decoded : [];
                                    foreach ($sec_list as $sItem) {
                                        $sSuffix = (string)($sItem['suffix'] ?? '');
                                        if ($sSuffix === '') continue; // Skip default layer as primary anchor
                                        $sTitle = (string)($sItem['title'] ?? ucfirst(trim($sSuffix, '_')) . ' Level');
                                        $sub_img = getImage("/games/$game/heatmaps/{$colval}{$sSuffix}-kill");
                                        if ($sub_img && !empty($sub_img['url'])) {
                                            $sub_layers[] = array(
                                                'url'   => $sub_img['url'],
                                                'title' => "Heatmap: $colval ($sTitle)"
                                            );
                                        }
                                    }
                                }
                            }

                            $has_gallery = !empty($sub_layers);
                            $gallery_attr = $has_gallery ? ' data-gallery="heatmap-' . htmlspecialchars((string)$colval, ENT_QUOTES, 'UTF-8') . '"' : '';

                            $primary_layer_title = '';
                            // $sec_list may be empty at runtime (decoded JSON); PHPStan cannot see that
                            // @phpstan-ignore empty.variable
                            if ($has_gallery && !empty($sec_list)) {
                                foreach ($sec_list as $sItem) {
                                    if (($sItem['suffix'] ?? '') === '') {
                                        $primary_layer_title = !empty($sItem['title'])
                                            ? (string)$sItem['title'] 
                                            : 'Default Level';
                                        break;
                                    }
                                }
                            }

                            $main_title = ($has_gallery && $primary_layer_title !== '') 
                                ? "Heatmap: $colval ($primary_layer_title)" 
                                : "Heatmap: $colval";

                            $cellbody .= "<span style=\"text-align: center;\">"
                                      . "<a href=\"" . hlx_h($heatmap['url']) . "\" class=\"glightbox\"$gallery_attr data-glightbox=\"title: " . htmlspecialchars($main_title, ENT_QUOTES, 'UTF-8') . "\">"
                                      . "<img width=\"20\" height=\"16\" src=\"" . hlx_h($heatmapthumb['url']) . "\" alt=\"" . hlx_h($colval) . "\" />"
                                      . "</a>";

                            // Hidden secondary slides for GLightbox carousel
                            foreach ($sub_layers as $layer) {
                                $cellbody .= "<a href=\"" . hlx_h($layer['url']) . "\" class=\"glightbox\"$gallery_attr data-glightbox=\"title: " . htmlspecialchars($layer['title'], ENT_QUOTES, 'UTF-8') . "\" style=\"display:none;\"></a>";
                            }

                            $cellbody .= "</span>";
                        } else {
                            $cellbody .= "&nbsp;";
                        }
                        break;
		    default:
			if ($this->showranking && $rank == 1 && $i == 1)
			    $cellbody .= '<b>';
                        if ((is_numeric($colval)) && ($colval >= 1000))
                            $colval = number_format((float)$colval);
                        // PHP 8 Fix: Ensure string for htmlspecialchars
			    $colval = nl2br(hlx_h($colval));

		        if ($col->embedlink == 'yes')
			    {
			    $colval = preg_replace_callback('/%A%(https?:\/\/[^ %"\'<>]+)%/i', function ($m) {
		    	    return '<a href="' . $m[1] . '" rel="noopener noreferrer">';
			}, $colval);
			$colval = str_replace('%/A%', '</a>', (string)$colval);
		        }
			$cellbody .= $colval;
			    if ($this->showranking && $rank == 1 && $i == 1)
				$cellbody .= '</b>';
			    break;
		}

		if ($col->link)
		{
		    $cellbody .= '</a>';
		}

		if ($col->append)
		{
		    $cellbody .= $col->append;
		}
		
		if ($col->skill_change) {
		    if (!isset($rowdata['last_skill_change']) || $rowdata['last_skill_change'] == '')
			$rowdata['last_skill_change'] = 0;
		    if ($rowdata['last_skill_change'] == 0)
			$cellbody .= "&nbsp;<img src=\"" . IMAGE_PATH
			    . "/t1.gif\" alt=\"".$rowdata['last_skill_change']." Points\" />";
		    elseif ($rowdata['last_skill_change'] > 0)
			$cellbody .= "&nbsp;<img src=\"" . IMAGE_PATH
			    . "/t0.gif\" alt=\"".$rowdata['last_skill_change']." Points\" />";
		    elseif ($rowdata['last_skill_change'] < 0)
			$cellbody .= "&nbsp;<img src=\"" . IMAGE_PATH
			    . "/t2.gif\" alt=\"".$rowdata['last_skill_change']." Points\" />";
		}
		
		echo "<td$colalign class=\"$class\">"
			. $cellbody
			. "</td>\n";
		$i++;
	    }

	    echo "</tr>\n\n";

            $rank++;
        }

        $db->free_result($result);
?>
    </table>
</div><br /><br />
<?php
	if ($numpages > 1)
	{
?>
<div class="subblock" style="text-align:right;">
    <span style="text-align:right;">
<?php
	    echo 'Page: ';

	    $start = $this->page - intval($this->maxpagenumbers / 2);
	    if ($start < 1) $start=1;

	    $end = $numpages;
	    if ($end > $this->maxpagenumbers + $start-1)
		$end = $this->maxpagenumbers + $start-1;

	    if ($end - $start + 1 < $this->maxpagenumbers)
		$start = $end - $this->maxpagenumbers + 1;

	    if ($start < 1) $start=1;

	    if ($start > 1)
	    {
		if ($start > 2)
		    $this->_echoPageNumber(1, "First page", "", " ...");
		else
		    $this->_echoPageNumber(1, 1);
	    }

	    for ($i=$start; $i <= $end; $i++)
	    {
		if ($i == $this->page)
		{
		    echo "<b>$i</b> ";
		}
		else
		{
		    $this->_echoPageNumber($i, $i);
		}

		if ($i == $end && $i < $numpages)
		{
		    if ($i < $numpages - 1)
			$this->_echoPageNumber($numpages, "Last page", "... ");
		    else
			$this->_echoPageNumber($numpages, $numpages);
		}
	    }
	?>
    </span>
</div><br /><br />
<?php
	}
    }

    /**
     * @param int $number
     * @param string|int $label
     * @param string $prefix
     * @param string $postfix
     * @return void
     */
    function _echoPageNumber ($number, $label, $prefix='', $postfix='')
    {
	global $g_options;

        echo "$prefix<a href=\"" . hlx_h($g_options['scripturl'] ?? 'hlstats.php') . '?'
            . makeQueryString($this->var_page, $number);
	if ($this->sorthash)
	    echo "#$this->sorthash";
	
	if ($this->ajax)
	    echo "\" onclick=\"Tabs.refreshTab({'" . $this->var_page . "': " . $number . "}); return false;";
	echo "\">$label</a>$postfix ";
    }
}


//
// TableColumn
//
// Data structure for the properties of a column in a Table
//

#[AllowDynamicProperties]
class TableColumn
{
    /** @var string */
    public $name;
    /** @var string */
    public $title;

    /** @var string */
    public $align = 'left';
    /** @var int|numeric-string */
    public $width = 20;
    /** @var string|null */
    public $icon;
    /** @var string|null */
    public $mmrank;
    /** @var string|null */
    public $link;
    /** @var string */
    public $sort = 'yes';
    /** @var string|null */
    public $append;
    /** @var string */
    public $type = 'text';
    /** @var string */
    public $embedlink = 'no';
    /** @var string|null */
    public $flag;
    /** @var string|null */
    public $skill_change;
    /** @var string|null */
    public $heatmap;
    /** @var array<string, string>|null */
    public $fname;

    /**
     * @param string $name
     * @param string $title
     * @param string|null $attrs
     * @param array<string, string>|null $fname
     */
    function __construct($name, $title, $attrs="", $fname=null)
    {
	$this->name = $name;
	$this->title= $title;

	$allowed_attrs = array(
	    'align',
	    'width',
	    'icon',
	    'mmrank',
	    'link',
	    'sort',
	    'append',
	    'type',
	    'embedlink',
	    'flag',
	    'skill_change',
	    'heatmap'
	);

        // PHP 8 Fix: Ensure string passed to parse_str
	parse_str((string)($attrs ?? ''), $attr_vars);

	foreach ($allowed_attrs as $a)
	{
	    if (isset($attr_vars[$a]))
	    {
		$this->$a = mystripslashes($attr_vars[$a]);
	    }
	}

	$this->fname = $fname;
    }
}
