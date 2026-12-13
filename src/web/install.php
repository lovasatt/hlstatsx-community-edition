<?php
/*
   HLstatsX Community Edition - Modern Web Installer & Setup Wizard
   Version: 1.0
   Project: https://github.com/lovasatt/hlstatsx-community-edition
   Author:  lovasatt (2026)
*/

declare(strict_types=1);

define('IN_HLSTATS', true);
define('IN_INSTALLER', true);

@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
@set_time_limit(300);

const HLX_GITHUB_RAW_SQL_URL = 'https://raw.githubusercontent.com/lovasatt/hlstatsx-community-edition/master/src/sql/install.sql';
const HLX_PROJECT_URL        = 'https://github.com/lovasatt/hlstatsx-community-edition';
const HLX_IMPORT_LEFTOVER_HINT = ' Tables from this import may remain in the database. Drop them (or recreate the empty database) and run the installer again.';

// Per-request nonce so the only inline script can run without 'unsafe-inline'
$csp_nonce = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');

// Send strict security and no-cache headers for all installer responses
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-{$csp_nonce}'; img-src 'self' data:; form-action 'self'; frame-ancestors 'self'; base-uri 'none'; object-src 'none';");
}

/**
 * Detect HTTPS behind reverse proxies, load balancers, and Cloudflare.
 */
function detect_is_https(): bool {
    $forwarded_proto = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
        ? strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]))
        : '';
    $cf_visitor = $_SERVER['HTTP_CF_VISITOR'] ?? '';
    $is_cf_ssl = (is_string($cf_visitor) && strpos($cf_visitor, '"scheme":"https"') !== false);

    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || ($forwarded_proto === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PORT']) && (int)$_SERVER['HTTP_X_FORWARDED_PORT'] === 443)
        || $is_cf_ssl;
}

/**
 * Resolve webroot subfolder path (empty string at domain root, or "/subdir").
 */
function detect_webroot(): string {
    $script_name = (string)preg_replace('/[^A-Za-z0-9.\-\/_~]/', '', (string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script_name)), '/');
    return ($dir === '.') ? '' : $dir;
}

/**
 * Resolve client host safely across reverse proxies and Cloudflare.
 */
function detect_safe_host(): string {
    $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
    $safe_host = (string)preg_replace('/[^a-zA-Z0-9.:-]/', '', trim(explode(',', (string)$raw_host)[0]));
    return ($safe_host !== '') ? $safe_host : 'localhost';
}

/**
 * Resolve HLstatsX:CE icon path and web URL following header.php conventions.
 *
 * @return array{fs: string, web: string}
 */
function resolve_icon_paths(string $webroot): array {
    $style = 'sourcebans';
    $rel_icon_dir = 'hlstatsimg/icons';
    if (is_dir(__DIR__ . '/' . $rel_icon_dir . '/' . $style)) {
        $rel_icon_dir .= '/' . $style;
    }

    return [
        'fs'  => __DIR__ . '/' . $rel_icon_dir,
        'web' => $webroot . '/' . $rel_icon_dir,
    ];
}

$is_https     = detect_is_https();
$webroot      = detect_webroot();
$safe_host    = detect_safe_host();
$protocol     = $is_https ? 'https://' : 'http://';
$detected_url = $protocol . $safe_host . $webroot . '/';
$icon_paths   = resolve_icon_paths($webroot);

if (session_status() === PHP_SESSION_NONE) {
    // Dedicated cookie name: must not clash with the PHPSESSID cookie of hlstats.php
    // (same name, different path) in sub-folder installations.
    session_name('HLXCE_INSTALL');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => ($webroot !== '') ? $webroot . '/' : '/',
        'domain'   => '',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Parse DB_ADDR (e.g. "localhost", "127.0.0.1:3307", ":/tmp/mysql.sock") into mysqli arguments.
 *
 * @return array{host: string, port: int, socket: ?string}
 */
function parse_db_addr(string $addr): array {
    $addr = trim($addr);
    if ($addr === '') {
        return ['host' => 'localhost', 'port' => 3306, 'socket' => null];
    }

    // Unix domain socket format: ":/path/to/mysql.sock" or "localhost:/path/to/mysql.sock"
    if (str_starts_with($addr, ':/')) {
        return ['host' => 'localhost', 'port' => 3306, 'socket' => substr($addr, 1)];
    }

    if (str_contains($addr, ':/')) {
        [$host, $socket] = explode(':', $addr, 2);
        return ['host' => $host !== '' ? $host : 'localhost', 'port' => 3306, 'socket' => $socket];
    }

    // IPv6 host:port format: "[::1]:3306"
    if (preg_match('/^\[([^\]]+)\]:(\d+)$/', $addr, $m) === 1) {
        return ['host' => $m[1], 'port' => (int)$m[2], 'socket' => null];
    }

    // Standard host:port format
    if (substr_count($addr, ':') === 1) {
        [$host, $port] = explode(':', $addr, 2);
        if (ctype_digit($port)) {
            return ['host' => $host !== '' ? $host : 'localhost', 'port' => (int)$port, 'socket' => null];
        }
    }

    return ['host' => $addr, 'port' => 3306, 'socket' => null];
}

/**
 * Locate install.sql across standard HLstatsX:CE repository and web hosting layouts.
 *
 * @return array{path: string, label: string}|null
 */
function find_install_sql(): ?array {
    $candidates = [
        __DIR__ . '/../sql/install.sql' => '../sql/install.sql',
        __DIR__ . '/sql/install.sql'    => 'sql/install.sql',
        __DIR__ . '/install.sql'        => 'install.sql',
    ];

    foreach ($candidates as $path => $label) {
        if (is_file($path) && is_readable($path)) {
            return ['path' => $path, 'label' => $label];
        }
    }

    return null;
}

/**
 * Download install.sql from the official GitHub repository over HTTPS.
 *
 * @return array{ok: bool, content: string, error: string}
 */
function fetch_github_install_sql(): array {
    $url = HLX_GITHUB_RAW_SQL_URL;
    $body = '';
    $err = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'content' => '', 'error' => 'Failed to initialize cURL.'];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_PROTOCOLS_STR  => 'https',
            CURLOPT_REDIR_PROTOCOLS_STR => 'https',
            CURLOPT_MAXFILESIZE    => 20971520,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'HLstatsX-CE-Installer/1.0',
        ]);
        $result = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err = curl_error($ch);
        unset($ch);

        if ($result === false || $http_code !== 200) {
            $err = 'GitHub download failed (HTTP ' . $http_code . ($curl_err !== '' ? ': ' . $curl_err : '') . ').';
        } else {
            $body = (string)$result;
        }
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 45,
                'header'  => "User-Agent: HLstatsX-CE-Installer/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $result = @file_get_contents($url, false, $ctx);
        if ($result === false) {
            $err = 'GitHub download failed via allow_url_fopen.';
        } else {
            $body = (string)$result;
        }
    } else {
        return ['ok' => false, 'content' => '', 'error' => 'Neither cURL nor allow_url_fopen is enabled on this PHP server.'];
    }

    if ($err !== '') {
        return ['ok' => false, 'content' => '', 'error' => $err];
    }

    if (strlen($body) > 20971520) {
        return ['ok' => false, 'content' => '', 'error' => 'Downloaded SQL file is unexpectedly large.'];
    }

    $trimmed = ltrim($body);
    if ($trimmed === '' || str_starts_with($trimmed, '<')) {
        return ['ok' => false, 'content' => '', 'error' => 'Downloaded content from GitHub is not a valid SQL file.'];
    }

    if (stripos($body, 'CREATE TABLE') === false || stripos($body, 'hlstats_Options') === false) {
        return ['ok' => false, 'content' => '', 'error' => 'Downloaded file does not appear to be an HLstatsX:CE schema.'];
    }

    return ['ok' => true, 'content' => $body, 'error' => ''];
}

/**
 * Check whether core HLstatsX tables already exist in the selected database.
 */
function has_existing_schema(mysqli $conn): bool {
    $res1 = $conn->query("SHOW TABLES LIKE 'hlstats_Options'");
    $res2 = $conn->query("SHOW TABLES LIKE 'hlstats_Users'");
    $ok = ($res1 instanceof mysqli_result && $res1->num_rows > 0)
        && ($res2 instanceof mysqli_result && $res2->num_rows > 0);

    if ($res1 instanceof mysqli_result) {
        $res1->free();
    }
    if ($res2 instanceof mysqli_result) {
        $res2->free();
    }

    return $ok;
}

/**
 * Core tables and the columns the installer, daemon and web frontend rely on.
 *
 * @return array<string, list<string>>
 */
function hlstats_required_schema(): array {
    return [
        'hlstats_Users'          => ['username', 'password', 'acclevel', 'playerId'],
        'hlstats_Options'        => ['keyname', 'value', 'opttype'],
        'hlstats_Games'          => ['code', 'name', 'hidden'],
        'hlstats_Servers'        => ['serverId', 'address', 'port', 'game'],
        'hlstats_Players'        => ['playerId', 'lastName', 'game'],
        'hlstats_Actions'        => [],
        'hlstats_Teams'          => [],
        'hlstats_Weapons'        => [],
        'hlstats_Roles'          => [],
        'hlstats_Ranks'          => [],
        'hlstats_Awards'         => [],
        'hlstats_Clans'          => [],
        'hlstats_PlayerUniqueIds' => [],
        'hlstats_Events_Frags'   => [],
        'hlstats_Events_Connects' => [],
        'hlstats_Servers_Config' => [],
        'hlstats_Options_Choices' => [],
        'hlstats_Countries'      => [],
    ];
}

/**
 * Compare the tables/columns found in a database with the required schema.
 *
 * @param array<string, array<string, true>> $found lower-case table => lower-case column => true
 * @return list<string> human-readable list of missing tables and columns
 */
function hlstats_schema_missing(array $found): array {
    $missing = [];
    foreach (hlstats_required_schema() as $table => $columns) {
        $t = strtolower($table);
        if (!isset($found[$t])) {
            $missing[] = 'table ' . $table;
            continue;
        }
        foreach ($columns as $column) {
            if (!isset($found[$t][strtolower($column)])) {
                $missing[] = 'column ' . $table . '.' . $column;
            }
        }
    }
    return $missing;
}

/**
 * Check that the selected database holds a complete HLstatsX:CE schema.
 *
 * @return string empty when valid, otherwise an error message
 */
function validate_hlstats_schema(mysqli $conn): string {
    $res = $conn->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()');
    if (!($res instanceof mysqli_result)) {
        return 'Could not read the database structure: ' . $conn->error;
    }
    $found = [];
    while ($row = $res->fetch_row()) {
        $found[strtolower((string)$row[0])][strtolower((string)$row[1])] = true;
    }
    $res->free();

    $missing = hlstats_schema_missing($found);
    if ($missing === []) {
        return '';
    }

    $shown = array_slice($missing, 0, 6);
    $more  = count($missing) - count($shown);
    return 'This database does not contain a complete HLstatsX:CE schema (missing: '
        . implode(', ', $shown) . ($more > 0 ? ' and ' . $more . ' more' : '') . '). '
        . 'Use an empty database and import the official install.sql.';
}

/**
 * Cheap sanity check of an SQL file before anything is executed.
 *
 * @return string empty when the file looks like an HLstatsX:CE schema, otherwise an error message
 */
