<?php

/*
    This file should not be modified. This is so that future versions can be
    dropped into place as servers are updated.

    Version 2.3.0: Supports phantoms.
    Version 2.2.1: Supports channel comments.
*/

if (!defined('IN_HLSTATS')) {
    die('Do not access this file directly.');
}

function StrKey( string $src, string $key, mixed &$res ): bool
{
    $key = $key . " ";
    if ( strncasecmp( $src, $key, strlen( $key ) ) !== 0 ) {
        return false;
    }

    $res = substr( $src, strlen( $key ) );
    return true;
}

function StrSplit( string $src, string $sep, mixed &$d1, mixed &$d2 ): void
{
    $pos = strpos( $src, $sep );
    if ( $pos === false )
    {
        $d1 = $src;
        $d2 = "";
        return;
    }

    $d1 = substr( $src, 0, $pos );
    $d2 = substr( $src, $pos + strlen($sep) );
}

function StrDecode( string $src ): string
{
    $res = "";
    $len = strlen( $src );

    for ( $i = 0; $i < $len; )
    {
        if ( $src[ $i ] === '%' && ($i + 2) < $len )
        {
            $res .= sprintf( "%c", intval( substr( $src, $i + 1, 2 ), 16 ) );
            $i += 3;
            continue;
        }

        $res .= $src[ $i ];
        $i += 1;
    }

    return $res;
}

#[\AllowDynamicProperties]
class CVentriloClient
{
    public ?string $m_uid = null;                 // User ID.
    public ?string $m_admin = null;               // Admin flag.
    public ?string $m_phan = null;                // Phantom flag.
    public ?string $m_cid = null;                 // Channel ID.
    public ?string $m_ping = null;                // Ping.
    public ?string $m_sec = null;                 // Connect time in seconds.
    public ?string $m_name = null;                // Login name.
    public ?string $m_comm = null;                // Comment.

    public function Parse( string $str ): void
    {
        $ary = explode( ",", $str );

        for ( $i = 0; $i < count( $ary ); $i++ )
        {
            StrSplit( $ary[ $i ], "=", $field, $val );

            if ( strcasecmp( (string)$field, "UID" ) == 0 )
            {
                $this->m_uid = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "ADMIN" ) == 0 )
            {
                $this->m_admin = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "CID" ) == 0 )
            {
                $this->m_cid = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "PHAN" ) == 0 )
            {
                $this->m_phan = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "PING" ) == 0 )
            {
                $this->m_ping = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "SEC" ) == 0 )
            {
                $this->m_sec = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "NAME" ) == 0 )
            {
                $this->m_name = StrDecode( (string)$val );
                continue;
            }

            if ( strcasecmp( (string)$field, "COMM" ) == 0 )
            {
                $this->m_comm = StrDecode( (string)$val );
                continue;
            }
        }
    }
}

#[\AllowDynamicProperties]
class CVentriloChannel
{
    public ?string $m_cid = null;         // Channel ID.
    public ?string $m_pid = null;         // Parent channel ID.
    public ?string $m_prot = null;        // Password protected flag.
    public ?string $m_auth = null;        // Authorization protected flag.
    public ?string $m_name = null;        // Channel name.
    public ?string $m_comm = null;        // Channel comment.

    public function Parse( string $str ): void
    {
        $ary = explode( ",", $str );

        for ( $i = 0; $i < count( $ary ); $i++ )
        {
            StrSplit( $ary[ $i ], "=", $field, $val );

            if ( strcasecmp( (string)$field, "CID" ) == 0 )
            {
                $this->m_cid = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "PID" ) == 0 )
            {
                $this->m_pid = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "PROT" ) == 0 )
            {
                $this->m_prot = (string)$val;
                continue;
            }

            if ( strcasecmp( (string)$field, "NAME" ) == 0 )
            {
                $this->m_name = StrDecode( (string)$val );
                continue;
            }

            if ( strcasecmp( (string)$field, "COMM" ) == 0 )
            {
                $this->m_comm = StrDecode( (string)$val );
                continue;
            }
        }
    }
}

#[\AllowDynamicProperties]
class CVentriloStatus
{
    public int $m_cmdcode = 1;             // Specific status request code. 1=General, 2=Detail.
    public string $m_cmdhost = '';         // Hostname or IP address to perform status of.
    public int $m_cmdport = 0;             // Port number of server to status.
    public string $m_cmdpass = '';         // Server password
    public string $m_auth = '';            // Server auth flag

    public ?string $m_error = null;        // If the ERROR: keyword is found then this is the reason.
    public ?string $m_name = null;         // Server name.
    public ?string $m_phonetic = null;     // Phonetic spelling of server name.
    public ?string $m_comment = null;      // Server comment.
    public mixed $m_maxclients = null;     // Maximum number of clients.
    public ?string $m_voicecodec_code = null;
    public ?string $m_voicecodec_desc = null;
    public ?string $m_voiceformat_code = null;
    public ?string $m_voiceformat_desc = null;
    public mixed $m_uptime = null;         // Server uptime in seconds.
    public ?string $m_platform = null;     // Platform description.
    public ?string $m_version = null;      // Version string.

