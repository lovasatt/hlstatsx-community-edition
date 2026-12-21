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

declare(strict_types=1);

define('IN_HLSTATS', true);

@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
@set_time_limit(15);

if (ob_get_level() === 0) {
    ob_start();
}

$hlxtg_method = (isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']))
    ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if ($hlxtg_method !== 'GET' && $hlxtg_method !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Resource-Policy: cross-origin');
    header('Access-Control-Allow-Origin: *');
    header('Vary: Accept-Encoding');
    header('X-Robots-Tag: noindex');
}

$hlxtg_raw_ims = (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && is_string($_SERVER['HTTP_IF_MODIFIED_SINCE']))
    ? substr($_SERVER['HTTP_IF_MODIFIED_SINCE'], 0, 64) : '';

foreach ($_SERVER as $key => $entry) {
    if ($key !== 'HTTP_COOKIE' && is_string($entry)) {
        $search_pattern  = array('/<script>/i', '/<\/script>/i', '/[^A-Za-z0-9.\-\/=:;_?#&~%]/');
        $replace_pattern = array('', '', '');
        $entry = preg_replace($search_pattern, $replace_pattern, $entry);
        if ($entry === null) {
            $entry = '';
        }

        if ($key === 'PHP_SELF') {
            $last_segment = strrchr($entry, '/');
            if ($last_segment !== false) {
                if (($last_segment !== '/hlstats.php') &&
                    ($last_segment !== '/trend_graph.php') &&
                    ($last_segment !== '/card.php') &&
                    (!preg_match('/^\/card-[0-9]+\.png$/i', $last_segment)) &&
                    ($last_segment !== '/show_graph.php') &&
                    ($last_segment !== '/sig.php') &&
                    ($last_segment !== '/sig2.php') &&
                    (!preg_match('/^\/sig-[0-9]+(-[a-z0-9]+)?\.png$/i', $last_segment)) &&
                    ($last_segment !== '/index.php') &&
                    ($last_segment !== '/status.php') &&
                    ($last_segment !== '/top10.php') &&
                    ($last_segment !== '/config.php') &&
                    ($last_segment !== '/') &&
                    ($entry !== '')) {
                    $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $host = (string)preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_host)[0]));
                    if ($host === '') {
                        $host = 'localhost';
                    }
                    $f_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) : '';
                    $is_ssl = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                        || ($f_proto === 'https')
                        || (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"') !== false);
                    $proto = $is_ssl ? 'https' : 'http';
                    $base_dir = rtrim(str_replace('\\', '/', dirname($entry)), '/');
                    header('Location: ' . $proto . '://' . $host . $base_dir . '/hlstats.php');
                    exit;
                }
            }
        }
        $_SERVER[$key] = $entry;
    }
}

require('config.php');
require(INCLUDE_PATH . '/class_db.php');
require(INCLUDE_PATH . '/functions.php');

$db_classname = 'DB_' . DB_TYPE;
if (class_exists($db_classname)) {
    /** @var DB_mysql $db */
    $db = new $db_classname(DB_ADDR, DB_USER, DB_PASS, DB_NAME, DB_PCONNECT);
} else {
    http_response_code(500);
    exit;
}

$g_options = getOptions();

function hlxtg_clean_buffers(): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function hlxtg_fail(int $code): never
{
    hlxtg_clean_buffers();
    http_response_code($code);
    if ($code === 503) {
        header('Retry-After: 2');
    }
    exit;
}

function hlxtg_send_png(string $file, int $max_age, string $raw_ims): void
{
    $mtime = (int)@filemtime($file);
    $size  = (int)@filesize($file);
    if ($mtime <= 0 || $size <= 0) {
        return;
    }
    $etag = '"' . dechex($mtime) . '-' . dechex($size) . '"';
    $inm  = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) : '';
    $ims  = ($raw_ims !== '') ? (int)@strtotime($raw_ims) : 0;

    hlxtg_clean_buffers();
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    header('Cache-Control: public, max-age=' . max(1, $max_age));

    if (($inm !== '' && strpos($inm, $etag) !== false) || ($ims > 0 && $ims >= $mtime)) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . $size);
    readfile($file);
    exit;
}

function hlxtg_serve_cached(string $file, int $ttl, string $raw_ims, bool $allow_stale): void
{
    if (!is_file($file)) {
        return;
    }
    $age = time() - (int)@filemtime($file);
    if ($age < $ttl) {
        hlxtg_send_png($file, $ttl - $age, $raw_ims);
    } elseif ($allow_stale) {
        hlxtg_send_png($file, 30, $raw_ims);
    }
}