function sql_looks_like_hlstats(string $sql): string {
    foreach (['hlstats_Users', 'hlstats_Options', 'hlstats_Games', 'hlstats_Servers', 'hlstats_Players'] as $table) {
        if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?' . $table . '`?/i', $sql) !== 1) {
            return 'The SQL file is not an HLstatsX:CE schema (no CREATE TABLE for ' . $table . ').';
        }
    }
    if (stripos($sql, 'acclevel') === false) {
        return 'The SQL file is not an HLstatsX:CE schema (hlstats_Users has no acclevel column).';
    }
    return '';
}

/**
 * Verify that PHP session storage is active and writable.
 */
function is_session_storage_ok(): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $handler = (string)ini_get('session.save_handler');
    if ($handler !== 'files') {
        return true;
    }

    $raw_path = (string)session_save_path();
    if ($raw_path === '') {
        $raw_path = sys_get_temp_dir();
    } elseif (str_contains($raw_path, ';')) {
        $pos = strrpos($raw_path, ';');
        $raw_path = ($pos !== false) ? substr($raw_path, $pos + 1) : $raw_path;
    }

    return $raw_path !== '' && is_dir($raw_path) && is_writable($raw_path);
}

/**
 * Resolve client IP safely using localhost reverse-proxy headers before config.php exists.
 */
function install_get_client_ip(): string {
    $remote_ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (filter_var($remote_ip, FILTER_VALIDATE_IP) === false) {
        return '0.0.0.0';
    }

    $local_proxies = ['127.0.0.1', '::1'];
    if (!in_array($remote_ip, $local_proxies, true)) {
        return $remote_ip;
    }

    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }

    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = trim((string)$_SERVER['HTTP_X_REAL_IP']);
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_list = array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']));
        foreach (array_reverse($ip_list) as $candidate) {
            if (filter_var($candidate, FILTER_VALIDATE_IP) !== false && !in_array($candidate, $local_proxies, true)) {
                return $candidate;
            }
        }
    }

    return $remote_ip;
}

/**
 * One failure counter (file in the temp dir, session fallback), keyed by $ip, blocking at $max failures per 15 minutes.
 */
function install_rate_bucket(string $ip, int $max, bool $record_failure = false, bool $reset = false): bool {
    $file = rtrim(sys_get_temp_dir(), '/\\') . '/hlx_inst_lock_' . md5($ip) . '.json';
    $now = time();

    if ($reset) {
        if (is_file($file)) {
            @unlink($file);
        }
        unset($_SESSION['inst_db_rl_' . md5($ip)]);
        return true;
    }

    $handle = @fopen($file, 'c+');
    if ($handle !== false && flock($handle, LOCK_EX)) {
        $contents = stream_get_contents($handle);
        $data = ['attempts' => 0, 'time' => $now];
        if (is_string($contents) && $contents !== '') {
            $decoded = json_decode($contents, true);
            if (is_array($decoded) && isset($decoded['attempts'], $decoded['time']) && is_int($decoded['attempts']) && is_int($decoded['time'])) {
                $data = ['attempts' => $decoded['attempts'], 'time' => $decoded['time']];
            }
        }

        if ($now - $data['time'] >= 900) {
            $data = ['attempts' => 0, 'time' => $now];
        }

        $allowed = ($data['attempts'] < $max);

        if ($record_failure) {
            if ($data['attempts'] === 0) {
                $data['time'] = $now;
            }
            $data['attempts']++;
            $encoded = json_encode($data);
            if (is_string($encoded)) {
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, $encoded);
                fflush($handle);
            }
        }

        flock($handle, LOCK_UN);
        fclose($handle);
        return $record_failure ? true : $allowed;
    }

    if ($handle !== false) {
        fclose($handle);
    }

    // Fallback to session-based rate limit if temp directory is restricted (e.g. open_basedir)
    $skey = 'inst_db_rl_' . md5($ip);
    $sdata = (isset($_SESSION[$skey]) && is_array($_SESSION[$skey]))
        ? $_SESSION[$skey]
        : ['attempts' => 0, 'time' => $now];
    $s_attempts = (isset($sdata['attempts']) && is_int($sdata['attempts'])) ? $sdata['attempts'] : 0;
    $s_time     = (isset($sdata['time']) && is_int($sdata['time'])) ? $sdata['time'] : $now;

    if ($now - $s_time >= 900) {
        $s_attempts = 0;
        $s_time = $now;
    }

    $allowed = ($s_attempts < $max);
    if ($record_failure) {
        if ($s_attempts === 0) {
            $s_time = $now;
        }
        $_SESSION[$skey] = ['attempts' => $s_attempts + 1, 'time' => $s_time];
        return true;
    }

    return $allowed;
}

/**
 * Rate-limit failed database connection attempts: 5 per IP and 30 in total per 15 minutes.
 * The global cap still holds if a spoofed proxy header changes the apparent client IP.
 */
function install_db_rate_limit(bool $record_failure = false, bool $reset = false): bool {
    $ip = install_get_client_ip();
    if ($reset) {
        return install_rate_bucket($ip, 5, false, true);
    }
    $ip_ok     = install_rate_bucket($ip, 5, $record_failure, false);
    $global_ok = install_rate_bucket('*', 30, $record_failure, false);
    return $record_failure ? true : ($ip_ok && $global_ok);
}

/**
 * Verify minimum supported MySQL (5.7+) or MariaDB (10.3+) server version.
 */
function check_db_server_version(mysqli $conn): ?string {
    $info = $conn->server_info;
    if ($info === '') {
        return null;
    }

    $is_mariadb = (stripos($info, 'mariadb') !== false);
    if (preg_match('/(\d+\.\d+\.\d+)/', $info, $m) !== 1) {
        return null;
    }

    $ver = $m[1];
    if ($is_mariadb && version_compare($ver, '10.3.0', '<')) {
        return "MariaDB 10.3+ is required for utf8mb4 and InnoDB support (detected: {$info}).";
    }
    if (!$is_mariadb && version_compare($ver, '5.7.0', '<')) {
        return "MySQL 5.7+ is required for utf8mb4 and InnoDB support (detected: {$info}).";
    }

    return null;
}

/**
 * Execute a full SQL schema string via mysqli::multi_query and capture any statement error.
 */
function execute_sql_import(mysqli $conn, string $sql_content): string {
    if (trim($sql_content) === '') {
        return 'The provided SQL schema is empty.';
    }

    $sql_guard = sql_looks_like_hlstats($sql_content);
    if ($sql_guard !== '') {
        return $sql_guard;
    }

    // Normalize legacy MySQL 4.x/5.0 TYPE=MyISAM|InnoDB syntax and allow legacy zero-dates during import
    $sql_content = preg_replace('/\bTYPE\s*=\s*(MyISAM|InnoDB)\b/i', 'ENGINE=$1', $sql_content) ?? $sql_content;
    $conn->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");

    if (!$conn->multi_query($sql_content)) {
        return $conn->error . HLX_IMPORT_LEFTOVER_HINT;
    }

    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
        if ($conn->errno !== 0) {
            return $conn->error . HLX_IMPORT_LEFTOVER_HINT;
        }
    } while ($conn->more_results() && $conn->next_result());

    if (mysqli_errno($conn) !== 0) {
        return $conn->error . HLX_IMPORT_LEFTOVER_HINT;
    }

    $schema_error = validate_hlstats_schema($conn);
    return $schema_error === '' ? '' : $schema_error . HLX_IMPORT_LEFTOVER_HINT;
}

/**
 * Render the standard HLstatsX:CE footer matching footer.php structure.
 */
function render_installer_footer(string $webroot): void {
    $has_footer_img = is_file(__DIR__ . '/hlstatsimg/footer-small.png');
    ?>
    <div style="clear:both;"></div>
    <br />
    <br />
    <div id="footer">
        <?php if ($has_footer_img): ?>
            <a href="<?php echo HLX_PROJECT_URL; ?>" target="_blank" rel="noopener noreferrer">
                <img src="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstatsimg/footer-small.png" alt="HLstatsX Community Edition" border="0" />
            </a>
        <?php endif; ?>
    </div>
    <br />
    <div class="fSmall" style="text-align:center;">
        Generated in real-time by <a href="<?php echo HLX_PROJECT_URL; ?>" target="_blank" rel="noopener noreferrer">HLstatsX Community Edition</a><br />
        All images are copyrighted by their respective owners.<br />
        This product includes GeoLite2 data created by MaxMind, <br />
        available from <a href="https://www.maxmind.com" target="_blank" rel="noopener noreferrer">https://www.maxmind.com</a>.
    </div>
    <?php
}

/**
 * Render an installation locked notice and terminate execution.
 *
 * @param array{fs: string, web: string} $icon_paths
 */
function render_locked_page(string $reason, string $webroot, array $icon_paths): never {
    $has_sourcebans = is_file(__DIR__ . '/styles/sourcebans.css');
    $has_responsive_styles = is_file(__DIR__ . '/styles/modern-responsive.css');
    $has_responsive_root = is_file(__DIR__ . '/modern-responsive.css');
    $has_logo = is_file($icon_paths['fs'] . '/title.png');
    $has_favicon = is_file(__DIR__ . '/favicon.ico');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="theme-color" content="#1a1a1a" />
        <title>HLstatsX:CE Installer - Locked</title>
        <?php if ($has_favicon): ?>
            <link rel="SHORTCUT ICON" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/favicon.ico" />
        <?php endif; ?>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstats.css" />
        <?php if ($has_sourcebans): ?>
            <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/styles/sourcebans.css" />
        <?php endif; ?>
        <?php if ($has_responsive_styles): ?>
            <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/styles/modern-responsive.css?v=1.5" />
        <?php elseif ($has_responsive_root): ?>
            <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/modern-responsive.css" />
        <?php endif; ?>
        <style>
            .headerblock { background-color: #282828; }
            .location { background-color: #3a3a3a; }
            .inst-lock-wrap { max-width: 640px; margin: 20px auto; padding: 0 12px; }
            .inst-alert-danger { background: #CC0000; color: #FFFFFF; padding: 12px 15px; font-weight: bold; border-radius: 3px; margin: 12px 0; }
            @media (prefers-color-scheme: dark) {
                .inst-alert-danger { background: rgba(176, 0, 32, 0.85); border: 1px solid #ff859a; }
            }
        </style>
    </head>
    <body>
        <div class="block">
            <div class="headerblock">
                <div class="title">
                    <?php if ($has_logo): ?>
                        <img src="<?php echo htmlspecialchars($icon_paths['web'], ENT_QUOTES, 'UTF-8'); ?>/title.png" alt="HLstatsX Community Edition" />
                    <?php else: ?>
                        <span style="color:#FFFFFF; font-size:20px; font-weight:bold;">HLstatsX Community Edition</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="location" style="clear:both;width:100%;">
                <ul class="fNormal"><li>HLstatsX:CE <span class="arrow">&raquo;</span></li><li><strong>Installer Locked</strong></li></ul>
            </div>
            <div class="location_under" style="clear:both;width:100%;"></div>
        </div>
        <br />
        <div class="content" style="clear:both;">
            <div class="inst-lock-wrap">
                <table class="data-table">
                    <tr class="data-table-head">
                        <td class="fHeading">HLstatsX:CE is already configured</td>
                    </tr>
                    <tr class="bg1">
                        <td style="padding: 15px;">
                            <p style="margin-top:0;"><?php echo htmlspecialchars($reason, ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="inst-alert-danger">
                                SECURITY WARNING: Please delete <code>install.php</code> from your server immediately!
                            </div>
                            <p style="margin-bottom:0;">
                                <a href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstats.php"><strong>&rarr; Go to Statistics Home</strong></a>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            <?php render_installer_footer($webroot); ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
if ($step < 1 || $step > 5) {
    $step = 1;
}

// -------------------------------------------------------------------------
// 1. SELF-PROTECTION: Block installer if config.php already exists
// -------------------------------------------------------------------------
$config_file = __DIR__ . '/config.php';
$already_configured = false;
if (is_file($config_file)) {
    require_once $config_file;
    $already_configured = (defined('DB_USER') && defined('DB_NAME') && (string)constant('DB_USER') !== '' && (string)constant('DB_NAME') !== '');
}
if ($already_configured) {
    $just_completed = ($step === 5 && !empty($_SESSION['install_completed']));
    if (!$just_completed) {
        render_locked_page(
            'A configuration file (config.php) already exists on this server. For security reasons, the web installer has been disabled.',
            $webroot,
            $icon_paths,
        );
    }
}

// CSRF protection
if (empty($_SESSION['install_csrf']) || !is_string($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    $session_token = (isset($_SESSION['install_csrf']) && is_string($_SESSION['install_csrf']))
        ? $_SESSION['install_csrf']
        : '';

    if ($session_token === '' || !is_string($token) || !hash_equals($session_token, $token)) {
        die('Invalid or expired security token. Please refresh the page and try again.');
    }
}

/**
 * Safely export a string as a PHP literal for config.php generation.
 */
function export_php_string(string $val): string {
    return var_export($val, true);
}

/**
 * Format byte size from MySQL SHOW VARIABLES into human-readable units (e.g. 512M, 1G).
 */
function format_bytes_short(int $bytes): string {
    if ($bytes >= 1073741824 && ($bytes % 1073741824) === 0) {
        return (int)($bytes / 1073741824) . 'G';
    }
    if ($bytes >= 1048576) {
        return (int)round($bytes / 1048576) . 'M';
    }
    if ($bytes >= 1024) {
        return (int)round($bytes / 1024) . 'K';
    }
    return $bytes . 'B';
}

$error = '';
$detected_sql = find_install_sql();

// Keep form defaults across validation errors and back navigation
$saved_db = (isset($_SESSION['db_cfg']) && is_array($_SESSION['db_cfg'])) ? $_SESSION['db_cfg'] : [];
$saved_raw_host = isset($saved_db['raw_host']) && is_string($saved_db['raw_host']) ? $saved_db['raw_host'] : (isset($saved_db['host']) && is_string($saved_db['host']) ? $saved_db['host'] : 'localhost');
$saved_raw_port = isset($saved_db['raw_port']) && is_string($saved_db['raw_port']) ? $saved_db['raw_port'] : (isset($saved_db['port']) && is_int($saved_db['port']) ? (string)$saved_db['port'] : '3306');
$saved_user     = isset($saved_db['user']) && is_string($saved_db['user']) ? $saved_db['user'] : '';
$saved_name     = isset($saved_db['name']) && is_string($saved_db['name']) ? $saved_db['name'] : 'hlstatsx';

$form_db_host = trim((string)($_POST['db_host'] ?? $saved_raw_host));
$form_db_port = trim((string)($_POST['db_port'] ?? $saved_raw_port));
$form_db_user = trim((string)($_POST['db_user'] ?? $saved_user));
$form_db_name = trim((string)($_POST['db_name'] ?? $saved_name));

$form_site_name       = trim((string)($_POST['site_name'] ?? 'HLstatsX Community Edition'));
$form_site_url        = trim((string)($_POST['site_url'] ?? $detected_url));
$form_admin_user      = trim((string)($_POST['admin_user'] ?? 'admin'));
$form_trusted_proxies = trim((string)($_POST['trusted_proxies'] ?? '127.0.0.1,::1'));
$form_mist_insecure   = (($_POST['mist_insecure_tls'] ?? 'false') === 'true') ? 'true' : 'false';

// -------------------------------------------------------------------------
// 2. STEP WORKFLOW HANDLERS
// -------------------------------------------------------------------------

// Enforce step ordering
if ($step === 3 && (empty($_SESSION['db_cfg']) || !is_array($_SESSION['db_cfg']))) {
    header('Location: install.php?step=2');
    exit;
}
if ($step === 4 && (empty($_SESSION['db_cfg']) || !is_array($_SESSION['db_cfg']) || empty($_SESSION['schema_ok']))) {
    header('Location: install.php?step=' . (empty($_SESSION['db_cfg']) || !is_array($_SESSION['db_cfg']) ? '2' : '3'));
    exit;
}
if ($step === 5 && empty($_SESSION['install_completed'])) {
    header('Location: install.php?step=1');
    exit;
}

// STEP 2: Test database connection, verify engine version, and auto-create database if needed
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $db_host = $form_db_host;
    $db_port = ctype_digit($form_db_port) ? (int)$form_db_port : -1;
    $db_user = $form_db_user;
    $db_pass = (string)($_POST['db_pass'] ?? '');
    $db_name = $form_db_name;

    if (!install_db_rate_limit(false)) {
        http_response_code(429);
        $error = 'Too many failed database connection attempts from your IP. Please wait 15 minutes and try again.';
    } elseif ($db_host === '' || $db_user === '' || $db_name === '') {
        $error = 'Database Host, Username, and Database Name are required.';
    } elseif ($db_port < 1 || $db_port > 65535) {
        $error = 'Database Port must be a valid port number between 1 and 65535.';
    } elseif (preg_match('/^[A-Za-z0-9_\-]+$/', $db_name) !== 1) {
        $error = 'Database Name may only contain letters, numbers, underscores, and hyphens.';
    } else {
        $clean_host = (preg_match('/^\[([^\]]+)\]$/', $db_host, $hm) === 1) ? $hm[1] : $db_host;
        if ($db_port !== 3306 && filter_var($clean_host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $addr_str = "[{$clean_host}]:{$db_port}";
        } else {
            $addr_str = ($db_port !== 3306 && !str_contains($clean_host, ':')) ? "{$clean_host}:{$db_port}" : $clean_host;
        }
        $parsed = parse_db_addr($addr_str);

        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($parsed['host'], $db_user, $db_pass, '', $parsed['port'], $parsed['socket']);

        if ($conn->connect_errno) {
            install_db_rate_limit(true);
            $error = 'Could not connect to MySQL/MariaDB server: ' . $conn->connect_error;
        } else {
            install_db_rate_limit(false, true);
            $ver_error = check_db_server_version($conn);
            if ($ver_error !== null) {
                $error = $ver_error;
            } elseif (!$conn->select_db($db_name)) {
                $created = $conn->query(
                    "CREATE DATABASE IF NOT EXISTS `{$db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );
                // select_db() can succeed after CREATE DATABASE (PHPStan treats it as pure)
                // @phpstan-ignore booleanNot.alwaysTrue, booleanOr.alwaysTrue
                if (!$created || !$conn->select_db($db_name)) {
                    $error = "Database '{$db_name}' does not exist and could not be created automatically ("
                        . $conn->error . "). Please create it manually and try again.";
                }
            }

            if ($error === '') {
                $conn->set_charset('utf8mb4');
                session_regenerate_id(true);
                unset($_SESSION['schema_ok'], $_SESSION['fresh_import']);
                $_SESSION['db_cfg'] = [
                    'addr'     => $addr_str,
                    'raw_host' => $db_host,
                    'raw_port' => (string)$db_port,
                    'host'     => $parsed['host'],
                    'port'     => $parsed['port'],
                    'socket'   => $parsed['socket'],
                    'user'     => $db_user,
                    'pass'     => $db_pass,
                    'name'     => $db_name,
                ];
                header('Location: install.php?step=3');
                exit;
            }
            $conn->close();
        }
    }
}