    public mixed $m_channelcount = 0;      // Number of channels as specified by the server.
    public ?string $m_channelfields = null;
    /** @var array<int, CVentriloChannel> */
    public array $m_channellist = [];      // Array of CVentriloChannel's.

    public mixed $m_clientcount = 0;       // Number of clients as specified by the server.
    public ?string $m_clientfields = null;
    /** @var array<int, CVentriloClient> */
    public array $m_clientlist = [];       // Array of CVentriloClient's.

    private function writeCache( string $file, string $content, int $flags = 0 ): bool
    {
        if ($content === '') {
            return false;
        }
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            return false;
        }
        return @rename($tmp, $file);
    }

    public function Parse( string $str ): int
    {
        $pos = strpos( $str, "\n" );
        if ( $pos !== false )
        {
            $str = substr( $str, 0, $pos );
        }

        if ( StrKey( $str, "ERROR:", $val ) )
        {
            $this->m_error = (string)$val;
            return -1;
        }

        if ( StrKey( $str, "NAME:", $val ) )
        {
            $this->m_name = StrDecode( (string)$val );
            return 0;
        }

        if ( StrKey( $str, "PHONETIC:", $val ) )
        {
            $this->m_phonetic = StrDecode( (string)$val );
            return 0;
        }

        if ( StrKey( $str, "COMMENT:", $val ) )
        {
            $this->m_comment = StrDecode( (string)$val );
            return 0;
        }

        if ( StrKey( $str, "AUTH:", $this->m_auth ) )
            return 0;

        if ( StrKey( $str, "MAXCLIENTS:", $this->m_maxclients ) )
            return 0;

        if ( StrKey( $str, "VOICECODEC:", $val ) )
        {
            StrSplit( (string)$val, ",", $this->m_voicecodec_code, $desc );
            $this->m_voicecodec_desc = StrDecode( (string)$desc );
            return 0;
        }

        if ( StrKey( $str, "VOICEFORMAT:", $val ) )
        {
            StrSplit( (string)$val, ",", $this->m_voiceformat_code, $desc );
            $this->m_voiceformat_desc = StrDecode( (string)$desc );
            return 0;
        }

        if ( StrKey( $str, "UPTIME:", $val ) )
        {
            $this->m_uptime = $val;
            return 0;
        }

        if ( StrKey( $str, "PLATFORM:", $val ) )
        {
            $this->m_platform = StrDecode( (string)$val );
            return 0;
        }

        if ( StrKey( $str, "VERSION:", $val ) )
        {
            $this->m_version = StrDecode( (string)$val );
            return 0;
        }

        if ( StrKey( $str, "CHANNELCOUNT:", $this->m_channelcount ) )
            return 0;

        if ( StrKey( $str, "CHANNELFIELDS:", $this->m_channelfields ) )
            return 0;

        if ( StrKey( $str, "CHANNEL:", $val ) )
        {
            $chan = new CVentriloChannel;
            $chan->Parse( (string)$val );

            $this->m_channellist[] = $chan;
            return 0;
        }

        if ( StrKey( $str, "CLIENTCOUNT:", $this->m_clientcount ) )
            return 0;

        if ( StrKey( $str, "CLIENTFIELDS:", $this->m_clientfields ) )
            return 0;

        if ( StrKey( $str, "CLIENT:", $val ) )
        {
            $client = new CVentriloClient;
            $client->Parse( (string)$val );

            $this->m_clientlist[] = $client;
            return 0;
        }

        return 1;
    }

    public function ChannelFind( mixed $cid ): ?CVentriloChannel
    {
        for ( $i = 0; $i < count( $this->m_channellist ); $i++ )
            if ( $this->m_channellist[ $i ]->m_cid == $cid )
                return( $this->m_channellist[ $i ] );

        return null;
    }

    public function ChannelPathName( int $idx ): string
    {
        if (!isset($this->m_channellist[$idx])) {
            return '';
        }
        $chan = $this->m_channellist[ $idx ];
        $pathname = (string)$chan->m_name;

        for(;;)
        {
            $chan = $this->ChannelFind( $chan->m_pid );
            if ( $chan == null )
                break;

            $pathname = $chan->m_name . "/" . $pathname;
        }

        return $pathname;
    }

    public function Request(): int
    {
        $ventserv = new Vent;
        $ventserv->setTimeout( 500000 );
        if ( $ventserv->makeRequest( $this->m_cmdcode, $this->m_cmdhost, $this->m_cmdport, $this->m_cmdpass )) {
            $res = preg_split("/[\n\r\t]+/", $ventserv->getResponse(), -1, PREG_SPLIT_NO_EMPTY);

            if (is_array($res)) {
                foreach($res as $line)
                {
                    $this->Parse($line);
                }
            }
        } else {
            if (empty($this->m_error)) {
                $this->m_error = !empty($ventserv->error) ? $ventserv->error : 'Connection timed out or host unreachable.';
            }
        }

        return 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function ToCacheArray(): array
    {
        $channels = [];
        foreach ($this->m_channellist as $ch) {
            $channels[] = [
                'cid'  => $ch->m_cid,
                'pid'  => $ch->m_pid,
                'prot' => $ch->m_prot,
                'name' => $ch->m_name,
                'comm' => $ch->m_comm
            ];
        }

        $clients = [];
        foreach ($this->m_clientlist as $cl) {
            $clients[] = [
                'uid'   => $cl->m_uid,
                'admin' => $cl->m_admin,
                'phan'  => $cl->m_phan,
                'cid'   => $cl->m_cid,
                'ping'  => $cl->m_ping,
                'sec'   => $cl->m_sec,
                'name'  => $cl->m_name,
                'comm'  => $cl->m_comm
            ];
        }

        return [
            'error'        => $this->m_error,
            'name'         => $this->m_name,
            'phonetic'     => $this->m_phonetic,
            'comment'      => $this->m_comment,
            'maxclients'   => $this->m_maxclients,
            'codec_desc'   => $this->m_voicecodec_desc,
            'format_desc'  => $this->m_voiceformat_desc,
            'uptime'       => $this->m_uptime,
            'platform'     => $this->m_platform,
            'version'      => $this->m_version,
            'channelcount' => $this->m_channelcount,
            'clientcount'  => $this->m_clientcount,
            'channels'     => $channels,
            'clients'      => $clients
        ];
    }

    /**
     * @param array<string, mixed> $d
     */
    public function FromCacheArray(array $d): void
    {
        $this->m_error            = $d['error'] ?? null;
        $this->m_name             = $d['name'] ?? null;
        $this->m_phonetic         = $d['phonetic'] ?? null;
        $this->m_comment          = $d['comment'] ?? null;
        $this->m_maxclients       = $d['maxclients'] ?? null;
        $this->m_voicecodec_desc  = $d['codec_desc'] ?? null;
        $this->m_voiceformat_desc = $d['format_desc'] ?? null;
        $this->m_uptime           = $d['uptime'] ?? null;
        $this->m_platform         = $d['platform'] ?? null;
        $this->m_version          = $d['version'] ?? null;
        $this->m_channelcount     = $d['channelcount'] ?? 0;
        $this->m_clientcount      = $d['clientcount'] ?? 0;

        $this->m_channellist = [];
        if (!empty($d['channels']) && is_array($d['channels'])) {
            foreach ($d['channels'] as $ch_data) {
                $chan = new CVentriloChannel;
                $chan->m_cid  = $ch_data['cid'] ?? null;
                $chan->m_pid  = $ch_data['pid'] ?? null;
                $chan->m_prot = $ch_data['prot'] ?? null;
                $chan->m_name = $ch_data['name'] ?? null;
                $chan->m_comm = $ch_data['comm'] ?? null;
                $this->m_channellist[] = $chan;
            }
        }

        $this->m_clientlist = [];
        if (!empty($d['clients']) && is_array($d['clients'])) {
            foreach ($d['clients'] as $cl_data) {
                $cli = new CVentriloClient;
                $cli->m_uid   = $cl_data['uid'] ?? null;
                $cli->m_admin = $cl_data['admin'] ?? null;
                $cli->m_phan  = $cl_data['phan'] ?? null;
                $cli->m_cid   = $cl_data['cid'] ?? null;
                $cli->m_ping  = $cl_data['ping'] ?? null;
                $cli->m_sec   = $cl_data['sec'] ?? null;
                $cli->m_name  = $cl_data['name'] ?? null;
                $cli->m_comm  = $cl_data['comm'] ?? null;
                $this->m_clientlist[] = $cli;
            }
        }
    }

    public function RequestCached(int $cache_time = 90): int
    {
        $cache_dir = (defined('TEMP_PATH') && is_dir(TEMP_PATH) && is_writable(TEMP_PATH)) ? TEMP_PATH : sys_get_temp_dir();
        $cache_file = rtrim($cache_dir, '/\\') . '/ve_query_' . md5($this->m_cmdhost . '_' . $this->m_cmdport . '_' . $this->m_cmdcode) . '.json';

        $stale = null;
        if (is_file($cache_file)) {
            $age = time() - (int)@filemtime($cache_file);
            $content = @file_get_contents($cache_file);
            if ($content) {
                $decoded = json_decode($content, true);
                if (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) {
                    $is_err = !empty($decoded['error']) || empty($decoded['name']);
                    if (($is_err && $age < 10) || (!$is_err && $age < $cache_time)) {
                        $this->FromCacheArray($decoded);
                        return 0;
                    }
                    $stale = $decoded;
                }
            }
        }

        $lock = @fopen($cache_file . '.lock', 'c');
        if ($lock && !@flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            $lock = null;
            if ($stale !== null) {
                $this->FromCacheArray($stale);
                return 0;
            }
        }

        $this->Request();

        $cache_data = $this->ToCacheArray();
        $this->writeCache($cache_file, (string)json_encode($cache_data, JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
        return 0;
    }
}

define( "VENT_HEADSIZE", 20 );
define( "VENT_MAXPACKETSIZE", 512 );
define( "VENT_MAXPACKETNO", 32 );

/**
 * @return array<int, int>
 */
function getHeadEncodeRef(): array
{
    static $ventrilo_udp_encdata_head = array(
        0x80, 0xe5, 0x0e, 0x38, 0xba, 0x63, 0x4c, 0x99, 0x88, 0x63, 0x4c, 0xd6, 0x54, 0xb8, 0x65, 0x7e,
        0xbf, 0x8a, 0xf0, 0x17, 0x8a, 0xaa, 0x4d, 0x0f, 0xb7, 0x23, 0x27, 0xf6, 0xeb, 0x12, 0xf8, 0xea,
        0x17, 0xb7, 0xcf, 0x52, 0x57, 0xcb, 0x51, 0xcf, 0x1b, 0x14, 0xfd, 0x6f, 0x84, 0x38, 0xb5, 0x24,
        0x11, 0xcf, 0x7a, 0x75, 0x7a, 0xbb, 0x78, 0x74, 0xdc, 0xbc, 0x42, 0xf0, 0x17, 0x3f, 0x5e, 0xeb,
        0x74, 0x77, 0x04, 0x4e, 0x8c, 0xaf, 0x23, 0xdc, 0x65, 0xdf, 0xa5, 0x65, 0xdd, 0x7d, 0xf4, 0x3c,
        0x4c, 0x95, 0xbd, 0xeb, 0x65, 0x1c, 0xf4, 0x24, 0x5d, 0x82, 0x18, 0xfb, 0x50, 0x86, 0xb8, 0x53,
        0xe0, 0x4e, 0x36, 0x96, 0x1f, 0xb7, 0xcb, 0xaa, 0xaf, 0xea, 0xcb, 0x20, 0x27, 0x30, 0x2a, 0xae,
        0xb9, 0x07, 0x40, 0xdf, 0x12, 0x75, 0xc9, 0x09, 0x82, 0x9c, 0x30, 0x80, 0x5d, 0x8f, 0x0d, 0x09,
        0xa1, 0x64, 0xec, 0x91, 0xd8, 0x8a, 0x50, 0x1f, 0x40, 0x5d, 0xf7, 0x08, 0x2a, 0xf8, 0x60, 0x62,
        0xa0, 0x4a, 0x8b, 0xba, 0x4a, 0x6d, 0x00, 0x0a, 0x93, 0x32, 0x12, 0xe5, 0x07, 0x01, 0x65, 0xf5,
        0xff, 0xe0, 0xae, 0xa7, 0x81, 0xd1, 0xba, 0x25, 0x62, 0x61, 0xb2, 0x85, 0xad, 0x7e, 0x9d, 0x3f,
        0x49, 0x89, 0x26, 0xe5, 0xd5, 0xac, 0x9f, 0x0e, 0xd7, 0x6e, 0x47, 0x94, 0x16, 0x84, 0xc8, 0xff,
        0x44, 0xea, 0x04, 0x40, 0xe0, 0x33, 0x11, 0xa3, 0x5b, 0x1e, 0x82, 0xff, 0x7a, 0x69, 0xe9, 0x2f,
        0xfb, 0xea, 0x9a, 0xc6, 0x7b, 0xdb, 0xb1, 0xff, 0x97, 0x76, 0x56, 0xf3, 0x52, 0xc2, 0x3f, 0x0f,
        0xb6, 0xac, 0x77, 0xc4, 0xbf, 0x59, 0x5e, 0x80, 0x74, 0xbb, 0xf2, 0xde, 0x57, 0x62, 0x4c, 0x1a,
        0xff, 0x95, 0x6d, 0xc7, 0x04, 0xa2, 0x3b, 0xc4, 0x1b, 0x72, 0xc7, 0x6c, 0x82, 0x60, 0xd1, 0x0d
    );

    return $ventrilo_udp_encdata_head;
}

/**
 * @return array<int, int>
 */
function getDataEncodeRef(): array
{
    static $ventrilo_udp_encdata_data = array(
        0x82, 0x8b, 0x7f, 0x68, 0x90, 0xe0, 0x44, 0x09, 0x19, 0x3b, 0x8e, 0x5f, 0xc2, 0x82, 0x38, 0x23,
        0x6d, 0xdb, 0x62, 0x49, 0x52, 0x6e, 0x21, 0xdf, 0x51, 0x6c, 0x76, 0x37, 0x86, 0x50, 0x7d, 0x48,
        0x1f, 0x65, 0xe7, 0x52, 0x6a, 0x88, 0xaa, 0xc1, 0x32, 0x2f, 0xf7, 0x54, 0x4c, 0xaa, 0x6d, 0x7e,
        0x6d, 0xa9, 0x8c, 0x0d, 0x3f, 0xff, 0x6c, 0x09, 0xb3, 0xa5, 0xaf, 0xdf, 0x98, 0x02, 0xb4, 0xbe,
        0x6d, 0x69, 0x0d, 0x42, 0x73, 0xe4, 0x34, 0x50, 0x07, 0x30, 0x79, 0x41, 0x2f, 0x08, 0x3f, 0x42,
        0x73, 0xa7, 0x68, 0xfa, 0xee, 0x88, 0x0e, 0x6e, 0xa4, 0x70, 0x74, 0x22, 0x16, 0xae, 0x3c, 0x81,
        0x14, 0xa1, 0xda, 0x7f, 0xd3, 0x7c, 0x48, 0x7d, 0x3f, 0x46, 0xfb, 0x6d, 0x92, 0x25, 0x17, 0x36,
        0x26, 0xdb, 0xdf, 0x5a, 0x87, 0x91, 0x6f, 0xd6, 0xcd, 0xd4, 0xad, 0x4a, 0x29, 0xdd, 0x7d, 0x59,
        0xbd, 0x15, 0x34, 0x53, 0xb1, 0xd8, 0x50, 0x11, 0x83, 0x79, 0x66, 0x21, 0x9e, 0x87, 0x5b, 0x24,
        0x2f, 0x4f, 0xd7, 0x73, 0x34, 0xa2, 0xf7, 0x09, 0xd5, 0xd9, 0x42, 0x9d, 0xf8, 0x15, 0xdf, 0x0e,
        0x10, 0xcc, 0x05, 0x04, 0x35, 0x81, 0xb2, 0xd5, 0x7a, 0xd2, 0xa0, 0xa5, 0x7b, 0xb8, 0x75, 0xd2,
        0x35, 0x0b, 0x39, 0x8f, 0x1b, 0x44, 0x0e, 0xce, 0x66, 0x87, 0x1b, 0x64, 0xac, 0xe1, 0xca, 0x67,
        0xb4, 0xce, 0x33, 0xdb, 0x89, 0xfe, 0xd8, 0x8e, 0xcd, 0x58, 0x92, 0x41, 0x50, 0x40, 0xcb, 0x08,
        0xe1, 0x15, 0xee, 0xf4, 0x64, 0xfe, 0x1c, 0xee, 0x25, 0xe7, 0x21, 0xe6, 0x6c, 0xc6, 0xa6, 0x2e,
        0x52, 0x23, 0xa7, 0x20, 0xd2, 0xd7, 0x28, 0x07, 0x23, 0x14, 0x24, 0x3d, 0x45, 0xa5, 0xc7, 0x90,
        0xdb, 0x77, 0xdd, 0xea, 0x38, 0x59, 0x89, 0x32, 0xbc, 0x00, 0x3a, 0x6d, 0x61, 0x4e, 0xdb, 0x29
    );

    return $ventrilo_udp_encdata_data;
}

/**
 * @return array<int, int>
 */
function getCRCref(): array
{
    static $ventrilo_crc_table = array(
        0x0000, 0x1021, 0x2042, 0x3063, 0x4084, 0x50a5, 0x60c6, 0x70e7,
        0x8108, 0x9129, 0xa14a, 0xb16b, 0xc18c, 0xd1ad, 0xe1ce, 0xf1ef,
        0x1231, 0x0210, 0x3273, 0x2252, 0x52b5, 0x4294, 0x72f7, 0x62d6,
        0x9339, 0x8318, 0xb37b, 0xa35a, 0xd3bd, 0xc39c, 0xf3ff, 0xe3de,
        0x2462, 0x3443, 0x0420, 0x1401, 0x64e6, 0x74c7, 0x44a4, 0x5485,
        0xa56a, 0xb54b, 0x8528, 0x9509, 0xe5ee, 0xf5cf, 0xc5ac, 0xd58d,
        0x3653, 0x2672, 0x1611, 0x0630, 0x76d7, 0x66f6, 0x5695, 0x46b4,
        0xb75b, 0xa77a, 0x9719, 0x8738, 0xf7df, 0xe7fe, 0xd79d, 0xc7bc,
        0x48c4, 0x58e5, 0x6886, 0x78a7, 0x0840, 0x1861, 0x2802, 0x3823,
        0xc9cc, 0xd9ed, 0xe98e, 0xf9af, 0x8948, 0x9969, 0xa90a, 0xb92b,
        0x5af5, 0x4ad4, 0x7ab7, 0x6a96, 0x1a71, 0x0a50, 0x3a33, 0x2a12,
        0xdbfd, 0xcbdc, 0xfbbf, 0xeb9e, 0x9b79, 0x8b58, 0xbb3b, 0xab1a,
        0x6ca6, 0x7c87, 0x4ce4, 0x5cc5, 0x2c22, 0x3c03, 0x0c60, 0x1c41,
        0xedae, 0xfd8f, 0xcdec, 0xddcd, 0xad2a, 0xbd0b, 0x8d68, 0x9d49,
        0x7e97, 0x6eb6, 0x5ed5, 0x4ef4, 0x3e13, 0x2e32, 0x1e51, 0x0e70,
        0xff9f, 0xefbe, 0xdfdd, 0xcffc, 0xbf1b, 0xaf3a, 0x9f59, 0x8f78,
        0x9188, 0x81a9, 0xb1ca, 0xa1eb, 0xd10c, 0xc12d, 0xf14e, 0xe16f,
        0x1080, 0x00a1, 0x30c2, 0x20e3, 0x5004, 0x4025, 0x7046, 0x6067,
        0x83b9, 0x9398, 0xa3fb, 0xb3da, 0xc33d, 0xd31c, 0xe37f, 0xf35e,
        0x02b1, 0x1290, 0x22f3, 0x32d2, 0x4235, 0x5214, 0x6277, 0x7256,
        0xb5ea, 0xa5cb, 0x95a8, 0x8589, 0xf56e, 0xe54f, 0xd52c, 0xc50d,
        0x34e2, 0x24c3, 0x14a0, 0x0481, 0x7466, 0x6447, 0x5424, 0x4405,
        0xa7db, 0xb7fa, 0x8799, 0x97b8, 0xe75f, 0xf77e, 0xc71d, 0xd73c,
        0x26d3, 0x36f2, 0x0691, 0x16b0, 0x6657, 0x7676, 0x4615, 0x5634,
        0xd94c, 0xc96d, 0xf90e, 0xe92f, 0x99c8, 0x89e9, 0xb98a, 0xa9ab,
        0x5844, 0x4865, 0x7806, 0x6827, 0x18c0, 0x08e1, 0x3882, 0x28a3,
        0xcb7d, 0xdb5c, 0xeb3f, 0xfb1e, 0x8bf9, 0x9bd8, 0xabbb, 0xbb9a,
        0x4a75, 0x5a54, 0x6a37, 0x7a16, 0x0af1, 0x1ad0, 0x2ab3, 0x3a92,
        0xfd2e, 0xed0f, 0xdd6c, 0xcd4d, 0xbdaa, 0xad8b, 0x9de8, 0x8dc9,
        0x7c26, 0x6c07, 0x5c64, 0x4c45, 0x3ca2, 0x2c83, 0x1ce0, 0x0cc1,
        0xef1f, 0xff3e, 0xcf5d, 0xdf7c, 0xaf9b, 0xbfba, 0x8fd9, 0x9ff8,
        0x6e17, 0x7e36, 0x4e55, 0x5e74, 0x2e93, 0x3eb2, 0x0ed1, 0x1ef0
    );

    return $ventrilo_crc_table;
}

function decbin2( int|string $val ): string
{
    return str_pad( decbin( (int)$val ), 32, "0", STR_PAD_LEFT );
}

function bindec2( string $binstr ): int
{
    $val = bindec( $binstr );

    if (( strlen( $binstr ) != 32 ) || ( substr( $binstr, 0, 1 ) == "0" )) {
        return (int)$val;
    }

    return (( ~ ( (int)$val << 0 )) + 1 ) * - 1;
}

function smallCast( int|string $val, int $bits ): int
{
    $binstr = decbin2( (int)$val );
    return bindec2( substr ( $binstr, 32 - $bits ));
}

#[\AllowDynamicProperties]
class Vent
{
    public int $clock = 0;              // u_short of the epoch time for the last request.
    public int $timeout = 500000;       // timeout for socket read in *microseconds*
    /** @var array<int, VentResponsePacket> */
    public array $packets = array();    // hold all the decoded response packets
    public string $response = '';       // all the decoded data
    public string $error = '';          // captured error string

    public function getClock(): int                 { return $this->clock; }
    public function getTimeout(): int               { return $this->timeout; }
    public function setTimeout( int $microsecs ): void { $this->timeout = $microsecs; }
    /**
     * @return array<int, VentResponsePacket>
     */
    public function &getPackets(): array            { return $this->packets; }
    public function getResponse(): string           { return $this->response; }

    public function makeRequest( int $cmd, string $ip, int $port, string $pass = "" ): bool
    {
        $this->clock = smallCast( time(), 16 );
        $this->packets = array();
        $this->response = '';
        $this->error = '';

        $request = new VentRequestPacket( $cmd, $this->clock, $pass );

        $errno = 0; $errstr = '';
        $sfh = @fsockopen( "udp://$ip", (int)$port, $errno, $errstr, 2 );

        if ( !$sfh ) {
            $this->error = "Socket Error: $errno - $errstr";
            return false;
        }

        fwrite( $sfh, $request->packet );
        stream_set_timeout( $sfh, 0, $this->timeout );

        while (true) {
            $pck = fread( $sfh, VENT_MAXPACKETSIZE );
            if ($pck === false || strlen($pck) === 0) {
                break;
            }

            if ( count( $this->packets ) >= VENT_MAXPACKETNO ) {
                $this->error = "Received more packets than the maximum allowed in a response.";
                fclose( $sfh );
                return false;
            }

            $rpobj = new VentResponsePacket( $pck );
            if ( !$rpobj->isValid() ) {
                $this->error = "Invalid response packet received.";
                fclose( $sfh );
                return false;
            }

            if (( $rpobj->id != $this->clock ) || ( isset( $this->packets[$rpobj->pck] ))) {
                continue;
            }

            $this->packets[$rpobj->pck] = $rpobj;

            if ($rpobj->totpck > 0 && count($this->packets) >= $rpobj->totpck) {
                break;
            }
        }

        fclose( $sfh );

        if (count($this->packets) == 0) {
            $this->error = "No response packets received from Ventrilo server.";
            return false;
        }

        if ( !isset( $this->packets[0] ) || $this->packets[0]->totpck != count( $this->packets )) {
            $this->error = "Received fewer packets than expected in response.";
            return false;
        }

        // ksort() always returns true for arrays since PHP 8.2
        ksort( $this->packets, SORT_NUMERIC );

        foreach( $this->packets as $packet ) {
            $this->response .= $packet->rawdata;
        }

        $rlen = strlen( $this->response );
        if ( $rlen != $this->packets[0]->totlen ) {
            $this->error = "Response data length mismatch.";
            return false;
        }

        $crc = Vent::getCRC( $this->response );

        if ( $crc != $this->packets[0]->crc ) {
            $this->error = "Response CRC checksum mismatch.";
            return false;
        }

        return true;
    }

    public static function getCRC( string $data ): int
    {
        $crc = 0;
        $dtoks = unpack( "c*", $data );
        if (!is_array($dtoks)) {
            return 0;
        }
        $table = getCRCref();

        for( $i = 1; $i <= count($dtoks); $i++ ) {
            $crc = $table[ $crc >> 8 ] ^ ($dtoks[$i] & 0xFF) ^ ( smallCast( $crc << 8, 16 ) );
        }

        return $crc;
    }

    public function __construct()
    {
        $this->timeout = 500000;
    }
}

#[\AllowDynamicProperties]
class VentPacket
{
    public string $rawdata = '';
    public string $data = '';

    /** @var array<int, mixed> */
    public array $head_items = [];
    public string $header = '';
    public string $packet = '';

    public int $headkey = 0;
    public int $zero = 0;
    public int $cmd = 0;
    public int $id = 0;
    public int $totlen = 0;
    public int $len = 0;
    public int $totpck = 0;
    public int $pck = 0;
    public int $datakey = 0;
    public int $crc = 0;

    public function mapHeader(): void
    {
        $this->head_items = array(
            & $this->headkey,
            & $this->zero,
            & $this->cmd,
            & $this->id,
            & $this->totlen,
            & $this->len,
            & $this->totpck,
            & $this->pck,
            & $this->datakey,
            & $this->crc
        );
    }
}

#[\AllowDynamicProperties]
class VentRequestPacket extends VentPacket
{
    public function createKeys( mixed &$key, mixed &$a1, mixed &$a2, bool $is_head = false ): void
    {
        $rndupk = unpack( "vx", pack( "S", mt_rand( 1, 65535 )));
        $rnd = is_array($rndupk) ? (int)($rndupk['x'] ?? 1) : 1;

        $rnd &= 0x7fff;

        $a1 = smallCast( $rnd, 8 );
        $a2 = $rnd >> 8;

        if ( $a2 == 0 ) {
            $a2 = ( $is_head ) ? 69 : 1;
            $rnd |= ( $a2 << 8 );
        }

        $key = $rnd;
    }

    public function encodeHeader(): void
    {
        $key = 0; $a1 = 0; $a2 = 0;
        $this->createKeys( $key, $a1, $a2, true );
        $table = getHeadEncodeRef();

        $enchead = pack( "n", $key );
        $to_encode = '';

        for( $i = 1; $i < count($this->head_items); $i++ ) {
            $to_encode .= pack( "n", $this->head_items[$i] );
        }

        $chars = unpack( "C*", $to_encode );
        if (!is_array($chars)) {
            $chars = array();
        }

        for( $i = 1; $i <= count( $chars ); $i++ ) {
            $chars[$i] = smallCast( $chars[$i] + $table[$a2] + (( $i - 1 ) % 5 ), 8 );
            $enchead .= pack( "C", $chars[$i] );
            $a2 = smallCast( $a2 + $a1, 8 );
        }

        $this->headkey = $key;
        $this->header = $enchead;
    }

    public function encodeData(): void
    {
        $key = 0; $a1 = 0; $a2 = 0;
        $this->createKeys( $key, $a1, $a2 );

        $chars = unpack( "c*", $this->rawdata );
        if (!is_array($chars)) {
            $chars = array();
        }
        $table = getDataEncodeRef();
        $encdata = '';

        for( $i = 1; $i <= count( $chars ); $i++ ) {
            $chars[$i] = smallCast( ($chars[$i] & 0xFF) + $table[$a2] + (( $i - 1 ) % 72 ), 8 );
            $encdata .= pack( "C", $chars[$i] );
            $a2 = smallCast( $a2 + $a1, 8 );
        }

        $this->datakey = $key;
        $this->data = $encdata;
    }

    public function __construct( int $cmd, int $id, string $pass )
    {
        $this->mapHeader();
        $this->rawdata = pack( "a16", $pass );

        $this->zero = 0;
        $this->cmd = ( $cmd == 1 || $cmd == 2 || $cmd == 7 ) ? $cmd : 1 ;
        $this->id = $id;
        $this->totlen = strlen( $this->rawdata );
        $this->len = $this->totlen;
        $this->totpck = 1;
        $this->pck = 0;
        $this->crc = Vent::getCRC( $this->rawdata );
        $this->encodeData();
        $this->encodeHeader();

        $this->packet = $this->header . $this->data;
    }
}

#[\AllowDynamicProperties]
class VentResponsePacket extends VentPacket
{
    public bool $m_valid = false;

    public function isValid(): bool
    {
        return $this->m_valid;
    }

    public function decodeHeader(): bool
    {
        $table = getHeadEncodeRef();

        $key_array = unpack( "n1", $this->header );
        $chars = unpack( "C*", substr( $this->header, 2 ));
        if (!is_array($key_array) || !is_array($chars)) {
            return false;
        }
        $key = $key_array[1];

        $a1 = smallCast( $key, 8 );
        $a2 = $key >> 8;

        if ( $a1 == 0 ) {
            return false;
        }

        $item_no = 1;

        for( $i = 1; $i <= count( $chars ); $i++ ) {
            $chars[$i] = smallCast( $chars[$i] - $table[$a2] - (( $i - 1 ) % 5 ), 8 );
            $a2 = smallCast( $a2 + $a1, 8 );

            if ( ( $i % 2 ) == 0 ) {
                $short_array = unpack( "n1", pack( "C2", $chars[$i - 1], $chars[$i] ));
                if (!is_array($short_array)) {
                    return false;
                }
                $this->head_items[$item_no] = $short_array[1];
                $item_no++;
            }
        }

        if (( $this->zero != 0 ) || ( $this->cmd != 3 )) {
            return false;
        }

        if ( $this->len != strlen( $this->data )) {
            return false;
        }

        $this->headkey = $key;
        return true;
    }

    public function decodeData(): bool
    {
        $table = getDataEncodeRef();

        $a1 = smallCast( $this->datakey, 8 );
        $a2 = $this->datakey >> 8;

        if ( $a1 == 0 ) {
            return false;
        }

        $chars = unpack( "C*", $this->data );
        if (!is_array($chars)) {
            return false;
        }

        for( $i = 1; $i <= count( $chars ); $i++ ) {
            $dec_char = smallCast( $chars[$i] - $table[$a2] - (( $i - 1 ) % 72 ), 8 );
            $a2 = smallCast( $a2 + $a1, 8 );
            $this->rawdata .= chr( (int)$dec_char & 0xFF );
        }

        return true;
    }

    public function __construct( string $packet )
    {
        $plen = strlen( $packet );

        if (( $plen > VENT_MAXPACKETSIZE ) || ( $plen < VENT_HEADSIZE )) {
            return;
        }

        $this->mapHeader();
        $this->packet = $packet;
        $this->header = substr( $packet, 0, VENT_HEADSIZE );
        $this->data = substr( $packet, VENT_HEADSIZE );
        $this->rawdata = '';

        if ( !$this->decodeHeader() ) {
            return;
        }
        if ( !$this->decodeData() ) {
            return;
        }

        $this->m_valid = true;
    }
}
/* end of VentResponsePacket class */
?>