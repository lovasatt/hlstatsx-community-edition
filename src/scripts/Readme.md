# HLstatsX : Community Edition

![PHP Version](https://img.shields.io/badge/PHP-8.4-777bb4.svg?style=flat-square&logo=php)
![Docker Build](https://github.com/lovasatt/hlstatsx-community-edition/actions/workflows/ci.yml/badge.svg)
[![github-release](https://img.shields.io/github/v/release/lovasatt/hlstatsx-community-edition?style=flat-square)](https://github.com/lovasatt/hlstatsx-community-edition/releases/)
![Game](https://img.shields.io/badge/Games-CS2%20Support-orange.svg?style=flat-square)
![GitHub repo size](https://img.shields.io/github/repo-size/lovasatt/hlstatsx-community-edition?style=flat-square&label=Web%20Size&color=blue)

HLstatsX Community Edition is an open-source project licensed under GNU General Public License v2 providing real-time statistics and ranking for Source, Source 2, and GoldSrc engine-based games. HLstatsX Community Edition uses a high-performance Perl daemon to parse logs streamed from game servers. Data is stored in a MySQL/MariaDB database and presented through a modern PHP web frontend.

Counter-Strike 2 is natively supported: the updated `hlstats.pl` daemon directly handles both UDP and HTTP log streaming (`logaddress_add_http`) alongside the CS2 CounterStrikeSharp SuperLogs plugin (legacy [`source-udp-forwarder`](https://github.com/startersclan/source-udp-forwarder) remains available as an optional profile).

## 🚀 Key Features

### 🌐 Hybrid Log Ingestion (UDP + HTTP)
- **Unified Multi-Protocol Listener**: Handles legacy `srcds` UDP logs and CS2’s native HTTP-based log stream (`logaddress_add_http`) simultaneously on the same daemon port.
- **Asynchronous Event Handling**: Powered by non-blocking `IO::Select` socket multiplexing for high-throughput packet processing.
- **Multi-Server Concurrency**: Real-time event streaming across multiple servers without dropped packets.
- **Automatic Log Normalization**: Native parser for CS2 SuperLogs event format and 9-zone anatomical hitgroups (including `neck`).

### 📡 Dual RCON Engine & Multi-Key Latency Tracking
- **Hybrid RCON Architecture**: Native UDP challenge-response RCON for GoldSrc (CS 1.6, HL1, TFC, DoD) and TCP Source RCON for Source 1 & CS2.
- **Multi-Key Ping Reconciliation**: Seamlessly maps player latency in CS2 (where SteamIDs are omitted from `status` output) using an intelligent fallback chain (`UniqueID -> UserID -> Name -> Address`).
- **Resilient Spectator Watchdog**: Eliminates 250s idle-disconnect drops while spectating via dynamic watchdog timestamp resets and Source 2 engine inspection.
- **Real-Time Latency Database**: Directly records latency events to `hlstats_Events_Latency` for both online players and local LAN zero-latency testing (`0 ms`).

### 🧠 True CS2 Zero-Slot (Slot 0) & Anti-Ghosting Support
- Native support for CS2's 0-indexed player slots (`UserID: 0`), preventing false idle-disconnects or missing stats for the first joined player.
- Built-in CS2 weapon translation layer (`inferno -> firebomb` for CTs, `usp_silencer`, `m4a1_silencer`).
- Accurate map name detection via CS2 `loaded spawngroup` and Workshop map lumplog parsing.
- Instant ghost cleanup on client console quit (`(CS2 QUIT)` guard).

### 🗺️ Modernized Interactive Mapping & Responsive UI
- **Zero-Dependency Leaflet Engine**: Replaced deprecated Google Maps API with local Leaflet 1.9.4 featuring 4 live tile layers (Hybrid, Normal, Satellite, Physical) and 35 customizable map regions.
- **Full Responsive Dark Mode**: Optimized with `modern-responsive.css` for mobile/desktop fluid scaling, non-destructive dark tile inversion (preserving marker and flag colors), and dark popup bubble styling.
- **Fluid Asset Scaling**: Prevents table overflows and horizontal layout shifts for server load graphs and signature banners (`max-width: 750px`).

### 🔒 Modern Web Frontend (PHP 8.4 Ready)
- Fully refactored for **PHP 8.3 and 8.4** (zero deprecated notices, strict typing, null coalescing).
- **Metadata Lock Fix**: Scoped temporary table operations (`DROP TEMPORARY TABLE`) preventing MariaDB 10.11+ lock contention.
- **Full Steam Avatar Support**: Automatic SteamID3 / 64-bit conversion and GZIP cURL decompression.
- **Silent Password Migration**: Transparently upgrades legacy MD5 / SHA passwords to secure `password_hash()` (Argon2id / Bcrypt) upon user login.
- **Offline Local GeoIP2 Architecture**: Reads `GeoLite2-City.mmdb` binary directly from `/src/scripts/GeoLiteCity` without external API dependencies or license conflicts.

### 🔌 Multi-Engine Plugin Compatibility
- **Source 1**: Fully supports legacy `hlstatsx.smx` SourceMod plugin.
- **GoldSrc**: Fully supports `hlstatsx.amxx` (AMX Mod X).
- **CS2 / Source 2**: Fully compatible with CounterStrikeSharp & MetaMod plugins (emulating `hlx_sm_*` commands).

## 🎮 29 Supported Games & Mods

Run all your game servers on a single HLstatsX installation:
* **Counter-Strike Series**: Counter-Strike 2 (CS2), CS:GO, CS:Source, CS 1.6, CSPromod
* **Team Fortress**: Team Fortress 2 (TF2), Team Fortress Classic (TFC), Fortress Forever (FF)
* **Left 4 Dead**: Left 4 Dead, Left 4 Dead 2
* **Day of Defeat**: Day of Defeat: Source (DoD:S), Day of Defeat (DoD)
* **Half-Life**: Half-Life 2 Deathmatch (HL2:MP), Half-Life 2 CTF, Half-Life 1 (Valve)
* **Community Mods**: Insurgency, Age of Chivalry (AoC), Zombie Panic! Source (ZPS), The Hidden: Source, Fistful of Frags (FoF), GoldenEye: Source (GES), Battle Grounds 2 (BG2), NeoTokyo (NTS), Pirates, Vikings & Knights II (PVKII), Dystopia, Nuclear Dawn, Dino D-Day, Stargate: TLS, Natural Selection.
* **Source 2 Engine Extensibility**: Dynamic engine abstraction layer supporting future Source 2 community modifications (`s2_*`).

## 🐳 Quick Start with Docker (Recommended)
The modernized way to deploy HLStatsX:CE. Featuring automated setup, this version runs a **Debian 13 (Trixie)** and **PHP 8.4** stack inside the container, ensuring seamless compatibility across **Linux, Windows, and macOS**.

```bash
# 0. Clone the repository (if not done yet) (linux example)
git clone https://github.com/lovasatt/hlstatsx-community-edition.git hlstatsx
cd hlstatsx

# 1. Prepare your environment file
cp .env.example .env

# 2. Setup GeoIP (Optional, but recommended)
# To enable GeoIP functionality, obtain the latest GeoLite2-City.mmdb from MaxMind and copy it into `/src/scripts/GeoLiteCity`. On Linux, ensure the file is readable.

# 3. Configure credentials
# Open .env and adjust the minimum required settings:
# - DB_ROOT_PASS & DB_PASS: Set your secret database passwords.
# - PROXY_KEY: Set your secret key (must match your CS2 / game server config).

# 4. Build and launch the stack
docker compose up -d

# 5. Access the Web Interface
# Open in browser: http://your-server-ip/ (or http://localhost/)
# Default Admin: admin
# Default Password: 123456
```
Ensure no other service is using the same ports (default: web 80, mariadb 3306 on `127.0.0.1` only, daemon 27500). By default, `DB_BIND=127.0.0.1` keeps the database reachable from this host only; see the main repository `README.md` if remote game servers need direct database access.

The Docker image does not include the web installer: the stack creates `config.php` from `config.example.php`, `hlstats.conf` from `hlstats.example.conf`, and `config.inc.php` (heatmaps) from `config.inc.example.php` on first start and initialises the database itself.

### Standalone Installation Guide

All required files are located within the **`/src`** directory.

**Web installer (recommended):**
1. Upload the contents of `/src/web/` to your web server and point the Document Root to that folder (see step 2 below for the ownership/permissions).
2. Create an empty MySQL/MariaDB database and a database user for it.
3. Open the site in your browser. You are sent to the installer (`install.php`), a five-step wizard: requirements, database, schema import, site and administrator account, finish. It lists any missing PHP extension together with its Debian/Ubuntu package name.
4. At the end click **Delete install.php** (or remove the file yourself). The installer locks itself as soon as `config.php` contains a database, so it cannot be used to re-configure a running site.
5. Continue with **3. Perl Daemon** below.

*Requirements: PHP 8.3 or newer (8.4 recommended) with `mysqli`, `gd` (FreeType), `curl`, `mbstring` and `simplexml`. An existing HLstatsX:CE database can be reused ("Use Existing Tables"); the installer never imports over existing tables.*

**Manual setup:** follow steps 1 and 2 below (they replace the installer), then continue with step 3.

### 1. Database Setup
1. Create a MySQL/MariaDB database.
2. Import the initial schema: `./src/sql/install.sql`
3. *Note: For existing installations, log in to the Web Admin Panel and click the **HLX:CE Database Updater** button when a schema update is pending. Always back up the database first.*
4. *When updating a standalone installation, keep your existing `config.php`, `heatmaps/config.inc.php`, and `hlstats.conf`, and do not upload `install.php`. If you update with `git pull`, copy those three files aside first and put them back afterwards, because they are no longer tracked in the repository (when upgrading heatmaps from an older release, merge your values into a fresh copy of `heatmaps/config.inc.example.php`).*

### 2. Web Frontend (PHP 8.4)
1. **Upload:** Transfer `/src/web/` contents to your web server's directory.
2. **Document Root:** Point your webserver's Document Root specifically to the `/web` folder.
3. **Configuration:** copy `./src/web/config.example.php` to `./src/web/config.php` and edit the database credentials (`DB_ADDR`, `DB_USER`, `DB_PASS`, `DB_NAME`). `config.php` is not part of the repository, so updates never overwrite it. Do not upload `install.php` on a manual setup.
4. **Linux Permissions:** Ensure the web server user (e.g., `www-data`) has proper ownership:
   ```bash
   # Example for Ubuntu/Debian:
   chown -R www-data:www-data /path/to/src/web
   chmod -R 755 /path/to/src/web
   ```
5. **Log Streaming:** To ensure game servers stream logs correctly to your daemon (port 27500):
    **Counter-Strike 2 (Source 2) Native HTTP:** Add the following parameter to your CS2 server launch options:
     ```bash
     +log on +logaddress_add_http "http://HLSTATSX_SERVER_IP:HLSTATSX_PORT/GAMESERVER_PORT"
     ```
     *Example:*
     ```bash
     +log on +logaddress_add_http "http://192.168.1.1:27500/27015"
     ```
    **Source 1 Games (CS:S, TF2, CS:GO, DoD:S) server.cfg:**
     ```cfg
     log on
     logaddress_add YOUR_HLSTATSX_SERVER_IP:HLSTATSX_SERVER_PORT
     ```
     *Example:*
     ```bash
     log on
     logaddress_add 192.168.1.1:27500
     ```

6. **CS2 Dedicated Server Integration:**
To enable real-time tracking for Counter-Strike 2:<br>
    Deploy Plugins: Copy the pre-compiled plugins from `./src/counterstrikesharp/plugins/` to your server's directory:<br>
    `game/csgo/addons/counterstrikesharp/plugins/`<br>
    Configuration: Update the .json configuration files for plugins with your database credentials.<br>
    Warmup Control: The included Warmup plugin automatically disables logging during warmup periods to prevent erroneous data collection and ensure statistical integrity.<br>

### 3. Perl Daemon (standalone, without Docker)
1. **Perl:** version 5.10 or newer (Linux, or Windows with Strawberry Perl / ActivePerl).
2. **Required modules:** `DBI` and `DBD::mysql`.
3. **Optional module:** `GeoIP2::Database::Reader` for offline GeoLite2 country/city lookups (automatically pulls in `MaxMind::DB::Reader`). Without it, the daemon still runs normally and simply skips player geolocation.

#### Option A: Install via Package Manager (Recommended on Linux)
- **Debian / Ubuntu** (`libdbd-mysql-perl` automatically pulls in `libdbi-perl`):
  ```bash
  sudo apt update
  sudo apt install perl libdbd-mysql-perl
  # Optional (GeoLite2 lookups):
  sudo apt install libgeoip2-perl
  ```
- **RHEL / Rocky / AlmaLinux / Fedora:**
  ```bash
  sudo dnf install perl perl-DBI perl-DBD-MySQL
  ```

#### Option B: Install Manually via CPAN (Cross-platform / Minimal Systems)
If pre-built OS packages are unavailable (for example, when `libgeoip2-perl` is missing from your distro, or on Windows / custom Perl setups), install the GeoIP2 modules using the CPAN shell.

* **Database drivers (`DBI` / `DBD::mysql`):** On Linux, prefer **Option A** for the database driver, especially with **MariaDB** (`DBD::mysql` 5.x on CPAN requires MySQL 8.0+ headers and refuses to build against `libmariadb-dev`; if needed on MariaDB, install `DBI` and `DVEEDEN/DBD-mysql-4.055.tar.gz` instead). On Windows, **Strawberry Perl** already bundles `DBI` and `DBD::mysql` out of the box.

```bash
perl -MCPAN -e shell
# (type "yes" if asked for automatic configuration on first run)
cpan> install MaxMind::DB::Reader
cpan> install GeoIP2::Database::Reader
cpan> quit
```

4. **Configuration & Startup:** copy `./src/scripts/hlstats.example.conf` to `./src/scripts/hlstats.conf` and edit your database credentials there, then start the daemon from `./src/scripts/` with `./run_hlstats` (or `perl hlstats.pl --port 27500`).

#### Scheduled Maintenance (Cron)
Unlike the Docker setup (which runs cron automatically), a standalone installation requires scheduled jobs for daily awards, ribbons, player inactivity, database pruning, DNS resolution, and heatmap generation.

For heatmap generation, copy `./src/heatmaps/config.inc.example.php` to `./src/heatmaps/config.inc.php` and set your database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`), `HLXCE_WEB`, `HUD_URL`, and `TZ`.

Run the Perl scripts under a dedicated unprivileged user (e.g., `hlstats`, matching the Docker setup) and heatmap generation under the web server user (`www-data`). Create `/etc/cron.d/hlstatsx` (with `0644` permissions, owned by `root`):
```cron
# Daily at 00:05 — awards, ribbons, player inactivity & DB pruning (default: -iarp)
5 0 * * * hlstats cd /path/to/src/scripts && perl hlstats-awards.pl >/dev/null 2>&1

# Daily at 00:10 — reverse DNS hostname resolution (only needed if DNSResolveIP is enabled)
10 0 * * * hlstats cd /path/to/src/scripts && perl hlstats-resolve.pl >/dev/null 2>&1

# Every 30 minutes — generate map kill heatmaps as the web server user
*/30 * * * * root su -s /bin/sh www-data -c "cd /path/to/src/heatmaps && php generate.php" >/dev/null 2>&1
```
*(Note: Replace `hlstats` with the unprivileged user running your daemon, and always `cd` into the target directory first so relative paths like `./hlstats.conf` resolve correctly.)*

Detailed installation instructions on the wiki:

## :book: Documentation

- https://github.com/NomisCZ/hlstatsx-community-edition/wiki 🚧 Wiki - work in progress 🚧