// Extract typed DB connection settings from session
$cfg = (isset($_SESSION['db_cfg']) && is_array($_SESSION['db_cfg'])) ? $_SESSION['db_cfg'] : [];
$cfg_host   = isset($cfg['host']) && is_string($cfg['host']) ? $cfg['host'] : 'localhost';
$cfg_port   = isset($cfg['port']) && is_int($cfg['port']) ? $cfg['port'] : 3306;
$cfg_socket = isset($cfg['socket']) && is_string($cfg['socket']) ? $cfg['socket'] : null;
$cfg_user   = isset($cfg['user']) && is_string($cfg['user']) ? $cfg['user'] : '';
$cfg_pass   = isset($cfg['pass']) && is_string($cfg['pass']) ? $cfg['pass'] : '';
$cfg_name   = isset($cfg['name']) && is_string($cfg['name']) ? $cfg['name'] : '';
$cfg_addr   = isset($cfg['addr']) && is_string($cfg['addr']) ? $cfg['addr'] : $cfg_host;

// Check whether target DB already has schema tables when viewing Step 3
$existing_schema_detected = false;
if ($step === 3 && $cfg_host !== '' && $cfg_user !== '' && $cfg_name !== '') {
    mysqli_report(MYSQLI_REPORT_OFF);
    $probe_conn = @new mysqli($cfg_host, $cfg_user, $cfg_pass, $cfg_name, $cfg_port, $cfg_socket);
    if (!$probe_conn->connect_errno) {
        $existing_schema_detected = has_existing_schema($probe_conn);
        $probe_conn->close();
    }
}

// STEP 3: Import SQL schema from local file, GitHub repository, upload, or existing tables
if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string)($_POST['schema_action'] ?? 'import');
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($cfg_host, $cfg_user, $cfg_pass, $cfg_name, $cfg_port, $cfg_socket);

    if ($conn->connect_errno) {
        $error = 'Database connection error: ' . $conn->connect_error;
    } else {
        $conn->set_charset('utf8mb4');

        if ($action !== 'skip' && has_existing_schema($conn)) {
            $error = 'Existing HLstatsX tables detected. Choose "Use Existing Tables" to continue, or use an empty database for a fresh SQL import.';
        } elseif ($action === 'skip') {
            $existing_err = has_existing_schema($conn) ? validate_hlstats_schema($conn) : '';
            if (has_existing_schema($conn) && $existing_err === '') {
                $_SESSION['schema_ok'] = true;
                $_SESSION['fresh_import'] = false;
                $conn->close();
                header('Location: install.php?step=4');
                exit;
            } elseif ($existing_err !== '') {
                $error = $existing_err;
            } else {
                $error = 'Core HLstatsX tables were not found in this database. Please import install.sql first.';
            }
        } elseif ($action === 'github') {
            $dl = fetch_github_install_sql();
            if (!$dl['ok']) {
                $error = $dl['error'];
            } else {
                $import_error = execute_sql_import($conn, $dl['content']);
                if ($import_error === '') {
                    $_SESSION['schema_ok'] = true;
                    $_SESSION['fresh_import'] = true;
                    $conn->close();
                    header('Location: install.php?step=4');
                    exit;
                } else {
                    $error = 'Failed to import schema from GitHub: ' . $import_error;
                }
            }
        } elseif ($action === 'upload') {
            $uploaded = $_FILES['sql_file'] ?? null;
            $upload_err = (is_array($uploaded) && isset($uploaded['error']) && is_int($uploaded['error']))
                ? $uploaded['error']
                : UPLOAD_ERR_NO_FILE;
            $tmp_path = (is_array($uploaded) && isset($uploaded['tmp_name']) && is_string($uploaded['tmp_name']))
                ? $uploaded['tmp_name']
                : '';

            if ($upload_err === UPLOAD_ERR_INI_SIZE || $upload_err === UPLOAD_ERR_FORM_SIZE) {
                $max_ul = (string)ini_get('upload_max_filesize');
                $error = "Uploaded file exceeds PHP upload_max_filesize ({$max_ul}). Please place install.sql in ../sql/install.sql or use GitHub import.";
            } elseif ($upload_err !== UPLOAD_ERR_OK || $tmp_path === '' || !is_uploaded_file($tmp_path)) {
                $error = 'Please choose a valid install.sql file to upload.';
            } else {
                $sql_content = file_get_contents($tmp_path);
                if ($sql_content === false) {
                    $error = 'Failed to read the uploaded SQL file.';
                } else {
                    $import_error = execute_sql_import($conn, $sql_content);
                    if ($import_error === '') {
                        $_SESSION['schema_ok'] = true;
                        $_SESSION['fresh_import'] = true;
                        $conn->close();
                        header('Location: install.php?step=4');
                        exit;
                    } else {
                        $error = 'Failed to import uploaded SQL file: ' . $import_error;
                    }
                }
            }
        } else {
            if ($detected_sql === null) {
                $error = 'Local install.sql file was not found. Use GitHub import or upload the file below.';
            } else {
                $sql_content = file_get_contents($detected_sql['path']);
                if ($sql_content === false) {
                    $error = 'Failed to read ' . $detected_sql['label'] . '.';
                } else {
                    $import_error = execute_sql_import($conn, $sql_content);
                    if ($import_error === '') {
                        $_SESSION['schema_ok'] = true;
                        $_SESSION['fresh_import'] = true;
                        $conn->close();
                        header('Location: install.php?step=4');
                        exit;
                    } else {
                        $error = 'Failed to import ' . $detected_sql['label'] . ': ' . $import_error;
                    }
                }
            }
        }
        $conn->close();
    }
}