function hlxtg_atomic_write(string $file, string $data): bool
{
    $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($tmp, $data, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

function hlxtg_gc(string $cache_dir): void
{
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    }
    $now = time();
    $files = array();
    foreach (array('trend_*.png', 'trend_*.lock', 'trend_*.tmp') as $pattern) {
        $g = @glob($cache_dir . '/' . $pattern);
        if (is_array($g)) {
            $files = array_merge($files, array_slice($g, 0, 2000));
        }
    }
    foreach ($files as $f) {
        $mt = (int)@filemtime($f);
        $cutoff = (substr($f, -4) === '.tmp') ? 3600 : 604800;
        if ($mt > 0 && ($now - $mt) > $cutoff) {
            @unlink($f);
        }
    }
}

/**
 * Minimal GD port of the parts of the former pChart 1.27 library that the
 * player trend graph used. The drawing algorithms (automatic scaling, grid,
 * gradient, cubic spline, filled curve, shadow, legend, anti-aliased pixels)
 * are kept one-to-one, so the rendered image is identical to the old output.
 */
final class HlxTrendChart
{
    private \GdImage $pic;
    private int $xSize;
    private int $ySize;

    private int $gx1 = 0;
    private int $gy1 = 0;
    private int $gx2 = 0;
    private int $gy2 = 0;

    private float $vMin = 0.0;
    private float $vMax = 0.0;
    private int $divisions = 2;
    private float $divisionHeight = 1.0;
    private float $divisionRatio = 1.0;
    private float $divisionWidth = 1.0;
    private int $dataCount = 0;

    private string $fontName = '';
    private int $fontSize = 7;
    private bool $ttf = false;

    private bool $shadow = false;
    private int $shX = 1;
    private int $shY = 1;
    private int $shR = 60;
    private int $shG = 60;
    private int $shB = 60;
    private float $shAlpha = 50.0;
    private int $shBlur = 0;

    /** @var array<int, array{0: int, 1: int, 2: int}> */
    private array $palette = array(
        0 => array(188, 224, 46),
        1 => array(224, 100, 46),
        2 => array(224, 214, 46),
        3 => array(46, 151, 224),
        4 => array(176, 46, 224),
        5 => array(224, 46, 117),
        6 => array(92, 224, 46),
        7 => array(224, 176, 46),
    );

    public function __construct(int $width, int $height, string $fontPath)
    {
        $pic = imagecreatetruecolor(max(1, $width), max(1, $height));
        if (!($pic instanceof \GdImage)) {
            throw new \RuntimeException('GD image could not be created');
        }
        $this->pic = $pic;
        $this->xSize = $width;
        $this->ySize = $height;
        $this->fontName = $fontPath;
        $this->ttf = ($fontPath !== '' && function_exists('imagettftext') && function_exists('imageftbbox'));

        // Same as the original: white canvas flagged as the transparent colour
        $white = $this->alloc(255, 255, 255);
        imagefilledrectangle($this->pic, 0, 0, $width, $height, $white);
        imagecolortransparent($this->pic, $white);
    }

    public function image(): \GdImage
    {
        return $this->pic;
    }

    public function setFontSize(int $size): void
    {
        $this->fontSize = $size;
    }

    public function setShadow(int $x, int $y, int $r, int $g, int $b, int $alpha, int $blur): void
    {
        $this->shadow = true;
        $this->shX = $x;
        $this->shY = $y;
        $this->shR = $r;
        $this->shG = $g;
        $this->shB = $b;
        $this->shAlpha = (float)$alpha;
        $this->shBlur = $blur;
    }

    public function clearShadow(): void
    {
        $this->shadow = false;
    }

    public function setPaletteColor(int $id, int $r, int $g, int $b): void
    {
        $this->palette[$id] = array(max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }

    public function setGraphArea(int $x1, int $y1, int $x2, int $y2): void
    {
        $this->gx1 = $x1;
        $this->gy1 = $y1;
        $this->gx2 = $x2;
        $this->gy2 = $y2;
    }

    public function drawBackground(int $r, int $g, int $b): void
    {
        imagefilledrectangle($this->pic, 0, 0, $this->xSize, $this->ySize, $this->alloc($r, $g, $b));
    }

    /**
     * Graph area gradient that gets lighter from top to bottom
     * (pChart drawGraphAreaGradient with a negative decay).
     */
    public function drawGraphAreaGradient(int $r, int $g, int $b, int $steps): void
    {
        $r = max(0, min(255, $r));
        $g = max(0, min(255, $g));
        $b = max(0, min(255, $b));

        $x1 = $this->gx1 + 1;
        $x2 = $this->gx2 - 1;
        $y1 = $this->gy1 + 1;
        $y2 = $this->gy2;

        $yStep = ($y2 - $y1 - 2) / $steps;
        $yi1 = (float)$y1;
        $yi2 = $y1 + $yStep;
        for ($i = $steps; $i >= 0; $i--) {
            $r++;
            $g++;
            $b++;
            imagefilledrectangle($this->pic, (int)round($x1), (int)round($yi1), (int)round($x2), (int)round($yi2), $this->alloc($r, $g, $b));
            $yi1 += $yStep;
            $yi2 += $yStep;
            if ($yi2 >= $y2) {
                $yi2 = $y2 - 1;
            }
        }
    }

    /**
     * Centered text inside a box (pChart drawTextBox, ALIGN_CENTER, no shadow).
     */
    public function drawTextBoxCentered(int $x1, int $y1, int $x2, int $y2, string $text, int $r, int $g, int $b): void
    {
        $pos = $this->bbox($text, 0);
        $textWidth = $pos[2] - $pos[0];
        $textHeight = $pos[5] - $pos[3];
        $areaWidth = $x2 - $x1;
        $areaHeight = $y2 - $y1;

        $x = $x1 + ($areaWidth / 2) - ($textWidth / 2);
        $y = $y1 + ($areaHeight / 2) - ($textHeight / 2);

        $this->text($x, $y, 0, $this->alloc($r, $g, $b), $text);
    }

    /**
     * Compute the automatic Y scale (pChart drawScale, SCALE_NORMAL).
     *
     * @param list<float> $values
     */
    private function computeScale(array $values): void
    {
        $vMin = $values[0];
        $vMax = $values[0];
        foreach ($values as $value) {
            if ($vMax < $value) {
                $vMax = $value;
            }
            if ($vMin > $value) {
                $vMin = $value;
            }
        }

        $vMaxInt = (int)preg_replace('/\.[0-9]+/', '', (string)$vMax);
        if ($vMax > $vMaxInt) {
            $vMax = (float)($vMaxInt + 1);
        }

        if ($vMax == $vMin) {
            if ($vMax >= 0) {
                $vMax++;
            } else {
                $vMin--;
            }
        }

        $divisions = null;
        $scale = 1;
        $factor = 1.0;
        $minDivHeight = 25;
        $maxDivs = ($this->gy2 - $this->gy1) / $minDivHeight;

        if ($vMin == 0 && $vMax == 0) {
            $vMin = 0.0;
            $vMax = 2.0;
            $scale = 1;
            $divisions = 2;
        } elseif ($maxDivs > 1) {
            $scaleOk = false;
            for ($guard = 0; !$scaleOk && $guard < 200; $guard++) {
                $scale1 = ($vMax - $vMin) / $factor;
                $scale2 = ($vMax - $vMin) / $factor / 2;

                if ($scale1 > 1 && $scale1 <= $maxDivs) {
                    $scaleOk = true;
                    $divisions = (int)floor($scale1);
                    $scale = 1;
                }
                if ($scale2 > 1 && $scale2 <= $maxDivs && !$scaleOk) {
                    $scaleOk = true;
                    $divisions = (int)floor($scale2);
                    $scale = 2;
                }
                if (!$scaleOk) {
                    if ($scale2 > 1) {
                        $factor = $factor * 10;
                    }
                    if ($scale2 < 1) {
                        $factor = $factor / 10;
                    }
                }
            }

            if (floor($vMax / $scale / $factor) != $vMax / $scale / $factor) {
                $gridId = floor($vMax / $scale / $factor) + 1;
                $vMax = $gridId * $scale * $factor;
                $divisions = (int)$divisions + 1;
            }

            if (floor($vMin / $scale / $factor) != $vMin / $scale / $factor) {
                $gridId = floor($vMin / $scale / $factor);
                $vMin = $gridId * $scale * $factor;
                $divisions = (int)$divisions + 1;
            }
        } else {
            $scale = 1;
        }

        if ($divisions === null) {
            $divisions = 2;
        }
        if ($scale == 1 && $divisions % 2 == 1) {
            $divisions--;
        }
        if ($divisions < 1) {
            $divisions = 1;
        }

        $this->vMin = (float)$vMin;
        $this->vMax = (float)$vMax;
        $this->divisions = $divisions;

        $dataRange = $this->vMax - $this->vMin;
        if ($dataRange == 0) {
            $dataRange = .1;
        }

        $this->divisionHeight = ($this->gy2 - $this->gy1) / $this->divisions;
        $this->divisionRatio = ($this->gy2 - $this->gy1) / $dataRange;
        $this->dataCount = count($values);
        $this->divisionWidth = ($this->gx2 - $this->gx1) / max(1, $this->dataCount - 1);
    }

    /**
     * Draw one scale (axes, ticks, labels, axis caption).
     *
     * @param list<float>  $values   series used for the automatic scaling
     * @param list<string> $labels   X axis labels ('' = tick only)
     */
    public function drawScale(array $values, array $labels, string $axisName, string $unit, int $r, int $g, int $b, bool $rightScale): void
    {
        $textColor = $this->alloc($r, $g, $b);

        $this->line($this->gx1, $this->gy1, $this->gx1, $this->gy2, $r, $g, $b);
        $this->line($this->gx1, $this->gy2, $this->gx2, $this->gy2, $r, $g, $b);

        $this->computeScale($values);

        $yPos = (float)$this->gy2;
        $xMin = null;
        for ($i = 1; $i <= $this->divisions + 1; $i++) {
            if ($rightScale) {
                $this->line($this->gx2, $yPos, $this->gx2 + 5, $yPos, $r, $g, $b);
            } else {
                $this->line($this->gx1, $yPos, $this->gx1 - 5, $yPos, $r, $g, $b);
            }

            $value = $this->vMin + ($i - 1) * (($this->vMax - $this->vMin) / $this->divisions);
            $value = round($value);
            $label = $value . $unit;

            $pos = $this->bbox($label, 0);
            $textWidth = $pos[2] - $pos[0];

            if ($rightScale) {
                $this->text($this->gx2 + 10, $yPos + ($this->fontSize / 2), 0, $textColor, $label);
                if ($xMin === null || $xMin < $this->gx2 + 15 + $textWidth) {
                    $xMin = $this->gx2 + 15 + $textWidth;
                }
            } else {
                $this->text($this->gx1 - 10 - $textWidth, $yPos + ($this->fontSize / 2), 0, $textColor, $label);
                if ($xMin === null || $xMin > $this->gx1 - 10 - $textWidth) {
                    $xMin = $this->gx1 - 10 - $textWidth;
                }
            }

            $yPos = $yPos - $this->divisionHeight;
        }

        // Y axis caption
        if ($axisName !== '') {
            $pos = $this->bbox($axisName, 90);
            $textHeight = abs($pos[1]) + abs($pos[3]);
            $textTop = (($this->gy2 - $this->gy1) / 2) + $this->gy1 + ($textHeight / 2);
            $xMin = (float)($xMin ?? 0);

            if ($rightScale) {
                $this->text($xMin + $this->fontSize, $textTop, 90, $textColor, $axisName);
            } else {
                $this->text($xMin - $this->fontSize, $textTop, 90, $textColor, $axisName);
            }
        }

        // Horizontal axis: a tick for every data point, a label where one is set
        $xPos = (float)$this->gx1;
        foreach ($labels as $label) {
            $this->line(floor($xPos), $this->gy2, floor($xPos), $this->gy2 + 5, $r, $g, $b);

            if ($label !== '') {
                $pos = $this->bbox($label, 0);
                $textWidth = abs($pos[2]) + abs($pos[0]);
                $this->text((int)(floor($xPos) - floor($textWidth / 2)), $this->gy2 + 18, 0, $textColor, $label);
            }

            $xPos = $xPos + $this->divisionWidth;
        }
    }

    /**
     * Grid lines of the last drawn scale (pChart drawGrid, no mosaic).
     */
    public function drawGrid(int $r, int $g, int $b): void
    {
        $yPos = $this->gy2 - $this->divisionHeight;
        for ($i = 1; $i <= $this->divisions; $i++) {
            if ($yPos > $this->gy1 && $yPos < $this->gy2) {
                $this->dottedLine($this->gx1, $yPos, $this->gx2, $yPos, 1, $r, $g, $b);
            }
            $yPos = $yPos - $this->divisionHeight;
        }

        $xPos = $this->gx1 + $this->divisionWidth;
        $colCount = $this->dataCount - 2;
        for ($i = 1; $i <= $colCount; $i++) {
            if ($xPos > $this->gx1 && $xPos < $this->gx2) {
                $this->dottedLine(floor($xPos), $this->gy1, floor($xPos), $this->gy2, 1, $r, $g, $b);
            }
            $xPos = $xPos + $this->divisionWidth;
        }
    }

    /**
     * Natural cubic spline coefficients as used by pChart (1-based arrays).
     *
     * @param list<float> $values
     * @return array{0: array<int, float>, 1: array<int, float>, 2: int}
     */
    private function splineSetup(array $values): array
    {
        $xIn = array(0 => 0.0);
        $yIn = array(0 => 0.0);
        $index = 1;
        foreach ($values as $value) {
            $xIn[$index] = (float)$index;
            $yIn[$index] = $value;
            $index++;
        }
        $index--;

        $yt = array(0 => 0.0, 1 => 0.0);
        $u = array(1 => 0.0);
        for ($i = 2; $i <= $index - 1; $i++) {
            $sig = ($xIn[$i] - $xIn[$i - 1]) / ($xIn[$i + 1] - $xIn[$i - 1]);
            $p = $sig * $yt[$i - 1] + 2;
            $yt[$i] = ($sig - 1) / $p;
            $u[$i] = ($yIn[$i + 1] - $yIn[$i]) / ($xIn[$i + 1] - $xIn[$i]) - ($yIn[$i] - $yIn[$i - 1]) / ($xIn[$i] - $xIn[$i - 1]);
            $u[$i] = (6 * $u[$i] / ($xIn[$i + 1] - $xIn[$i - 1]) - $sig * $u[$i - 1]) / $p;
        }

        $qn = 0.0;
        $un = 0.0;
        $yt[$index] = ($un - $qn * $u[$index - 1]) / ($qn * $yt[$index - 1] + 1);

        for ($k = $index - 1; $k >= 1; $k--) {
            $yt[$k] = $yt[$k] * $yt[$k + 1] + $u[$k];
        }

        return array($yIn, $yt, $index);
    }

    /**
     * Interpolated value of the spline at position $x.
     *
     * @param array<int, float> $yIn
     * @param array<int, float> $yt
     */
    private function splineValue(array $yIn, array $yt, int $index, float $x): float
    {
        $klo = 1;
        $khi = $index;
        $k = $khi - $klo;
        while ($k > 1) {
            $k = $khi - $klo;
            if ((float)$k >= $x) {
                $khi = $k;
            } else {
                $klo = $k;
            }
        }
        $klo = $khi - 1;

        $h = (float)($khi - $klo);
        $a = ($khi - $x) / $h;
        $b = ($x - $klo) / $h;

        return $a * $yIn[$klo] + $b * $yIn[$khi] + (($a * $a * $a - $a) * $yt[$klo] + ($b * $b * $b - $b) * $yt[$khi]) * ($h * $h) / 6;
    }

    /**
     * @param list<float> $values
     */
    public function drawCubicCurve(array $values, int $paletteId, float $accuracy = .1): void
    {
        [$yIn, $yt, $index] = $this->splineSetup($values);
        $c = $this->palette[$paletteId];

        $xPos = (float)$this->gx1;
        $xLast = -1.0;
        $yLast = -1.0;
        for ($x = 1.0; $x <= $index; $x = $x + $accuracy) {
            $value = $this->splineValue($yIn, $yt, $index, $x);
            $yPos = $this->gy2 - (($value - $this->vMin) * $this->divisionRatio);

            if ($xLast != -1) {
                $this->line($xLast, $yLast, $xPos, $yPos, $c[0], $c[1], $c[2], true);
            }

            $xLast = $xPos;
            $yLast = $yPos;
            $xPos = $xPos + $this->divisionWidth * $accuracy;
        }

        // Add potentially missing values
        $xPos = $xPos - $this->divisionWidth * $accuracy;
        if ($xPos < $this->gx2) {
            $yPos = $this->gy2 - (($yIn[$index] - $this->vMin) * $this->divisionRatio);
            $this->line($xLast, $yLast, $this->gx2, $yPos, $c[0], $c[1], $c[2], true);
        }
    }

    /**
     * @param list<float> $values
     */
    public function drawFilledCubicCurve(array $values, int $paletteId, float $accuracy, int $alpha): void
    {
        [$yIn, $yt, $index] = $this->splineSetup($values);
        $c = $this->palette[$paletteId];

        $layerWidth = max(1, $this->gx2 - $this->gx1);
        $layerHeight = max(1, $this->gy2 - $this->gy1);

        $points = array(0, $layerHeight);

        $layer = imagecreatetruecolor($layerWidth, $layerHeight);
        if (!($layer instanceof \GdImage)) {
            return;
        }
        $white = $this->alloc(255, 255, 255, $layer);
        imagefilledrectangle($layer, 0, 0, $layerWidth, $layerHeight, $white);
        imagecolortransparent($layer, $white);

        $xPos = 0.0;
        for ($x = 1.0; $x <= $index; $x = $x + $accuracy) {
            $value = $this->splineValue($yIn, $yt, $index, $x);
            $yPos = $layerHeight - (($value - $this->vMin) * $this->divisionRatio);

            $points[] = (int)$xPos;
            $points[] = (int)$yPos;

            $xPos = $xPos + $this->divisionWidth * $accuracy;
        }

        // Add potentially missing values
        $xPos = $xPos - $this->divisionWidth * $accuracy;
        if ($xPos < $layerWidth) {
            $yPos = $layerHeight - (($yIn[$index] - $this->vMin) * $this->divisionRatio);
            $points[] = $layerWidth;
            $points[] = (int)$yPos;
        }

        $points[] = $layerWidth;
        $points[] = $layerHeight;

        if (count($points) >= 6) {
            imagefilledpolygon($layer, $points, $this->alloc($c[0], $c[1], $c[2], $layer));
        }

        imagecopymerge($this->pic, $layer, $this->gx1, $this->gy1, 0, 0, $layerWidth, $layerHeight, $alpha);

        // The original draws the (shadow free) line again on top of the fill
        $this->drawCubicCurve($values, $paletteId, $accuracy);
    }

    /**
     * Plot points (pChart drawPlotGraph with radius 1 / 1 and a white centre).
     *
     * @param list<float> $values
     */
    public function drawPlotGraph(array $values, int $paletteId): void
    {
        $c = $this->palette[$paletteId];
        $xPos = (float)$this->gx1;
        foreach ($values as $value) {
            $yPos = $this->gy2 - (($value - $this->vMin) * $this->divisionRatio);

            $this->filledCircle($xPos + 1, $yPos + 1, 1, $c[0], $c[1], $c[2]);
            $this->filledCircle($xPos + 1, $yPos + 1, 1, 255, 255, 255);

            $xPos = $xPos + $this->divisionWidth;
        }
    }

    /**
     * Horizontal legend without border (pChart drawHorizontalLegend).
     *
     * @param list<string> $names
     */
    public function drawHorizontalLegend(int $xPos, int $yPos, array $names, int $rt, int $gt, int $bt): void
    {
        $textColor = $this->alloc($rt, $gt, $bt);

        $textWidth = 0;
        $textHeight = 0;
        foreach ($names as $name) {
            $pos = $this->bbox($name, 0);
            $textWidth = $pos[2] - $pos[0];
            $textHeight = $pos[1] - $pos[7];
        }

        $id = 0;
        $xOffset = 4 + $this->fontSize;
        $yOffset = 4 + $this->fontSize + $textHeight;
        foreach ($names as $name) {
            $c = $this->palette[$id];
            $this->filledRoundedRectangle($xPos + 10 + $xOffset, $yPos - 4 + $yOffset, $xPos + 14 + $xOffset, $yPos - 4 + $yOffset, 2, $c[0], $c[1], $c[2]);
            $this->text($xPos + 22 + $xOffset, $yPos + $yOffset, 0, $textColor, $name);

            $pos = $this->bbox($name, 0);
            $textHeight = $pos[1] - $pos[7];

            $xOffset = $xOffset + $textWidth + 6;
            $id++;
        }
    }

    // ------------------------------------------------------------------
    // Low level helpers (one-to-one ports)
    // ------------------------------------------------------------------

    private function alloc(int $r, int $g, int $b, ?\GdImage $img = null): int
    {
        $c = imagecolorallocate(
            $img ?? $this->pic,
            max(0, min(255, $r)),
            max(0, min(255, $g)),
            max(0, min(255, $b))
        );
        return ($c === false) ? 0 : $c;
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int, 6: int, 7: int}
     */
    private function bbox(string $text, int $angle): array
    {
        if ($this->ttf && $text !== '') {
            $b = @imageftbbox((float)$this->fontSize, (float)$angle, $this->fontName, $text);
            if (is_array($b) && count($b) === 8) {
                return array((int)$b[0], (int)$b[1], (int)$b[2], (int)$b[3], (int)$b[4], (int)$b[5], (int)$b[6], (int)$b[7]);
            }
        }
        $w = imagefontwidth(2) * strlen($text);
        $h = imagefontheight(2);
        if ($angle === 90) {
            return array(0, 0, 0, -$w, -$h, -$w, -$h, 0);
        }
        return array(0, $h, $w, $h, $w, 0, 0, 0);
    }

    private function text(float $x, float $y, int $angle, int $color, string $text): void
    {
        if ($text === '') {
            return;
        }
        if ($this->ttf) {
            $r = @imagettftext($this->pic, (float)$this->fontSize, (float)$angle, (int)round($x), (int)round($y), $color, $this->fontName, $text);
            if ($r !== false) {
                return;
            }
        }
        $ascii = (string)preg_replace('/[^\x20-\x7E]/', '?', $text);
        if ($angle === 90) {
            imagestringup($this->pic, 2, max(0, (int)round($x) - $this->fontSize), (int)round($y), $ascii, $color);
        } else {
            imagestring($this->pic, 2, (int)round($x), max(0, (int)round($y) - $this->fontSize - 2), $ascii, $color);
        }
    }

    private function line(float $x1, float $y1, float $x2, float $y2, int $r, int $g, int $b, bool $graphFunction = false): void
    {
        $r = max(0, min(255, $r));
        $g = max(0, min(255, $g));
        $b = max(0, min(255, $b));

        $distance = sqrt(($x2 - $x1) * ($x2 - $x1) + ($y2 - $y1) * ($y2 - $y1));
        if ($distance == 0) {
            return;
        }
        $xStep = ($x2 - $x1) / $distance;
        $yStep = ($y2 - $y1) / $distance;

        for ($i = 0; $i <= $distance; $i++) {
            $x = $i * $xStep + $x1;
            $y = $i * $yStep + $y1;

            if (($x >= $this->gx1 && $x <= $this->gx2 && $y >= $this->gy1 && $y <= $this->gy2) || !$graphFunction) {
                $this->aaPixel($x, $y, $r, $g, $b);
            }
        }
    }

    private function dottedLine(float $x1, float $y1, float $x2, float $y2, int $dotSize, int $r, int $g, int $b): void
    {
        $distance = sqrt(($x2 - $x1) * ($x2 - $x1) + ($y2 - $y1) * ($y2 - $y1));
        if ($distance == 0) {
            return;
        }
        $xStep = ($x2 - $x1) / $distance;
        $yStep = ($y2 - $y1) / $distance;

        $dotIndex = 0;
        for ($i = 0; $i <= $distance; $i++) {
            $x = $i * $xStep + $x1;
            $y = $i * $yStep + $y1;

            if ($dotIndex <= $dotSize) {
                $this->aaPixel($x, $y, $r, $g, $b);
            }

            $dotIndex++;
            if ($dotIndex == $dotSize * 2) {
                $dotIndex = 0;
            }
        }
    }

    private function filledCircle(float $xc, float $yc, int $radius, int $r, int $g, int $b): void
    {
        $c = $this->alloc($r, $g, $b);
        $step = 360 / (2 * 3.1418 * $radius);

        for ($i = 90; $i <= 270; $i = $i + $step) {
            $x1 = cos($i * 3.1418 / 180) * $radius + $xc;
            $y1 = sin($i * 3.1418 / 180) * $radius + $yc;
            $x2 = cos((180 - $i) * 3.1418 / 180) * $radius + $xc;
            $y2 = sin((180 - $i) * 3.1418 / 180) * $radius + $yc;

            $this->aaPixel($x1 - 1, $y1 - 1, $r, $g, $b);
            $this->aaPixel($x2 - 1, $y2 - 1, $r, $g, $b);

            if (($y1 - 1) > $yc - $radius) {
                imageline($this->pic, (int)round($x1), (int)round($y1 - 1), (int)round($x2 - 1), (int)round($y2 - 1), $c);
            }
        }
    }

    private function filledRoundedRectangle(float $x1, float $y1, float $x2, float $y2, int $radius, int $r, int $g, int $b): void
    {
        $c = $this->alloc($r, $g, $b);
        $step = 90 / ((3.1418 * $radius) / 2);

        for ($i = 0; $i <= 90; $i = $i + $step) {
            $xi1 = cos(($i + 180) * 3.1418 / 180) * $radius + $x1 + $radius;
            $yi1 = sin(($i + 180) * 3.1418 / 180) * $radius + $y1 + $radius;

            $xi2 = cos(($i - 90) * 3.1418 / 180) * $radius + $x2 - $radius;
            $yi2 = sin(($i - 90) * 3.1418 / 180) * $radius + $y1 + $radius;

            $xi3 = cos(($i) * 3.1418 / 180) * $radius + $x2 - $radius;
            $yi3 = sin(($i) * 3.1418 / 180) * $radius + $y2 - $radius;

            $xi4 = cos(($i + 90) * 3.1418 / 180) * $radius + $x1 + $radius;
            $yi4 = sin(($i + 90) * 3.1418 / 180) * $radius + $y2 - $radius;

            imageline($this->pic, (int)round($xi1), (int)round($yi1), (int)round($x1 + $radius), (int)round($yi1), $c);
            imageline($this->pic, (int)round($x2 - $radius), (int)round($yi2), (int)round($xi2), (int)round($yi2), $c);
            imageline($this->pic, (int)round($x2 - $radius), (int)round($yi3), (int)round($xi3), (int)round($yi3), $c);
            imageline($this->pic, (int)round($xi4), (int)round($yi4), (int)round($x1 + $radius), (int)round($yi4), $c);

            $this->aaPixel($xi1, $yi1, $r, $g, $b);
            $this->aaPixel($xi2, $yi2, $r, $g, $b);
            $this->aaPixel($xi3, $yi3, $r, $g, $b);
            $this->aaPixel($xi4, $yi4, $r, $g, $b);
        }

        imagefilledrectangle($this->pic, (int)round($x1), (int)round($y1 + $radius), (int)round($x2), (int)round($y2 - $radius), $c);
        imagefilledrectangle($this->pic, (int)round($x1 + $radius), (int)round($y1), (int)round($x2 - $radius), (int)round($y2), $c);

        $x1 = $x1 - .2;
        $y1 = $y1 - .2;
        $x2 = $x2 + .2;
        $y2 = $y2 + .2;
        $this->line($x1 + $radius, $y1, $x2 - $radius, $y1, $r, $g, $b);
        $this->line($x2, $y1 + $radius, $x2, $y2 - $radius, $r, $g, $b);
        $this->line($x2 - $radius, $y2, $x1 + $radius, $y2, $r, $g, $b);
        $this->line($x1, $y2 - $radius, $x1, $y1 + $radius, $r, $g, $b);
    }

    private function aaPixel(float $x, float $y, int $r, int $g, int $b, float $alpha = 100.0, bool $noFallBack = false): void
    {
        if ($this->shadow && !$noFallBack) {
            $this->aaPixel($x + $this->shX, $y + $this->shY, $this->shR, $this->shG, $this->shB, $this->shAlpha, true);
            if ($this->shBlur != 0) {
                $alphaDecay = ($this->shAlpha / $this->shBlur);

                for ($i = 1; $i <= $this->shBlur; $i++) {
                    $this->aaPixel($x + $this->shX - $i / 2, $y + $this->shY - $i / 2, $this->shR, $this->shG, $this->shB, $this->shAlpha - $alphaDecay * $i, true);
                }
                for ($i = 1; $i <= $this->shBlur; $i++) {
                    $this->aaPixel($x + $this->shX + $i / 2, $y + $this->shY + $i / 2, $this->shR, $this->shG, $this->shB, $this->shAlpha - $alphaDecay * $i, true);
                }
            }
        }

        $r = max(0, min(255, $r));
        $g = max(0, min(255, $g));
        $b = max(0, min(255, $b));

        $xi = floor($x);
        $yi = floor($y);

        if ($xi == $x && $yi == $y) {
            if ($alpha == 100) {
                imagesetpixel($this->pic, (int)$x, (int)$y, $this->alloc($r, $g, $b));
            } else {
                $this->alphaPixel($x, $y, $alpha, $r, $g, $b);
            }
        } else {
            $alpha1 = (((1 - ($x - floor($x))) * (1 - ($y - floor($y))) * 100) / 100) * $alpha;
            if ($alpha1 > 0) {
                $this->alphaPixel($xi, $yi, $alpha1, $r, $g, $b);
            }

            $alpha2 = ((($x - floor($x)) * (1 - ($y - floor($y))) * 100) / 100) * $alpha;
            if ($alpha2 > 0) {
                $this->alphaPixel($xi + 1, $yi, $alpha2, $r, $g, $b);
            }

            $alpha3 = (((1 - ($x - floor($x))) * ($y - floor($y)) * 100) / 100) * $alpha;
            if ($alpha3 > 0) {
                $this->alphaPixel($xi, $yi + 1, $alpha3, $r, $g, $b);
            }

            $alpha4 = ((($x - floor($x)) * ($y - floor($y)) * 100) / 100) * $alpha;
            if ($alpha4 > 0) {
                $this->alphaPixel($xi + 1, $yi + 1, $alpha4, $r, $g, $b);
            }
        }
    }

    private function alphaPixel(float $x, float $y, float $alpha, int $r, int $g, int $b): void
    {
        $r = max(0, min(255, $r));
        $g = max(0, min(255, $g));
        $b = max(0, min(255, $b));

        $px = (int)round($x);
        $py = (int)round($y);

        if ($px < 0 || $py < 0 || $px >= $this->xSize || $py >= $this->ySize) {
            return;
        }

        $rgb2 = imagecolorat($this->pic, $px, $py);
        if ($rgb2 === false) {
            return;
        }
        $r2 = ($rgb2 >> 16) & 0xFF;
        $g2 = ($rgb2 >> 8) & 0xFF;
        $b2 = $rgb2 & 0xFF;

        $iAlpha = (100 - $alpha) / 100;
        $alpha = $alpha / 100;

        $ra = (int)floor($r * $alpha + $r2 * $iAlpha);
        $ga = (int)floor($g * $alpha + $g2 * $iAlpha);
        $ba = (int)floor($b * $alpha + $b2 * $iAlpha);

        imagesetpixel($this->pic, $px, $py, $this->alloc($ra, $ga, $ba));
    }
}

$bg_color = array('red' => 90, 'green' => 90, 'blue' => 90);
if (!empty($_GET['bgcolor']) && is_string($_GET['bgcolor'])) {
    $clean_bg = trim($_GET['bgcolor']);
    if (preg_match('/^(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clean_bg)) {
        $bg_color = hex2rgb($clean_bg);
    }
}

$color = array('red' => 213, 'green' => 217, 'blue' => 221);
if (!empty($_GET['color']) && is_string($_GET['color'])) {
    $clean_color = trim($_GET['color']);
    if (preg_match('/^(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $clean_color)) {
        $color = hex2rgb($clean_color);
    }
}

$player = (isset($_GET['player']) && is_scalar($_GET['player'])) ? (int)$_GET['player'] : 0;
if ($player <= 0) {
    hlxtg_fail(404);
}

$res = $db->query("SELECT UNIX_TIMESTAMP(eventTime) AS ts, skill, skill_change FROM hlstats_Players_History WHERE playerId = {$player} ORDER BY eventTime DESC LIMIT 30");

/** @var list<float> $skill */
$skill = array();
/** @var list<float> $skill_change */
$skill_change = array();
/** @var list<string> $dates */
$dates = array();

$last_time = 0;
$rowcnt = 0;

if ($res instanceof \mysqli_result) {
    $rowcnt = (int)$db->num_rows($res);
    $i = 0;
    while ($row = $db->fetch_array($res)) {
        if (!is_array($row)) {
            continue;
        }
        $i++;

        $raw_skill = isset($row['skill']) && is_numeric($row['skill']) ? (float)$row['skill'] : 0.0;
        $skill_val = ($raw_skill !== 0.0) ? ($raw_skill / 1000.0) : 0.0;
        $skill_change_val = isset($row['skill_change']) && is_numeric($row['skill_change']) ? (float)$row['skill_change'] : 0.0;
        $ts_val = isset($row['ts']) && is_numeric($row['ts']) ? (int)$row['ts'] : 0;

        if ($i === 1) {
            $last_time = $ts_val;
        }

        array_unshift($skill, $skill_val);
        array_unshift($skill_change, $skill_change_val);

        if ($ts_val > 0 && ($i === 1 || $i === (int)round($rowcnt / 2) || $i === $rowcnt)) {
            array_unshift($dates, date('M-j', $ts_val));
        } else {
            array_unshift($dates, '');
        }
    }
    $db->free_result($res);
}

$update_interval = defined('IMAGE_UPDATE_INTERVAL') ? max(60, (int)IMAGE_UPDATE_INTERVAL) : 3600;

$cache_dir = IMAGE_PATH . '/progress';
if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}
$opt_bg    = (!empty($g_options['graphbg_trend']) && is_string($g_options['graphbg_trend'])) ? $g_options['graphbg_trend'] : '282828';
$opt_color = (!empty($g_options['graphtxt_trend']) && is_string($g_options['graphtxt_trend'])) ? $g_options['graphtxt_trend'] : 'FFFFFF';
$std_sets  = array(
    array(hex2rgb($opt_bg), hex2rgb($opt_color)),
    array(array('red' => 90, 'green' => 90, 'blue' => 90), array('red' => 213, 'green' => 217, 'blue' => 221)),
);
$cache_ok  = is_dir($cache_dir) && is_writable($cache_dir)
    && $rowcnt > 0 && in_array(array($bg_color, $color), $std_sets, true);

$style_key = substr(md5((string)json_encode(array($bg_color, $color))), 0, 8);
$cache_image = $cache_dir . "/trend_{$player}_{$last_time}_{$style_key}.png";

if ($cache_ok && mt_rand(1, 100) === 1) {
    register_shutdown_function('hlxtg_gc', $cache_dir);
}

hlxtg_serve_cached($cache_image, $update_interval, $hlxtg_raw_ims, false);

$lock = null;
$have_lock = false;
if ($cache_ok) {
    $lock = @fopen($cache_dir . "/trend_{$player}_{$style_key}.lock", 'c');
    if ($lock) {
        $have_lock = @flock($lock, LOCK_EX | LOCK_NB);
        if (!$have_lock) {
            hlxtg_serve_cached($cache_image, $update_interval, $hlxtg_raw_ims, true);
            for ($w_i = 0; $w_i < 30 && !$have_lock; $w_i++) {
                usleep(100000);
                hlxtg_serve_cached($cache_image, $update_interval, $hlxtg_raw_ims, false);
                $have_lock = @flock($lock, LOCK_EX | LOCK_NB);
            }
            if (!$have_lock) {
                hlxtg_fail(503);
            }
        }
        if (is_file($cache_image) && (time() - (int)@filemtime($cache_image)) < $update_interval) {
            @flock($lock, LOCK_UN);
            @fclose($lock);
            $lock = null;
            hlxtg_send_png($cache_image, $update_interval - (time() - (int)@filemtime($cache_image)), $hlxtg_raw_ims);
        }
    }
}

$font_path = (string)@realpath(IMAGE_PATH . '/sig/font/DejaVuSans.ttf');
if ($font_path === '' || !is_file($font_path)) {
    $font_path = '';
}

try {
    $chart = new HlxTrendChart(380, 200, $font_path);
} catch (\Throwable $e) {
    if ($lock) {
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }
    hlxtg_fail(500);
}

$chart->drawBackground((int)$bg_color['red'], (int)$bg_color['green'], (int)$bg_color['blue']);
$chart->setGraphArea(50, 28, 339, 174);
$chart->drawGraphAreaGradient(40, 40, 40, 50);

if (count($dates) < 2) {
    $chart->setFontSize(11);
    $chart->drawTextBoxCentered(50, 85, 339, 115, 'Not Enough Session Data', (int)$color['red'], (int)$color['green'], (int)$color['blue']);
} else {
    $cr = (int)$color['red'];
    $cg = (int)$color['green'];
    $cb = (int)$color['blue'];

    // Skill: right scale, grid, shadowed curve, translucent fill, plot points
    $chart->setFontSize(7);
    $chart->setPaletteColor(0, 255, 255, 0);
    $chart->drawScale($skill, $dates, 'Skill', 'K', $cr, $cg, $cb, true);
    $chart->drawGrid(55, 55, 55);
    $chart->setShadow(3, 3, 0, 0, 0, 30, 4);
    $chart->drawCubicCurve($skill, 0);
    $chart->clearShadow();
    $chart->drawFilledCubicCurve($skill, 0, 0.1, 30);
    $chart->drawPlotGraph($skill, 0);

    // Session: left scale, shadowed curve, plot points
    $chart->setPaletteColor(1, 255, 0, 0);
    $chart->setPaletteColor(2, 0, 0, 255);
    $chart->drawScale($skill_change, $dates, 'Session', '', $cr, $cg, $cb, false);
    $chart->setShadow(3, 3, 0, 0, 0, 30, 4);
    $chart->drawCubicCurve($skill_change, 1);
    $chart->clearShadow();
    $chart->drawPlotGraph($skill_change, 1);

    $chart->setFontSize(7);
    $chart->drawHorizontalLegend(235, -1, array('Skill', 'Session'), $cr, $cg, $cb);
}

$img = $chart->image();

ob_start();
imagepng($img, null, 6);
$png = ob_get_clean();
$img = null;

if (!is_string($png) || $png === '') {
    if ($lock) {
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }
    hlxtg_fail(500);
}

if ($cache_ok && hlxtg_atomic_write($cache_image, $png)) {
    // Remove only outdated snapshots of this player & color theme
    $old_files = @glob($cache_dir . "/trend_{$player}_*_{$style_key}.png");
    if (is_array($old_files)) {
        foreach ($old_files as $old_file) {
            if ($old_file !== $cache_image) {
                @unlink($old_file);
            }
        }
    }
}

if ($lock) {
    @flock($lock, LOCK_UN);
    @fclose($lock);
}

$now = time();
$etag = '"' . dechex($now) . '-' . dechex(strlen($png)) . '"';
hlxtg_clean_buffers();
header('Content-Type: image/png');
header('Content-Length: ' . strlen($png));
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $now) . ' GMT');
header('Cache-Control: public, max-age=' . $update_interval);
echo $png;
exit;