// STEP 4: Save site options, create Argon2id admin user, and generate config.php
if ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $site_name   = $form_site_name;
    $site_url    = rtrim($form_site_url, '/') . '/';
    $admin_user  = $form_admin_user;
    $admin_pass  = (string)($_POST['admin_pass'] ?? '');
    $admin_pass2 = (string)($_POST['admin_pass2'] ?? '');

    // Validate and normalize comma-separated trusted proxy IPs
    $trusted_proxies = '127.0.0.1,::1';
    $proxy_error = false;
    if ($form_trusted_proxies !== '') {
        $proxy_candidates = array_filter(array_map('trim', explode(',', $form_trusted_proxies)), static fn(string $v): bool => $v !== '');
        foreach ($proxy_candidates as $p_ip) {
            if (filter_var($p_ip, FILTER_VALIDATE_IP) === false) {
                $proxy_error = true;
                break;
            }
        }
        if (!$proxy_error && !empty($proxy_candidates)) {
            $trusted_proxies = implode(',', $proxy_candidates);
        }
    }

    $weak_passwords = ['123456', '12345678', 'password', 'admin123', 'qwerty123'];

    if ($site_name === '') {
        $error = 'Community / Site Name cannot be empty.';
    } elseif (preg_match('/^https?:\/\//i', $site_url) !== 1 || filter_var($site_url, FILTER_VALIDATE_URL) === false) {
        $error = 'Public Web URL must be a valid http:// or https:// URL.';
    } elseif ($admin_user === '' || strlen($admin_user) > 32) {
        $error = 'Admin username must be between 1 and 32 characters.';
    } elseif (preg_match('/^[A-Za-z0-9_.\-]+$/', $admin_user) !== 1) {
        $error = 'Admin username may only contain letters, numbers, dots, underscores, and hyphens.';
    } elseif (strlen($admin_pass) < 8) {
        $error = 'Admin password must be at least 8 characters long.';
    } elseif (in_array(strtolower($admin_pass), $weak_passwords, true) || strtolower($admin_pass) === strtolower($admin_user)) {
        $error = 'Please choose a stronger admin password (avoid common passwords or the username).';
    } elseif ($admin_pass !== $admin_pass2) {
        $error = 'Admin passwords do not match.';
    } elseif ($proxy_error) {
        $error = 'Trusted Proxies must be a comma-separated list of valid IPv4 or IPv6 addresses.';
    } else {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($cfg_host, $cfg_user, $cfg_pass, $cfg_name, $cfg_port, $cfg_socket);

        if ($conn->connect_errno) {
            $error = 'Database connection error: ' . $conn->connect_error;
        } else {
            $conn->set_charset('utf8mb4');

            $schema_err = validate_hlstats_schema($conn);
            if ($schema_err !== '') {
                $error = $schema_err;
            } else {
                // Self-heal legacy hlstats_Users columns (e.g. old char(32)/varchar(32)/varchar(64) MD5 schemas)
                $check_pwd_col = $conn->query("SHOW COLUMNS FROM `hlstats_Users` LIKE 'password'");
                $pwd_col_info = ($check_pwd_col instanceof mysqli_result) ? $check_pwd_col->fetch_assoc() : null;
                if ($check_pwd_col instanceof mysqli_result) {
                    $check_pwd_col->free();
                }
                $pwd_col_type = is_array($pwd_col_info) ? (string)($pwd_col_info['Type'] ?? $pwd_col_info['type'] ?? '') : '';
                if (is_array($pwd_col_info) && preg_match('/(?:var)?char\((\d+)\)/i', $pwd_col_type, $m) === 1 && (int)$m[1] < 255) {
                    $conn->query("ALTER TABLE `hlstats_Users` MODIFY `password` varchar(255) NOT NULL default ''");
                }

                $check_usr_col = $conn->query("SHOW COLUMNS FROM `hlstats_Users` LIKE 'username'");
                $usr_col_info = ($check_usr_col instanceof mysqli_result) ? $check_usr_col->fetch_assoc() : null;
                if ($check_usr_col instanceof mysqli_result) {
                    $check_usr_col->free();
                }
                $usr_col_type = is_array($usr_col_info) ? (string)($usr_col_info['Type'] ?? $usr_col_info['type'] ?? '') : '';
                if (is_array($usr_col_info) && preg_match('/(?:var)?char\((\d+)\)/i', $usr_col_type, $m) === 1 && (int)$m[1] < 32) {
                    $conn->query("ALTER TABLE `hlstats_Users` MODIFY `username` varchar(32) NOT NULL default ''");
                }

                // Hash password using Argon2id (or strongest available default)
                $algo = (defined('PASSWORD_ARGON2ID') && in_array('argon2id', password_algos(), true))
                    ? PASSWORD_ARGON2ID
                    : PASSWORD_DEFAULT;
                $hashed_pass = password_hash($admin_pass, $algo);

                // On fresh schema import, remove only seeded accounts that still use the documented default
                // password (123456). Other users (e.g. from a restored backup) are left untouched.
                if (!empty($_SESSION['fresh_import'])) {
                    $seed_res = $conn->query('SELECT `username`, `password` FROM `hlstats_Users`');
                    $seed_del = $conn->prepare('DELETE FROM `hlstats_Users` WHERE `username` = ?');
                    if ($seed_res instanceof mysqli_result && $seed_del) {
                        while ($seed_row = $seed_res->fetch_assoc()) {
                            $seed_name = (string)($seed_row['username'] ?? '');
                            $seed_hash = (string)($seed_row['password'] ?? '');
                            $seed_default = ($seed_hash !== '') && (
                                password_verify('123456', $seed_hash)
                                || (preg_match('/^[a-f0-9]{32}$/i', $seed_hash) === 1 && hash_equals(strtolower($seed_hash), md5('123456')))
                            );
                            if ($seed_default) {
                                $seed_del->bind_param('s', $seed_name);
                                $seed_del->execute();
                            }
                        }
                    }
                    if ($seed_res instanceof mysqli_result) {
                        $seed_res->free();
                    }
                    if ($seed_del) {
                        $seed_del->close();
                    }
                }

                // Create the super-admin account via prepared statements; never overwrite an existing account
                $stmt_chk = $conn->prepare('SELECT 1 FROM `hlstats_Users` WHERE `username` = ? LIMIT 1');
                $stmt_ins = $conn->prepare('INSERT INTO `hlstats_Users` (`username`, `password`, `acclevel`, `playerId`) VALUES (?, ?, 100, 0)');

                if (!$stmt_chk || !$stmt_ins) {
                    $error = 'Failed to prepare user account query: ' . $conn->error;
                } else {
                    $stmt_chk->bind_param('s', $admin_user);
                    $stmt_chk->execute();
                    $stmt_chk->store_result();
                    $user_exists = ($stmt_chk->num_rows > 0);
                    $stmt_chk->close();

                    if ($user_exists) {
                        $error = 'An account named "' . $admin_user . '" already exists in this database. Choose a different administrator username.';
                    } else {
                        $stmt_ins->bind_param('ss', $admin_user, $hashed_pass);
                        if (!$stmt_ins->execute()) {
                            $error = 'Failed to create administrator account: ' . $stmt_ins->error;
                        }
                    }
                    $stmt_ins->close();
                }

            }

            // Update site options (opttype >= 1 is required by getOptions() in functions.php)
            if ($error === '') {
                $stmt_opt = $conn->prepare(
                    'INSERT INTO `hlstats_Options` (`keyname`, `value`, `opttype`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
                );
                if ($stmt_opt) {
                    $k1 = 'sitename';
                    $stmt_opt->bind_param('ss', $k1, $site_name);
                    $stmt_opt->execute();

                    $k2 = 'siteurl';
                    $stmt_opt->bind_param('ss', $k2, $site_url);
                    $stmt_opt->execute();
                    $stmt_opt->close();
                }

                // Generate config.php matching the exact HLstatsX:CE defineVar() structure
                $mist_insecure   = ($form_mist_insecure === 'true') ? 'true' : 'false';

                $db_addr_exp         = export_php_string($cfg_addr);
                $db_user_exp         = export_php_string($cfg_user);
                $db_pass_exp         = export_php_string($cfg_pass);
                $db_name_exp         = export_php_string($cfg_name);
                $trusted_proxies_exp = export_php_string($trusted_proxies);

                $config_code = <<<PHP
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

if (!defined("IN_HLSTATS")) {
        die("Do not access this file directly.");
}

function defineVar(string \$name, mixed \$default): void {
    \$value = getenv(\$name) ? getenv(\$name) : \$default;
    \$value = gettype(\$default) == 'boolean' && \$value == 'false' ? false : \$value; // Fix string 'false' becoming true for boolean when using settype
    settype(\$value, gettype(\$default));
    define(\$name, \$value);
}

// DB_ADDR - The address of the database server, in host:port format.
//           (You might also try setting this to e.g. ":/tmp/mysql.sock" to
//           use a Unix domain socket, if your mysqld is on the same box as
//           your web server.)
defineVar("DB_ADDR", {$db_addr_exp});

// DB_USER - The username to connect to the database as
defineVar("DB_USER", {$db_user_exp});

// DB_PASS - The password for DB_USER
defineVar("DB_PASS", {$db_pass_exp});

// DB_NAME - The name of the database
defineVar("DB_NAME", {$db_name_exp});

// DB_TYPE - The database server type. Only "mysql" is supported currently
defineVar("DB_TYPE", 'mysql');

// default 'utf8mb4'
defineVar("DB_CHARSET", 'utf8mb4');

// default 'utf8mb4_unicode_ci'
defineVar("DB_COLLATE", 'utf8mb4_unicode_ci');

// DB_PCONNECT - Set to 1 to use persistent database connections. Persistent
//               connections can give better performance, but may overload
//               the database server. Set to 0 to use non-persistent
//               connections.
defineVar("DB_PCONNECT", 0);

// INCLUDE_PATH - Filesystem path to the includes directory, relative to hlstats.php. This must be specified
//              as a relative path.
//
//                Under Windows, make sure you use forward slash (/) instead
//                of back slash (\) and use absolute paths if you are having any issue.
defineVar("INCLUDE_PATH", './includes');


// PAGE_PATH - Filesystem path to the pages directory, relative to hlstats.php. This must be specified
//              as a relative path.
//
//                Under Windows, make sure you use forward slash (/) instead
//                of back slash (\) and use absolute paths if you are having any issue.
defineVar("PAGE_PATH", './pages');


// IMAGE_PATH - Filesystem path to the hlstatsimg directory, relative to hlstats.php. This must be specified
//              as a relative path.
//
//                Under Windows, make sure you use forward slash (/) instead
//                of back slash (\) and use absolute paths if you are having any issue.
//
//              Note: the progress directory under hlstatsimg must be writable!!
defineVar("IMAGE_PATH", './hlstatsimg');

// How often dynamically generated images are updated (in seconds)
defineVar("IMAGE_UPDATE_INTERVAL", 300);

defineVar('GOOGLE_MAPS_API_KEY', "");

// HLX_TRUSTED_PROXIES - Comma-separated list of localhost, trusted reverse proxy, Cloudflare, or Docker gateway IPs.
defineVar("HLX_TRUSTED_PROXIES", {$trusted_proxies_exp});

// HLX_MIST_INSECURE_TLS - Set to true only if your MistServer uses a self-signed HTTPS certificate.
//                         Default false = TLS certificates are verified.
defineVar("HLX_MIST_INSECURE_TLS", {$mist_insecure});

defineVar("DB_DEBUG", false);

?>
PHP;
                if (@file_put_contents($config_file, $config_code, LOCK_EX) !== false) {
                    @chmod($config_file, 0640); // DB password inside: not world-readable
                    // Inspect live MariaDB/MySQL tuning variables for Step 5 recommendations
                    $tuning_info = [
                        'is_mariadb' => true,
                        'version'    => '',
                        'vars'       => [],
                    ];
                    $ver_res = $conn->query('SELECT VERSION()');
                    if ($ver_res instanceof mysqli_result) {
                        $ver_row = $ver_res->fetch_row();
                        if (is_array($ver_row) && isset($ver_row[0])) {
                            $tuning_info['version'] = (string)$ver_row[0];
                            $tuning_info['is_mariadb'] = (stripos($tuning_info['version'], 'mariadb') !== false);
                        }
                        $ver_res->free();
                    }
                    $var_res = $conn->query(
                        "SHOW VARIABLES WHERE Variable_name IN (
                            'innodb_buffer_pool_size',
                            'innodb_flush_log_at_trx_commit',
                            'innodb_log_buffer_size',
                            'max_connections',
                            'table_open_cache',
                            'character_set_server',
                            'collation_server'
                        )"
                    );
                    if ($var_res instanceof mysqli_result) {
                        while ($v_row = $var_res->fetch_assoc()) {
                            if (isset($v_row['Variable_name'], $v_row['Value'])) {
                                $tuning_info['vars'][(string)$v_row['Variable_name']] = (string)$v_row['Value'];
                            }
                        }
                        $var_res->free();
                    }

                    // Check whether imported/existing schema requires pending DB Updater migrations
                    $db_ver_num = 0;
                    $dbv_res = $conn->query("SELECT `value` FROM `hlstats_Options` WHERE `keyname` = 'dbversion' LIMIT 1");
                    if ($dbv_res instanceof mysqli_result) {
                        $dbv_row = $dbv_res->fetch_row();
                        if (is_array($dbv_row) && isset($dbv_row[0]) && is_numeric($dbv_row[0])) {
                            $db_ver_num = (int)$dbv_row[0];
                        }
                        $dbv_res->free();
                    }
                    $tuning_info['dbversion'] = $db_ver_num;
                    $tuning_info['pending_update'] = ($db_ver_num > 0 && is_file(__DIR__ . '/updater/' . ($db_ver_num + 1) . '.php'));

                    unset($_SESSION['db_cfg'], $_SESSION['schema_ok'], $_SESSION['fresh_import']);
                    session_regenerate_id(true);
                    $_SESSION['db_tuning'] = $tuning_info;
                    $_SESSION['install_completed'] = true;
                    header('Location: install.php?step=5');
                    exit;
                } else {
                    $error = 'Failed to write config.php. Please check directory permissions for the web root.';
                }
            }
            $conn->close();
        }
    }
}

// STEP 5: Optional one-click self-deletion of install.php after successful setup
if ($step === 5 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $finish_action = (string)($_POST['finish_action'] ?? '');
    if ($finish_action === 'self_delete' && !empty($_SESSION['install_completed']) && is_file($config_file)) {
        if (@unlink(__FILE__)) {
            unset($_SESSION['install_completed'], $_SESSION['db_tuning'], $_SESSION['install_csrf']);
            header('Location: ' . $webroot . '/hlstats.php?mode=admin');
            exit;
        }
        $error = 'Automatic deletion failed due to filesystem permissions. Please delete install.php manually via SSH or FTP (rm -f install.php).';
    }
}

$has_sourcebans = is_file(__DIR__ . '/styles/sourcebans.css');
$has_responsive_styles = is_file(__DIR__ . '/styles/modern-responsive.css');
$has_responsive_root = is_file(__DIR__ . '/modern-responsive.css');
$has_logo = is_file($icon_paths['fs'] . '/title.png');
$has_favicon = is_file(__DIR__ . '/favicon.ico');
$can_remote_fetch = extension_loaded('curl') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="theme-color" content="#1a1a1a" />
    <title>HLstatsX:CE - Web Installer Wizard</title>
    <?php if ($has_favicon): ?>
        <link rel="SHORTCUT ICON" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/favicon.ico" />
    <?php endif; ?>
    <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstats.css" />
    <?php if ($has_sourcebans): ?>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/styles/sourcebans.css" />
    <?php endif; ?>
    <?php if ($has_responsive_styles): ?>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/styles/modern-responsive.css?v=1.5" />
    <?php elseif ($has_responsive_root): ?>
        <link rel="stylesheet" type="text/css" href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/modern-responsive.css" />
    <?php endif; ?>
    <style>
        /* Installer layout harmonized with HLstatsX:CE SourceBans & Modern-Responsive themes */
        :root {
            --inst-surface: #ffffff;
            --inst-border: #aeaeae;
            --inst-text: #000000;
            --inst-muted: #555555;
            --inst-input-bg: #ffffff;
            --inst-btn-bg: #282828;
            --inst-btn-hover: #3f3f3f;
            --inst-btn-text: #ffffff;
            --inst-ok: #008000;
            --inst-warn: #b35900;
            --inst-bad: #cc0000;
            --inst-warn-bg: #cc0000;
            --inst-panel-head-bg: #585f68;
            --inst-panel-head-hover: #68707a;
            --inst-panel-head-text: #ffffff;
            --inst-panel-body-bg: #fafafa;
            --inst-code-bg: #f3f5f7;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --inst-surface: #1e1e1e;
                --inst-border: #707070;
                --inst-text: #ffffff;
                --inst-muted: #b5b5b5;
                --inst-input-bg: #121212;
                --inst-btn-bg: #222222;
                --inst-btn-hover: #333333;
                --inst-btn-text: #ffffff;
                --inst-ok: #4cff4c;
                --inst-warn: #ffdb1a;
                --inst-bad: #ff859a;
                --inst-warn-bg: #b00020;
                --inst-panel-head-bg: #363b42;
                --inst-panel-head-hover: #444a53;
                --inst-panel-head-text: #ffffff;
                --inst-panel-body-bg: #272a30;
                --inst-code-bg: #1f2227;
            }
        }

        .headerblock {
            background-color: #282828;
        }

        .location {
            background-color: #3a3a3a;
        }

        .inst-container {
            max-width: 760px;
            margin: 10px auto 20px auto;
            padding: 0 8px;
        }

        .inst-steps {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid var(--inst-border);
            background-color: var(--inst-surface);
            margin-bottom: 14px;
        }

        .inst-step {
            font-size: 11px;
            font-weight: bold;
            color: var(--inst-muted);
        }

        .inst-step.active {
            color: var(--inst-text);
            text-decoration: underline;
        }

        .inst-step.done {
            color: var(--inst-ok);
        }

        a.inst-step {
            text-decoration: none;
        }

        a.inst-step.done {
            color: var(--inst-ok) !important;
        }

        a.inst-step.done:hover {
            text-decoration: underline !important;
        }

        .inst-status-ok {
            color: var(--inst-ok);
            font-weight: bold;
        }

        .inst-status-warn {
            color: var(--inst-warn);
            font-weight: bold;
        }

        .inst-status-bad {
            color: var(--inst-bad);
            font-weight: bold;
        }

        .inst-error-box {
            border: 1px solid var(--inst-bad);
            margin-bottom: 14px;
        }

        .inst-form-table td {
            vertical-align: middle;
        }

        .inst-label {
            width: 38%;
            font-weight: bold;
            color: var(--inst-text);
        }

        .inst-input {
            width: 100% !important;
            min-width: 0 !important;
            padding: 6px 8px;
            background-color: var(--inst-input-bg);
            color: var(--inst-text);
            border: 1px solid var(--inst-border);
            border-radius: 3px;
            margin-bottom: 0 !important;
        }

        .inst-pwd-wrap {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .inst-pwd-wrap .inst-input {
            padding-right: 34px;
        }

        .inst-eye-btn {
            position: absolute;
            right: 6px;
            background: none !important;
            border: none !important;
            cursor: pointer;
            font-size: 14px;
            padding: 2px 4px;
            color: var(--inst-muted);
            user-select: none;
            box-shadow: none !important;
            margin: 0 !important;
            width: auto !important;
            min-width: unset !important;
            height: auto !important;
        }

        .inst-btn {
            display: inline-block;
            padding: 7px 16px;
            background-color: var(--inst-btn-bg);
            color: var(--inst-btn-text) !important;
            border: 1px solid var(--inst-border);
            border-radius: 3px;
            font-weight: bold;
            font-size: 11px;
            cursor: pointer;
            text-decoration: none !important;
        }

        .inst-btn:hover {
            background-color: var(--inst-btn-hover);
            color: var(--inst-btn-text) !important;
        }

        .inst-btn:disabled,
        .inst-btn[disabled] {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
        }

        .inst-btn-primary {
            padding: 9px 20px;
            font-size: 12px;
        }

        .inst-warn-delete {
            background-color: var(--inst-warn-bg);
            color: #ffffff;
            padding: 14px;
            border-radius: 3px;
            font-weight: bold;
            text-align: center;
            margin: 16px 0;
            line-height: 1.5;
        }

        .inst-notice-warn {
            border: 1px solid var(--inst-warn);
            background-color: var(--inst-panel-body-bg);
            color: var(--inst-text);
            padding: 10px 12px;
            border-radius: 3px;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .inst-btn-danger {
            background-color: var(--inst-warn-bg) !important;
            color: #ffffff !important;
            border-color: var(--inst-warn-bg) !important;
        }

        .inst-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-top: 12px;
        }

        .inst-panel {
            width: 100%;
            max-width: 100%;
            margin-top: 14px;
            box-sizing: border-box;
        }

        summary.data-table-head.inst-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            cursor: pointer;
            list-style: none;
            user-select: none;
            background-image: none !important;
            background-color: var(--inst-panel-head-bg) !important;
            color: var(--inst-panel-head-text) !important;
            border: 1px solid var(--inst-border) !important;
        }

        summary.data-table-head.inst-panel-head:hover {
            background-color: var(--inst-panel-head-hover) !important;
        }

        summary.inst-panel-head::-webkit-details-marker {
            display: none;
        }

        summary.inst-panel-head .inst-panel-title::before {
            content: "\25B8 ";
            display: inline-block;
            margin-right: 4px;
        }

        details.inst-panel[open] > summary.inst-panel-head .inst-panel-title::before {
            content: "\25BE ";
        }

        .inst-head-badge-ok {
            color: #4cff4c;
            font-weight: bold;
            font-size: 11px;
            white-space: nowrap;
        }

        .inst-head-badge-warn {
            color: #ffdb1a;
            font-weight: bold;
            font-size: 11px;
            white-space: nowrap;
        }

        .inst-panel-body {
            padding: 12px;
            border: 1px solid var(--inst-border);
            border-top: none;
            background-color: var(--inst-panel-body-bg);
            max-width: 100%;
            overflow: hidden;
        }

        .inst-code-wrap {
            position: relative;
            margin-top: 10px;
            max-width: 100%;
            min-width: 0;
        }

        .inst-code-block {
            margin: 0;
            padding: 10px 68px 10px 12px;
            max-width: 100%;
            background-color: var(--inst-code-bg);
            color: var(--inst-text);
            border: 1px solid var(--inst-border);
            border-radius: 3px;
            font-family: Consolas, "Courier New", monospace;
            font-size: 11px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
            overflow-wrap: anywhere;
            overflow-x: auto;
        }

        .inst-copy-btn {
            position: absolute;
            top: 6px;
            right: 6px;
            width: auto !important;
            min-width: unset !important;
            height: auto !important;
            margin: 0 !important;
            padding: 4px 10px !important;
            font-size: 10px !important;
            line-height: 1.2 !important;
        }

        .inst-actions input[type="submit"] {
            width: auto !important;
            min-width: unset !important;
            height: auto !important;
            margin-bottom: 0 !important;
        }

        @media screen and (max-width: 640px) {
            .content {
                margin-left: 2% !important;
                margin-right: 2% !important;
            }
            .inst-form-table tr,
            .inst-form-table td {
                display: block;
                width: 100% !important;
            }
            .inst-label {
                padding-bottom: 2px !important;
                border-bottom: none !important;
            }
        }
    </style>
</head>
<body>

<div class="block">
    <div class="headerblock">
        <div class="title">
            <?php if ($has_logo): ?>
                <img src="<?php echo htmlspecialchars($icon_paths['web'], ENT_QUOTES, 'UTF-8'); ?>/title.png" alt="HLstatsX Community Edition" title="HLstatsX Community Edition" />
            <?php else: ?>
                <span style="color:#FFFFFF; font-size:20px; font-weight:bold;">HLstatsX Community Edition</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="location" style="clear:both;width:100%;">
        <ul class="fNormal">
            <li>HLstatsX:CE <span class="arrow">&raquo;</span></li>
            <li>Web Installer Wizard <span class="arrow">&raquo;</span></li>
            <li><strong>Step <?php echo $step; ?> of 5</strong></li>
        </ul>
    </div>
    <div class="location_under" style="clear:both;width:100%;"></div>
</div>

<br />

<div class="content" style="clear:both;">
    <div class="inst-container">

        <!-- Step indicator bar -->
        <div class="inst-steps">
            <?php
            $wizard_steps = [
                1 => '1. Prerequisites',
                2 => '2. Database',
                3 => '3. Import Schema',
                4 => '4. Site &amp; Admin',
                5 => '5. Finished',
            ];
            foreach ($wizard_steps as $s_num => $s_label):
                $s_class = ($step === $s_num) ? 'active' : (($step > $s_num) ? 'done' : '');
                if ($s_num < $step && $step < 5):
            ?>
            <a href="install.php?step=<?php echo $s_num; ?>" class="inst-step <?php echo $s_class; ?>"><?php echo $s_label; ?></a>
            <?php else: ?>
            <span class="inst-step <?php echo $s_class; ?>"><?php echo $s_label; ?></span>
            <?php endif; endforeach; ?>
        </div>

        <?php if ($error !== ''): ?>
            <table class="data-table inst-error-box">
                <tr class="errorhead">
                    <td>Error</td>
                </tr>
                <tr class="errortext">
                    <td style="padding:10px;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            </table>
        <?php endif; ?>

        <!-- STEP 1: System requirements & directory permissions -->
        <?php if ($step === 1): ?>
            <?php
                $php_ver = PHP_VERSION;
                $php_ok  = version_compare($php_ver, '8.3.0', '>=');
                $ext_mysqli   = extension_loaded('mysqli');
                $ext_gd       = extension_loaded('gd') && function_exists('imagettftext');
                $ext_curl     = extension_loaded('curl');
                $ext_mb       = extension_loaded('mbstring');
                $ext_xml      = extension_loaded('simplexml');
                $ext_sockets  = extension_loaded('sockets');
                $is_64bit     = ((int)constant('PHP_INT_SIZE') >= 8);

                $session_ok     = is_session_storage_ok();
                $write_root     = is_file($config_file) ? is_writable($config_file) : is_writable(__DIR__);
                $progress_dir   = __DIR__ . '/hlstatsimg/progress';
                if (!is_dir($progress_dir) && is_dir(__DIR__ . '/hlstatsimg') && is_writable(__DIR__ . '/hlstatsimg')) {
                    @mkdir($progress_dir, 0755, true);
                }
                $write_progress = is_dir($progress_dir) && is_writable($progress_dir);
                $write_cache    = is_dir(__DIR__ . '/cache') ? is_writable(__DIR__ . '/cache') : is_writable(__DIR__);

                $all_ok = $php_ok && $ext_mysqli && $ext_gd && $ext_curl && $ext_mb && $ext_xml && $session_ok && $write_root && $write_progress;
            ?>
            <table class="data-table">
                <tr class="data-table-head">
                    <td class="fHeading">1. System Requirements &amp; Permissions</td>
                    <td class="fHeading" style="text-align:right;">Status</td>
                </tr>
                <tr class="bg1">
                    <td>PHP Engine (&gt;= 8.3 required)</td>
                    <td style="text-align:right;"><span class="<?php echo $php_ok ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo htmlspecialchars($php_ver, ENT_QUOTES, 'UTF-8'); ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>MySQLi Extension <small>(apt: <code>php-mysql</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_mysqli ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $ext_mysqli ? 'Enabled' : 'Missing'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>GD Image Library (with FreeType) <small>(apt: <code>php-gd</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_gd ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $ext_gd ? 'Enabled' : (extension_loaded('gd') ? 'Missing FreeType' : 'Missing'); ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>cURL Extension (Steam / Discord / GitHub API) <small>(apt: <code>php-curl</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_curl ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $ext_curl ? 'Enabled' : 'Missing'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>Mbstring Extension (UTF-8 Support) <small>(apt: <code>php-mbstring</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_mb ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $ext_mb ? 'Enabled' : 'Missing'; ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>SimpleXML Extension <small>(apt: <code>php-xml</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_xml ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $ext_xml ? 'Enabled' : 'Missing'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>Sockets Extension (recommended - Daemon Control) <small>(Debian/Ubuntu: part of <code>php-common</code>)</small></td>
                    <td style="text-align:right;"><span class="<?php echo $ext_sockets ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $ext_sockets ? 'Enabled' : 'Not enabled'; ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>64-bit PHP (recommended - SteamID64 handling)</td>
                    <td style="text-align:right;"><span class="<?php echo $is_64bit ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $is_64bit ? '64-bit' : '32-bit'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>PHP Session Storage</td>
                    <td style="text-align:right;"><span class="<?php echo $session_ok ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $session_ok ? 'Writable' : 'Not writable'; ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>Web Root Writable (to create <code>config.php</code>)</td>
                    <td style="text-align:right;"><span class="<?php echo $write_root ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $write_root ? 'Writable' : 'Read-only'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>Image Cache Writable (<code>hlstatsimg/progress/</code>)</td>
                    <td style="text-align:right;"><span class="<?php echo $write_progress ? 'inst-status-ok' : 'inst-status-bad'; ?>"><?php echo $write_progress ? 'Writable' : (is_dir($progress_dir) ? 'Read-only' : 'Missing'); ?></span></td>
                </tr>
                <tr class="bg2">
                    <td>Page Cache Writable (<code>cache/</code> - recommended)</td>
                    <td style="text-align:right;"><span class="<?php echo $write_cache ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $write_cache ? 'Writable' : 'Not writable'; ?></span></td>
                </tr>
                <tr class="bg1">
                    <td>SQL Schema Source (<code>../sql/install.sql</code> or GitHub)</td>
                    <td style="text-align:right;">
                        <?php if ($detected_sql !== null): ?>
                            <span class="inst-status-ok">Local (<?php echo htmlspecialchars($detected_sql['label'], ENT_QUOTES, 'UTF-8'); ?>)</span>
                        <?php elseif ($can_remote_fetch): ?>
                            <span class="inst-status-ok">GitHub / Upload in Step 3</span>
                        <?php else: ?>
                            <span class="inst-status-warn">Manual Upload in Step 3</span>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <p style="margin:8px 0 0 0;opacity:.8;">Package names are for Debian/Ubuntu (use <code>php8.4-mysql</code> style names for a specific PHP version). Restart PHP-FPM / Apache after installing an extension.</p>

            <div class="inst-actions" style="justify-content:flex-end;">
                <?php if ($all_ok): ?>
                    <a href="install.php?step=2" class="inst-btn inst-btn-primary">Continue to Database Setup &rarr;</a>
                <?php else: ?>
                    <span class="inst-status-bad">Please resolve all required red items above before continuing.</span>
                <?php endif; ?>
            </div>

        <!-- STEP 2: Database credentials -->
        <?php elseif ($step === 2): ?>
            <form method="post" action="install.php?step=2">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                <table class="data-table inst-form-table">
                    <tr class="data-table-head">
                        <td colspan="2" class="fHeading">2. Database Connection Settings</td>
                    </tr>
                    <tr class="bg2">
                        <td colspan="2" class="fSmall">
                            Enter your MySQL/MariaDB credentials. If the target database does not exist yet, the installer will attempt to create it automatically with <code>utf8mb4_unicode_ci</code>.
                        </td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="db_host">Database Server / Host:</label></td>
                        <td><input id="db_host" class="inst-input" type="text" name="db_host" value="<?php echo htmlspecialchars($form_db_host, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg2">
                        <td class="inst-label"><label for="db_port">Database Port:</label></td>
                        <td><input id="db_port" class="inst-input" type="text" name="db_port" value="<?php echo htmlspecialchars($form_db_port, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="db_name">Database Name:</label></td>
                        <td><input id="db_name" class="inst-input" type="text" name="db_name" value="<?php echo htmlspecialchars($form_db_name, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg2">
                        <td class="inst-label"><label for="db_user">Database Username:</label></td>
                        <td><input id="db_user" class="inst-input" type="text" name="db_user" value="<?php echo htmlspecialchars($form_db_user, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="pwd_db">Database Password:</label></td>
                        <td>
                            <div class="inst-pwd-wrap">
                                <input id="pwd_db" class="inst-input" type="password" name="db_pass" />
                                <button type="button" class="inst-eye-btn" data-reveal="pwd_db" title="Hold to reveal password" aria-label="Hold to reveal password">&#128065;</button>
                            </div>
                        </td>
                    </tr>
                </table>
                <div class="inst-actions">
                    <a href="install.php?step=1" class="inst-btn">&larr; Back</a>
                    <input type="submit" value="Connect &amp; Verify &rarr;" class="inst-btn inst-btn-primary" />
                </div>
            </form>

        <!-- STEP 3: Import SQL schema (local file, GitHub raw, upload, or existing tables) -->
        <?php elseif ($step === 3): ?>
            <table class="data-table">
                <tr class="data-table-head">
                    <td class="fHeading">3. Database Schema Setup</td>
                </tr>
                <tr class="bg1">
                    <td style="padding:16px; line-height:1.6;">
                        Connection to database <strong><?php echo htmlspecialchars($cfg_name, ENT_QUOTES, 'UTF-8'); ?></strong> succeeded.
                        <?php if ($existing_schema_detected): ?>
                            <div class="inst-notice-warn" style="margin-top:12px;">
                                <span class="inst-status-warn">Existing HLstatsX tables detected!</span><br />
                                This database already contains <code>hlstats_Options</code> and <code>hlstats_Users</code>. Click <strong>Use Existing Tables &rarr;</strong> to keep your existing data, or only run an SQL import on an empty/reset database.
                            </div>
                        <?php endif; ?>
                        <?php if ($detected_sql !== null): ?>
                            <br />
                            Local schema file detected at <code><?php echo htmlspecialchars($detected_sql['label'], ENT_QUOTES, 'UTF-8'); ?></code>.
                        <?php else: ?>
                            <br />
                            No local <code>install.sql</code> file was found in <code>../sql/install.sql</code> or the web root.
                            <?php if ($can_remote_fetch): ?>
                                You can download and import the official schema directly from GitHub, or upload your own <code>install.sql</code> file below.
                            <?php else: ?>
                                Please upload <code>install.sql</code> from <code>src/sql/install.sql</code> below.
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($detected_sql === null): ?>
                    <tr class="bg2">
                        <td style="padding:16px;">
                            <form method="post" action="install.php?step=3" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                                <input type="hidden" name="schema_action" value="upload" />
                                <label for="sql_file"><strong>Upload <code>install.sql</code> manually (max <?php echo htmlspecialchars((string)ini_get('upload_max_filesize'), ENT_QUOTES, 'UTF-8'); ?>):</strong></label><br /><br />
                                <input id="sql_file" type="file" name="sql_file" accept=".sql"<?php echo $existing_schema_detected ? ' disabled="disabled"' : ' required'; ?> />
                                <div style="margin-top:12px;">
                                    <input type="submit" value="Upload &amp; Import SQL &rarr;" class="inst-btn"<?php echo $existing_schema_detected ? ' disabled="disabled" title="Database already contains HLstatsX tables"' : ''; ?> />
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>

            <div class="inst-actions">
                <a href="install.php?step=2" class="inst-btn">&larr; Back</a>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <?php if ($existing_schema_detected): ?>
                        <form method="post" action="install.php?step=3" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                            <input type="hidden" name="schema_action" value="skip" />
                            <input type="submit" value="Use Existing Tables &rarr;" class="inst-btn inst-btn-primary" />
                        </form>
                    <?php endif; ?>
                    <?php if ($detected_sql !== null): ?>
                        <form method="post" action="install.php?step=3" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                            <input type="hidden" name="schema_action" value="import" />
                            <input type="submit" value="Import <?php echo htmlspecialchars($detected_sql['label'], ENT_QUOTES, 'UTF-8'); ?> &rarr;" class="inst-btn<?php echo $existing_schema_detected ? '' : ' inst-btn-primary'; ?>"<?php echo $existing_schema_detected ? ' disabled="disabled" title="Database already contains HLstatsX tables"' : ''; ?> />
                        </form>
                    <?php elseif ($can_remote_fetch): ?>
                        <form method="post" action="install.php?step=3" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                            <input type="hidden" name="schema_action" value="github" />
                            <input type="submit" value="Download from GitHub &amp; Import &rarr;" class="inst-btn<?php echo $existing_schema_detected ? '' : ' inst-btn-primary'; ?>"<?php echo $existing_schema_detected ? ' disabled="disabled" title="Database already contains HLstatsX tables"' : ''; ?> />
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        <!-- STEP 4: Site settings & super-admin account -->
        <?php elseif ($step === 4): ?>
            <form method="post" action="install.php?step=4">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                <table class="data-table inst-form-table">
                    <tr class="data-table-head">
                        <td colspan="2" class="fHeading">4. Site Settings &amp; Administrator Account</td>
                    </tr>
                    <tr class="bg2">
                        <td colspan="2" class="fSmall">
                            Configure your community name, public web URL, and permanent administrator login credentials.
                        </td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="site_name">Community / Site Name:</label></td>
                        <td><input id="site_name" class="inst-input" type="text" name="site_name" value="<?php echo htmlspecialchars($form_site_name, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg2">
                        <td class="inst-label"><label for="site_url">Public Web URL:</label></td>
                        <td><input id="site_url" class="inst-input" type="text" name="site_url" value="<?php echo htmlspecialchars($form_site_url, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="admin_user">Admin Username:</label></td>
                        <td><input id="admin_user" class="inst-input" type="text" name="admin_user" maxlength="32" value="<?php echo htmlspecialchars($form_admin_user, ENT_QUOTES, 'UTF-8'); ?>" required /></td>
                    </tr>
                    <tr class="bg2">
                        <td class="inst-label"><label for="pwd_adm1">Admin Password (min. 8 chars):</label></td>
                        <td>
                            <div class="inst-pwd-wrap">
                                <input id="pwd_adm1" class="inst-input" type="password" name="admin_pass" minlength="8" required />
                                <button type="button" class="inst-eye-btn" data-reveal="pwd_adm1" title="Hold to reveal password" aria-label="Hold to reveal password">&#128065;</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="pwd_adm2">Confirm Admin Password:</label></td>
                        <td>
                            <div class="inst-pwd-wrap">
                                <input id="pwd_adm2" class="inst-input" type="password" name="admin_pass2" minlength="8" required />
                                <button type="button" class="inst-eye-btn" data-reveal="pwd_adm2" title="Hold to reveal password" aria-label="Hold to reveal password">&#128065;</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="bg2">
                        <td class="inst-label"><label for="trusted_proxies">Trusted Proxies (Optional):</label></td>
                        <td><input id="trusted_proxies" class="inst-input" type="text" name="trusted_proxies" value="<?php echo htmlspecialchars($form_trusted_proxies, ENT_QUOTES, 'UTF-8'); ?>" /></td>
                    </tr>
                    <tr class="bg1">
                        <td class="inst-label"><label for="mist_insecure_tls">MistServer Allow Self-Signed TLS:</label></td>
                        <td>
                            <select id="mist_insecure_tls" class="inst-input" name="mist_insecure_tls">
                                <option value="false"<?php echo $form_mist_insecure === 'false' ? ' selected="selected"' : ''; ?>>false (Default - Verify TLS certificates)</option>
                                <option value="true"<?php echo $form_mist_insecure === 'true' ? ' selected="selected"' : ''; ?>>true (Allow self-signed HTTPS certificate)</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <div class="inst-actions">
                    <a href="install.php?step=3" class="inst-btn">&larr; Back</a>
                    <input type="submit" value="Finish &amp; Generate config.php &rarr;" class="inst-btn inst-btn-primary" />
                </div>
            </form>

        <!-- STEP 5: Completion, security deletion, pending updater notice, DB tuning & automation guides -->
        <?php elseif ($step === 5): ?>
            <?php
                $db_tuning = (isset($_SESSION['db_tuning']) && is_array($_SESSION['db_tuning'])) ? $_SESSION['db_tuning'] : [];

                $tvars = (isset($db_tuning['vars']) && is_array($db_tuning['vars'])) ? $db_tuning['vars'] : [];
                $is_mariadb = isset($db_tuning['is_mariadb']) ? (bool)$db_tuning['is_mariadb'] : true;
                $db_ver_str = (isset($db_tuning['version']) && is_string($db_tuning['version'])) ? $db_tuning['version'] : '';
                $installed_dbver = (isset($db_tuning['dbversion']) && is_int($db_tuning['dbversion'])) ? $db_tuning['dbversion'] : 0;
                $pending_update  = !empty($db_tuning['pending_update']);

                $cnf_path = $is_mariadb ? '/etc/mysql/mariadb.conf.d/60-hlstatsx.cnf' : '/etc/mysql/mysql.conf.d/60-hlstatsx.cnf';
                $svc_name = $is_mariadb ? 'mariadb' : 'mysql';

                $cur_pool  = isset($tvars['innodb_buffer_pool_size']) ? (int)(string)$tvars['innodb_buffer_pool_size'] : null;
                $cur_flush = isset($tvars['innodb_flush_log_at_trx_commit']) ? (int)(string)$tvars['innodb_flush_log_at_trx_commit'] : null;
                $cur_log   = isset($tvars['innodb_log_buffer_size']) ? (int)(string)$tvars['innodb_log_buffer_size'] : null;
                $cur_conn  = isset($tvars['max_connections']) ? (int)(string)$tvars['max_connections'] : null;
                $cur_cache = isset($tvars['table_open_cache']) ? (int)(string)$tvars['table_open_cache'] : null;
                $cur_cs    = isset($tvars['character_set_server']) ? (string)$tvars['character_set_server'] : '';
                $cur_coll  = isset($tvars['collation_server']) ? (string)$tvars['collation_server'] : '';

                $ok_pool  = ($cur_pool !== null && $cur_pool >= 536870912);
                $ok_flush = ($cur_flush === 2 || $cur_flush === 0);
                $ok_log   = ($cur_log !== null && $cur_log >= 16777216);
                $ok_conn  = ($cur_conn !== null && $cur_conn >= 200);
                $ok_cache = ($cur_cache !== null && $cur_cache >= 2000);
                $ok_cs    = (stripos($cur_cs, 'utf8mb4') === 0);
                $ok_coll  = ($cur_coll === 'utf8mb4_unicode_ci');

                $needs_tuning = !($ok_pool && $ok_flush && $ok_log && $ok_conn && $ok_cache && $ok_cs && $ok_coll);
                $can_self_delete = is_writable(__DIR__) && is_writable(__FILE__);

                $cnf_snippet = "# ====================================================================\n"
                    . "# HLstatsX: Community Edition - Dedicated Database Performance Tuning\n"
                    . "# Recommended configuration for high-frequency game log ingestion\n"
                    . "# Save to: {$cnf_path}\n"
                    . "# ====================================================================\n\n"
                    . "[mysqld]\n"
                    . "# --- HLstatsX:CE Performance Tuning ---\n"
                    . "innodb_buffer_pool_size        = 512M\n"
                    . "innodb_flush_log_at_trx_commit = 2\n"
                    . "innodb_log_buffer_size         = 16M\n"
                    . "max_connections                = 200\n"
                    . "table_open_cache               = 2000\n\n"
                    . "# --- UTF-8 default charset ---\n"
                    . "character-set-server           = utf8mb4\n"
                    . "collation-server               = utf8mb4_unicode_ci";
            ?>
            <table class="data-table">
                <tr class="data-table-head">
                    <td class="fHeading">5. Installation Completed Successfully</td>
                </tr>
                <tr class="bg1">
                    <td style="padding:18px;">
                        <div style="text-align:center; margin-bottom:14px;">
                            <div class="inst-status-ok" style="font-size:20px; margin-bottom:6px;">Success!</div>
                            <div style="font-size:13px; line-height:1.5;">
                                The HLstatsX:CE database schema is ready, your administrator account is secured with Argon2id, and <code>config.php</code> has been generated.
                            </div>
                        </div>

                        <?php if ($pending_update): ?>
                            <div class="inst-notice-warn">
                                <span class="inst-status-warn">Database Upgrade Required (DB Version <?php echo $installed_dbver; ?>):</span><br />
                                Your imported or existing schema is from an older release. Open <strong>Admin Panel &rarr; Tools &rarr; DB Updater</strong> to upgrade it to the latest version.
                            </div>
                        <?php endif; ?>

                        <div class="inst-warn-delete">
                            CRITICAL SECURITY NOTICE:<br />
                            You MUST delete <code>install.php</code> from your web server now!<br />
                            <code>rm -f install.php</code>
                        </div>

                        <div class="inst-actions">
                            <a href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstats.php" class="inst-btn inst-btn-primary">View Statistics Home</a>
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <?php if ($can_self_delete): ?>
                                    <form method="post" action="install.php?step=5" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string)$_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8'); ?>" />
                                        <input type="hidden" name="finish_action" value="self_delete" />
                                        <input type="submit" value="Delete install.php &amp; Open Admin &rarr;" class="inst-btn inst-btn-primary inst-btn-danger" />
                                    </form>
                                <?php endif; ?>
                                <a href="<?php echo htmlspecialchars($webroot, ENT_QUOTES, 'UTF-8'); ?>/hlstats.php?mode=admin" class="inst-btn inst-btn-primary">Open Admin Panel</a>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            <?php if (!empty($tvars)): ?>
                <details class="inst-panel"<?php echo $needs_tuning ? ' open="open"' : ''; ?>>
                    <summary class="data-table-head inst-panel-head">
                        <span class="fHeading inst-panel-title">Optional: MariaDB / MySQL Performance Tuning<?php echo $db_ver_str !== '' ? ' (' . htmlspecialchars($db_ver_str, ENT_QUOTES, 'UTF-8') . ')' : ''; ?></span>
                        <?php if ($needs_tuning): ?>
                            <span class="inst-head-badge-warn">Optimization Recommended</span>
                        <?php else: ?>
                            <span class="inst-head-badge-ok">Already Tuned</span>
                        <?php endif; ?>
                    </summary>
                    <div class="inst-panel-body">
                        <p class="fSmall" style="margin-top:0; line-height:1.5;">
                            HLstatsX:CE processes thousands of game events per minute. Stock MariaDB/MySQL defaults (especially <code>innodb_flush_log_at_trx_commit = 1</code> and <code>128M</code> buffer pool) can cause disk I/O bottlenecks. If you have root access to your database server (skip on shared hosting), apply the configuration below:
                        </p>
                        <table class="data-table" style="margin-bottom:10px;">
                            <tr class="data-table-head">
                                <td class="fSmall">Setting</td>
                                <td class="fSmall">Current</td>
                                <td class="fSmall">Recommended</td>
                            </tr>
                            <tr class="bg1">
                                <td><code>innodb_buffer_pool_size</code></td>
                                <td><span class="<?php echo $ok_pool ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $cur_pool !== null ? htmlspecialchars(format_bytes_short($cur_pool), ENT_QUOTES, 'UTF-8') : 'Unknown'; ?></span></td>
                                <td><code>512M</code> (1G&ndash;2G for 10M+ rows)</td>
                            </tr>
                            <tr class="bg2">
                                <td><code>innodb_flush_log_at_trx_commit</code></td>
                                <td><span class="<?php echo $ok_flush ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $cur_flush !== null ? (string)$cur_flush : 'Unknown'; ?></span></td>
                                <td><code>2</code> (10x&ndash;30x faster log ingestion)</td>
                            </tr>
                            <tr class="bg1">
                                <td><code>innodb_log_buffer_size</code></td>
                                <td><span class="<?php echo $ok_log ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $cur_log !== null ? htmlspecialchars(format_bytes_short($cur_log), ENT_QUOTES, 'UTF-8') : 'Unknown'; ?></span></td>
                                <td><code>16M</code> (32M for large batches)</td>
                            </tr>
                            <tr class="bg2">
                                <td><code>max_connections</code></td>
                                <td><span class="<?php echo $ok_conn ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $cur_conn !== null ? (string)$cur_conn : 'Unknown'; ?></span></td>
                                <td><code>200</code></td>
                            </tr>
                            <tr class="bg1">
                                <td><code>table_open_cache</code></td>
                                <td><span class="<?php echo $ok_cache ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo $cur_cache !== null ? (string)$cur_cache : 'Unknown'; ?></span></td>
                                <td><code>2000</code></td>
                            </tr>
                            <tr class="bg2">
                                <td><code>character_set_server</code> / <code>collation_server</code></td>
                                <td><span class="<?php echo ($ok_cs && $ok_coll) ? 'inst-status-ok' : 'inst-status-warn'; ?>"><?php echo htmlspecialchars($cur_cs . ' / ' . $cur_coll, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><code>utf8mb4</code> / <code>utf8mb4_unicode_ci</code></td>
                            </tr>
                        </table>

                        <div class="fSmall" style="margin-bottom:6px;">
                            Create <code><?php echo htmlspecialchars($cnf_path, ENT_QUOTES, 'UTF-8'); ?></code> and run <code>sudo systemctl restart <?php echo htmlspecialchars($svc_name, ENT_QUOTES, 'UTF-8'); ?></code>:
                        </div>
                        <div class="inst-code-wrap">
                            <button type="button" class="inst-btn inst-copy-btn" data-copy="hlx-cnf-code">Copy</button>
                            <pre id="hlx-cnf-code" class="inst-code-block"><?php echo htmlspecialchars($cnf_snippet, ENT_QUOTES, 'UTF-8'); ?></pre>
                        </div>
                    </div>
                </details>
            <?php endif; ?>

            <details class="inst-panel">
                <summary class="data-table-head inst-panel-head">
                    <span class="fHeading inst-panel-title">Next Step: Perl Log Daemon Setup (hlstats.pl)</span>
                    <span class="inst-head-badge-ok">Checklist</span>
                </summary>
                <div class="inst-panel-body">
                    <p class="fSmall" style="margin-top:0; line-height:1.5;">
                        The web frontend is ready. To collect live player statistics from your game servers, configure and start the Perl daemon on your daemon host (skip if using Docker Compose):
                    </p>
                    <table class="data-table" style="margin-bottom:12px;">
                        <tr class="data-table-head">
                            <td class="fSmall" style="width:32%;">Component</td>
                            <td class="fSmall">Requirement / Configuration</td>
                        </tr>
                        <tr class="bg1">
                            <td><strong>Perl Engine</strong></td>
                            <td>Perl 5.10+ (Linux, or Windows with Strawberry Perl / ActivePerl)</td>
                        </tr>
                        <tr class="bg2">
                            <td><strong>Required Modules</strong></td>
                            <td><code>DBI</code> and <code>DBD::mysql</code></td>
                        </tr>
                        <tr class="bg1">
                            <td><strong>Optional GeoIP2</strong></td>
                            <td><code>GeoIP2::Database::Reader</code> (pulls in <code>MaxMind::DB::Reader</code>; skips geolocation if omitted)</td>
                        </tr>
                        <tr class="bg2">
                            <td><strong>Daemon Config</strong></td>
                            <td>Copy <code>src/scripts/hlstats.example.conf</code> to <code>hlstats.conf</code> and edit <code>src/scripts/hlstats.conf</code> (<code>DBHost</code>, <code>DBName</code>, <code>DBUsername</code>, <code>DBPassword</code>)</td>
                        </tr>
                        <tr class="bg1">
                            <td><strong>Game Server Logging</strong></td>
                            <td>
                                CS2 (HTTP): <code>+log on +logaddress_add_http "http://&lt;HLSTATSX_IP&gt;:27500/&lt;GAMEPORT&gt;"</code><br />
                                Source 1 (UDP): <code>log on</code> and <code>logaddress_add &lt;HLSTATSX_IP&gt;:27500</code>
                            </td>
                        </tr>
                        <tr class="bg2">
                            <td><strong>Game Server Plugins</strong></td>
                            <td>
                                CS2: Copy <code>src/counterstrikesharp/plugins/</code> to <code>game/csgo/addons/counterstrikesharp/plugins/</code> and update the <code>.json</code> configs with your DB credentials (includes Warmup Control).<br />
                                Source 1 / GoldSrc: Install the matching server plugin (SourceMod / AMX Mod X) for in-game commands &amp; full event tracking.
                            </td>
                        </tr>
                    </table>

                    <div class="fSmall" style="margin-bottom:4px;"><strong>Option A: Install via Package Manager (Recommended on Linux - Debian/Ubuntu):</strong></div>
                    <div class="inst-code-wrap" style="margin-top:4px; margin-bottom:12px;">
                        <button type="button" class="inst-btn inst-copy-btn" data-copy="hlx-perl-opt-a">Copy</button>
                        <pre id="hlx-perl-opt-a" class="inst-code-block">sudo apt update &amp;&amp; sudo apt install -y \
  perl libdbi-perl libdbd-mysql-perl \
  libmaxmind-db-reader-perl libgeoip2-perl</pre>
                    </div>

                    <div class="fSmall" style="margin-bottom:4px;"><strong>Option B: Install Manually via CPAN (Windows Strawberry Perl / Minimal Systems) &amp; Start:</strong></div>
                    <div class="inst-code-wrap" style="margin-top:4px;">
                        <button type="button" class="inst-btn inst-copy-btn" data-copy="hlx-perl-opt-b">Copy</button>
                        <pre id="hlx-perl-opt-b" class="inst-code-block">perl -MCPAN -e shell
# (type "yes" if asked for automatic configuration on first run)
# (if DBI / DBD::mysql are not pre-installed, install them first)
cpan&gt; install MaxMind::DB::Reader
cpan&gt; install GeoIP2::Database::Reader
cpan&gt; quit

# Start the daemon from src/scripts/:
perl hlstats.pl --port 27500</pre>
                    </div>
                </div>
            </details>

            <?php
                $parent_dir = dirname(__DIR__);
                $scripts_path = is_dir($parent_dir . '/scripts') ? $parent_dir . '/scripts' : '/path/to/src/scripts';
                $heatmaps_path = is_dir($parent_dir . '/heatmaps') ? $parent_dir . '/heatmaps' : '/path/to/src/heatmaps';

                $cron_snippet = "# Save to: /etc/cron.d/hlstatsx (chmod 0644)\n"
                    . "SHELL=/bin/sh\n"
                    . "PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin\n\n"
                    . "# Daily at 00:05 - awards, ribbons, player inactivity & DB pruning (default: -iarp)\n"
                    . "5 0 * * * hlstats cd {$scripts_path} && perl hlstats-awards.pl >/dev/null 2>&1\n\n"
                    . "# Daily at 00:10 - reverse DNS hostname resolution (only needed if DNSResolveIP is enabled)\n"
                    . "10 0 * * * hlstats cd {$scripts_path} && perl hlstats-resolve.pl >/dev/null 2>&1\n\n"
                    . "# Every 30 minutes - generate map kill heatmaps as the web server user\n"
                    . "*/30 * * * * root su -s /bin/sh www-data -c \"cd {$heatmaps_path} && php generate.php\" >/dev/null 2>&1";
            ?>
            <details class="inst-panel">
                <summary class="data-table-head inst-panel-head">
                    <span class="fHeading inst-panel-title">Next Step: Cron Jobs &amp; Heatmaps Automation</span>
                    <span class="inst-head-badge-ok">Schedule</span>
                </summary>
                <div class="inst-panel-body">
                    <p class="fSmall" style="margin-top:0; line-height:1.5;">
                        Set up scheduled tasks on your server so daily awards, player pruning, and map heatmaps run automatically (skip if using Docker Compose; on Windows, create matching tasks in Windows Task Scheduler):
                    </p>
                    <table class="data-table" style="margin-bottom:12px;">
                        <tr class="data-table-head">
                            <td class="fSmall" style="width:24%;">Schedule</td>
                            <td class="fSmall" style="width:30%;">Script</td>
                            <td class="fSmall">Purpose</td>
                        </tr>
                        <tr class="bg1">
                            <td><code>00:05</code> Daily</td>
                            <td><code>hlstats-awards.pl</code></td>
                            <td>Daily awards, ribbons, inactivity &amp; DB pruning (default: <code>-iarp</code>)</td>
                        </tr>
                        <tr class="bg2">
                            <td><code>00:10</code> Daily</td>
                            <td><code>hlstats-resolve.pl</code></td>
                            <td>Reverse DNS hostname resolution (only needed if <code>DNSResolveIP</code> is enabled)</td>
                        </tr>
                        <tr class="bg1">
                            <td>Every <code>30 min</code></td>
                            <td><code>heatmaps/generate.php</code></td>
                            <td>Generates map kill heatmaps (configure <code>src/heatmaps/config.inc.php</code> first)</td>
                        </tr>
                    </table>

                    <div class="fSmall" style="margin-bottom:4px;">
                        Create <code>/etc/cron.d/hlstatsx</code> with <code>chmod 0644 /etc/cron.d/hlstatsx</code> (system-wide cron format with user column):
                    </div>
                    <div class="inst-code-wrap" style="margin-top:4px;">
                        <button type="button" class="inst-btn inst-copy-btn" data-copy="hlx-cron-cfg">Copy</button>
                        <pre id="hlx-cron-cfg" class="inst-code-block"><?php echo htmlspecialchars($cron_snippet, ENT_QUOTES, 'UTF-8'); ?></pre>
                    </div>
                </div>
            </details>
        <?php endif; ?>

    </div>

    <?php render_installer_footer($webroot); ?>
</div>

<script type="text/javascript" nonce="<?php echo htmlspecialchars($csp_nonce, ENT_QUOTES, 'UTF-8'); ?>">
function copyInstCode(elId, btn) {
    var el = document.getElementById(elId);
    if (!el) return;
    var text = el.textContent || el.innerText || '';
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).catch(function () {});
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }
    btn.textContent = 'Copied!';
    setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
}
document.addEventListener('click', function (e) {
    var t = e.target;
    var b = (t && t.closest) ? t.closest('[data-copy]') : null;
    if (b) { copyInstCode(b.getAttribute('data-copy') || '', b); }
});
document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    var targetId = btn.getAttribute('data-reveal') || '';
    var input = targetId ? document.getElementById(targetId) : null;
    if (!input) return;
    var show = function () { input.type = 'text'; };
    var hide = function () { input.type = 'password'; };
    btn.addEventListener('mousedown', show);
    btn.addEventListener('mouseup', hide);
    btn.addEventListener('mouseleave', hide);
    btn.addEventListener('blur', hide);
    btn.addEventListener('touchstart', show, { passive: true });
    btn.addEventListener('touchend', hide);
    btn.addEventListener('touchcancel', hide);
});
</script>

</body>
</html>
