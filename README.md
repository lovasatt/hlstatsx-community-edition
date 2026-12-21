# HLstatsX : Community Edition

![PHP Version](https://img.shields.io/badge/PHP-8.4-777bb4.svg?style=flat-square&logo=php)
[![PHPStan Level 8](https://img.shields.io/github/actions/workflow/status/lovasatt/hlstatsx-community-edition/phpstan.yml?branch=master&style=flat-square&label=PHPStan%20Level%208)]
![Docker Build](https://github.com/lovasatt/hlstatsx-community-edition/actions/workflows/ci.yml/badge.svg)
[![github-release](https://img.shields.io/github/v/release/lovasatt/hlstatsx-community-edition?style=flat-square)](https://github.com/lovasatt/hlstatsx-community-edition/releases/)
![Game](https://img.shields.io/badge/Games-CS2%20Support-orange.svg?style=flat-square)
![GitHub repo size](https://img.shields.io/github/repo-size/lovasatt/hlstatsx-community-edition?style=flat-square&label=Web%20Size&color=blue)

HLstatsX Community Edition is an open-source project licensed
under GNU General Public License v2 and is a real-time stats
and ranking for Source engine based games. HLstatsX Community
Edition uses a Perl daemon to parse the log streamed from the
game server. The data is stored in a MySQL Database and has
a PHP frontend.

Counter-Strike 2 is natively supported: the updated hlstats.pl daemon handles both UDP and HTTP log streaming directly alongside the CS2 SuperLogs plugin (legacy [`source-udp-forwarder`](https://github.com/startersclan/source-udp-forwarder) remains available as an optional profile).

Existing StartersClan HLstatsX databases can be upgraded in place with the built-in Database Updater, preserving historical statistics and player data (back up first). The modernized PHP codebase passes PHPStan Level 8 (0 errors, no baseline), reflecting a strong commitment to code quality and long-term maintainability.

## :loudspeaker: Important changes

| Date | Description / Feature | Support Status / Additional Information |
| :--- | :--- | :--- |
| 2026-12-09 | **CS2 Plugin Hardening, Heatmap Configuration & Installer Polish** | **feat(web): five-step web installer (`install.php`), `config.php` and `hlstats.conf` are no longer tracked (`config.example.php` and `hlstats.example.conf` are the templates); fix(cs2-plugins): profile menu protected against slot reuse and failed updates, grenade and R8 weapon stats fixed, rebuilt on CounterStrikeSharp 1.0.381 (SuperLogs 2.7); refactor(heatmaps): `config.inc.example.php` (your `config.inc.php` is no longer overwritten on update), new `TZ` and `HEATMAP_*` settings** |
| 2026-11-24 | Team Handling for All Games, PHPStan Level 8 & PHP 9.0 Readiness | fix(daemon,rcon,db,web): team self-healing and map-change team retention for all games, ghost-player protection, CS2 bot RCON fix; XSS/escaping hardening; web code passes PHPStan Level 8: no new errors (legacy findings baselined) |
| 2026-11-12 | MistServer Live Streams, Cache Hardening & Proxy Security | feat(voice): MistServer HLS/WebRTC player, stampede-proof atomic cache & proxy fix |
| 2026-10-20 | Modernized Heatmap Engine & Multi-Level CS2 Radars | feat(heatmaps)!: ground-up rewrite, multi-level Z radar, GLightbox carousel, reverse-proxy hardening (v1.12.7 / DB 99) |
| 2026-09-22 | Steam Cache, Optimize Profile tabs | perf(core): modernize steam cache, optimize profile tabs, and harden database schema (v1.12.6 / DB 98) |

<details>
<summary>Older changes (2020 – September 2026)</summary>

| Date | Description / Feature | Support Status / Additional Information |
| :--- | :--- | :--- |
| 2026-09-08 | Native Discord Integration & Voice Server Modernization | feat(discord): Widget API, live rooms & game badges; feat(ts3): ServerQuery & ts3server://; fix(admin): Strict validation, ports 0 & deletion |
| 2026-09-04 | Database Overhaul, Web Security & CS2 Meta Completion (v1.12.5) | feat(db): Full InnoDB/UTF8MB4, Y2038 & Update 97; feat(sec): Argon2id, CSRF & Leaflet; feat(cs2): Neck hitgroups & daemon hardening |
| 2026-08-13 | Avatar Fixes, Docker MariaDB 11.8 LTS & Lock Prevention | fix(web): SteamID3 avatars, cURL gzip & HTML syntax; perf(db): MariaDB 11.8 & temporary table locks |
| 2026-08-08 | Daemon Stability & In-Game UI Refinement | fix(daemon): Banid lookup, GeoIP safety & typos; feat(plugin): inline K/D ratio display |
| 2026-07-28 | PHP 8.x compatibility, and Dockerfiles | fix(web): PHP 8.x compatibility, GD graphics fixes, security, UI alignment and Dockerfiles |
| 2026-07-22 | Direct Dual-Protocol Log Streaming & SuperLogs v2.4 | Native HTTP & UDP listening on port 27500. Standalone UDP Forwarder made optional via Docker profile. |
| 2026-07-15 | CounterStrikeSharp 1.0.371 & .NET 10 Compatibility Update | Plugin fixes, stability improvements, and responsive UI updates. |
| 2026-05-16 | CS2 Knife fix (T/CT differentiation) | Correctly logs basic knife as `knife_t` for Terrorists and `knife` for CTs; resolves inaccurate kill stats in SuperLogs |
| 2026-04-23 | v1.12.3 - AG2 & Hitgroup Fix | Critical update for CS2 AnimGraph 2 engine changes. Restores precise hitgroup logging and stability. |
| 2026-03-14 | Modern Docker Stack | PHP 8.4, Debian 13, Automated DB init & CI verification. 🚀 |
| 2026-02-15 | Modern In-Game Interface | Integrates HLStatsX with Counter-Strike 2 using rich HTML dashboards for rankings, weapon stats, and player management. The in-game menus can be accessed with !mm (EloRank) and !hlx (HLStatsX). |
| 2026-01-28 | Unified Weapon System | Full-Stack Hitgroup & Loadout Refactor for Source 2 🎯 |
| | Generic Hitgroup | Implemented 'Body' (Generic 0) support across C#, Perl, and SQL |
| | Database Update | Update #94: Automated SQL schema migration for 8th hitgroup |
| 2026-01-12 | Core Refactoring | Modular CSS Platform: Adaptive Modes (Normal/Dark) and Mobile UX 📱 |
| | Visual Design | High-contrast Light & Dark modes with brightness-corrected assets |
| 2026-01-02 | Modernized Build | PHP 8.4 and Counter-Strike 2 Support 🚀 |
| | PHP Version | Full PHP 8.4 compatibility (Zero deprecated warnings) |
| | Security | Silent Migration (Legacy MD5 auto-upgrade to `password_hash`) |
| | CS2 Support | Updated Daemon (Correct CT/T fire/inferno differentiation) |
| | Calculations | EloRank System & SuperLogs plugin integration |
| | Architecture | Modernized `/src` directory structure |
| 07.01.2020 | #45 GeoIP2 Update | Linux script updated, GeoLite2 MaxMind database (GDPR) [Ref](https://blog.maxmind.com/2019/12/18/significant-changes-to-accessing-and-using-geolite2-databases/) |

</details>

---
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
3. *Note: Existing StartersClan databases can be upgraded in place without data loss—log in to the Web Admin Panel and run the **HLX:CE Database Updater** (silent password migration runs automatically; always back up your database first).*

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

### 3. Perl Daemon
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

Heatmap generation has its own configuration: copy `./src/heatmaps/config.inc.example.php` to `./src/heatmaps/config.inc.php` and set the database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`), `HLXCE_WEB` (absolute path of the web root), `HUD_URL` and `TZ` (your timezone, e.g. `Europe/Budapest`; this is also the default, so set your own). `config.inc.php` is not part of the repository, so updates never overwrite it.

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

Detailed installation instructions on the wiki

---

## :book: Documentation

- https://github.com/NomisCZ/hlstatsx-community-edition/wiki 🚧 Wiki - work in progress 🚧

## :speech_balloon: Help

- https://forums.alliedmods.net/forumdisplay.php?f=156

---

## Usage (docker)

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
Ensure no other service is using the same ports (default: web 80, mariadb 3306, daemon 27500).

### Docker Compose

The stack is managed via a single `docker-compose.yml` file. Database initialization and configuration are fully automated.

| Service | Internal Port | External Port | Protocol | Description |
| :--- | :--- | :--- | :--- | :--- |
| **Web** | 80 | **80** | TCP | Web Interface (Admin: `admin` / `123456`) |
| **Forwarder (Optional)**| 26999 | **26999** | TCP/UDP | Legacy UDP proxying (Enable via COMPOSE_PROFILES=forwarder) |
| **Daemon** | 27500 | **27500** | TCP/UDP | Direct log processor (+logaddress_add_http or direct UDP) |
| **Database** | 3306 | **3306** (this host only by default, see `DB_BIND`) | TCP | MariaDB server |

- **Direct Logging:** Direct daemon logging (port 27500) is natively supported for all games including Counter-Strike 2. The Legacy UDP Forwarder is disabled by default to save resources.
- **Enabling Legacy Forwarder:** If you run legacy UDP setups targeting port 26999, uncomment COMPOSE_PROFILES=forwarder in your .env or run docker compose --profile forwarder up -d.
- **Automated Init:** The `install.sql` is automatically imported into the MariaDB container on the first run.
- **No installer in the image:** `install.php` is removed from the Docker image; the stack initialises the database itself. `config.php` is created from `config.example.php` on first start, and the values from your `.env` are applied. The heatmap configuration (`/opt/heatmaps/config.inc.php`) is created from `config.inc.example.php` the same way, and `TZ` from your `.env` sets the timezone of the generated heatmaps. The daemon configuration (`/home/hlstats/scripts/hlstats.conf`) is created from `hlstats.example.conf` the same way; its database values come from your `.env`.
- **Dynamic Setup:** The `PROXY_KEY` from your `.env` file is automatically injected into the database and configuration files during startup.
- **Port Conflict:** If port 80 or 3306 etc is already in use on your host, change the mapping in your `.env` (e.g., `WEB_PORT=81`).
- **Database access:** The database port is published on `127.0.0.1` only (`DB_BIND=127.0.0.1` in `.env`). If external plugins (for example CS2 servers on other hosts) must reach the database, set `DB_BIND=0.0.0.0` (or the IP of one interface), restrict the port to your game servers with a firewall (Docker bypasses `ufw`, use the `DOCKER-USER` chain) and give every plugin its own database user limited to its host and database.

Note: The UDP Forwarder is optional and disabled by default.
When adding your game server via the web interface, set the Daemon IP/Hostname to `hlx-daemon` (not `localhost`) so that HLX:CE can properly communicate with the daemon. After making configuration changes, reload or restart the daemon for them to take effect.

### Upgrading (docker)

1. **Update code:** Pull the latest changes from the repository.
   ```bash
   git pull origin master
   ```
2. **Rebuild containers:** Restart the stack and rebuild images to apply changes.
   ```bash
    Standard Update (Fast):
    Rebuilds your containers with code changes in seconds using Docker cache:

    docker compose up -d --build

    Full Security & System Update (Recommended periodically):
    Pulls the latest base images (PHP / Debian / MariaDB) and forces a clean rebuild with all fresh OS security patches:

    docker compose build --pull --no-cache
    docker compose up -d
   ```
3. **Database Migration:** Login to the **Web Admin Panel.** If a schema update is required, a notice will appear. Click the HLX:CE Database Updater button to finish the upgrade.

### Upgrading (standalone)

1. Back up your database, your `config.php`, your `heatmaps/config.inc.php` and your `scripts/hlstats.conf`.
2. Upload the new files over the old ones. Keep your existing `config.php` and `hlstats.conf` (they are not part of the release) and do **not** upload `install.php`; delete it if it is present. If you update with `git pull`, copy your `config.php`, `heatmaps/config.inc.php` and `scripts/hlstats.conf` aside first, because these files are no longer tracked in the repository (an edited file would block the pull). Put them back afterwards. **Heatmaps (with either update method):** an existing `heatmaps/config.inc.php` does not contain the new settings, so heatmap generation stops with a "config.inc.php is outdated" message. Create a fresh `config.inc.php` from `config.inc.example.php` and carry your values over, or add the new `TZ`, `HEATMAP_GAME`, `HEATMAP_SRC_DIR` and `HEATMAP_IMPORT_DIR` lines to your existing file.
3. Login to the **Web Admin Panel** and run the **HLX:CE Database Updater** if a notice appears.
4. Replace the Perl daemon files in `./src/scripts/` (keep your `hlstats.conf`) and restart the daemon.

## Development

Modern deployment uses the **Docker Compose V2** plugin. Use `docker compose` instead of the legacy `docker-compose`.

### 📋 Useful Development Commands

**Accessing containers (Shell):**
```bash
# Web container shell
docker compose exec web bash

# Daemon container shell
docker compose exec daemon bash

# Database container shell
docker compose exec db bash
```
**Manual script execution (inside the daemon):**
```bash
# Generate daily awards
docker compose exec daemon su hlstats -c "perl /home/hlstats/scripts/hlstats-awards.pl"

# Resolve player countries via GeoIP
docker compose exec daemon su hlstats -c "perl /home/hlstats/scripts/hlstats-resolve.pl"
```
**Database Backup & Restore:**
Credentials are read from the .env file automatically if it exists; if not, default values are used.
```bash
# Create a backup (dump)
docker compose exec -T db mariadb-dump -u DB_USER -p"DB_PASS" DB_NAME > backup.sql

# Restore a backup
docker compose exec -T db mariadb -u DB_USER -p"DB_PASS" DB_NAME < backup.sql
```
**External Database Access (for CS2 Plugins)**
If you use external plugins (like CounterStrikeSharp, EloRank, or MatchZy) that require their own database or need to connect to HLStatsX, follow these steps.

```bash
#Create a new database:
docker compose exec -T db mariadb -u root -p"DB_ROOT_PASS" -e "CREATE DATABASE IF NOT EXISTS other_plugin_db;"

#For local plugins (same host): grant access to your existing DB_USER (from .env):
docker compose exec -T db mariadb -u root -p"DB_ROOT_PASS" -e "GRANT ALL PRIVILEGES ON other_plugin_db.* TO 'DB_USER'@'%'; FLUSH PRIVILEGES;"

#For remote game servers (recommended): create a dedicated user limited to its own database and server IP:
docker compose exec -T db mariadb \
  -u root \
  -p"DB_ROOT_PASS" \
  -e "CREATE USER IF NOT EXISTS 'PLUGIN_USER'@'GAME_SERVER_IP' IDENTIFIED BY 'PLUGIN_PASS';
      GRANT ALL PRIVILEGES ON other_plugin_db.* TO 'PLUGIN_USER'@'GAME_SERVER_IP';
      FLUSH PRIVILEGES;"

#Populate the new database from an SQL file:
docker compose exec -T db mariadb -u root -p"DB_ROOT_PASS" other_plugin_db < your_plugin_data.sql

#Delete (Drop) the database:
docker compose exec -T db mariadb -u root -p"DB_ROOT_PASS" -e "DROP DATABASE IF EXISTS other_plugin_db;"
```
#### Plugin Connection Details
Use these settings in your plugin's configuration file (e.g., `config.json`).
Do not use variables here; type the actual values you defined in your `.env` file.
The "Remote Server" column requires `DB_BIND=0.0.0.0` (or a specific interface IP) in your `.env`; by default the database is reachable from this host only.

| Setting | Value (Local Host) | Value (Remote Server) |
| :--- | :--- | :--- |
| **Database Host** | `127.0.0.1` | `Your_Server_Public_IP` |
| **Database Port** | `3306` (or your `DB_PORT`) | `3306` (or your `DB_PORT`) |
| **Database User** | `hlstatsx` (or your `DB_USER`) | `PLUGIN_USER` |
| **Database Password** | `Your secret DB_PASS` | `PLUGIN_PASS` |
| **Database Name** | `other_plugin_db` | `other_plugin_db` |


**Live Troubleshooting (Logs):**
```bash
# Follow all logs
docker compose logs -f

# Web interface logs
docker compose logs -f web

# Daemon (Perl log parser) logs
docker compose logs -f daemon

# UDP Forwarder logs (only if using legacy profile)
docker compose --profile forwarder logs -f forwarder

# MariaDB container logs
docker compose logs -f db
```
**System Management:**
```bash
# Restart services individually
docker compose restart daemon web db

# Stop and remove containers (keeps volumes/data)
docker compose down

# FULL RESET: Remove everything (containers, networks, and ALL database data)
docker compose down -v --remove-orphans

# Clean up unused Docker resources
docker system prune -a -f
docker volume prune -f
docker network prune -f
```

## Troubleshooting & FAQ

### Q: I see "Waiting for DB..." in the daemon logs for a long time.
A: This is normal during the first launch. The MariaDB container needs time to initialize the database and import `install.sql`. The daemon will automatically start as soon as the database is ready.

### Q: My game server logs are not appearing in the stats.
A: Check the following:
1. **Proxy key:** Ensure the `PROXY_KEY` in your `.env` matches the key in **Web Admin Panel > HLStatsX Settings** and in your `HLStatsX_SuperLogs.json`.
2. **Port connectivity:** Ensure port `27500` (both UDP and TCP) is open in your server host firewall (e.g. UFW or Cloud Security Groups).
3. **CS2 Launch Option / Plugin:** Ensure your CS2 server uses `+logaddress_add_http "http://your_server_ip:27500/27015"` or the `HLStatsX_SuperLogs` plugin configured with port `27500`.
4. **Daemon IP/Hostname:** When adding a game server in the web interface, set **Daemon IP/Hostname** to `hlx-daemon` (not `localhost`) to ensure the daemon reloads properly.

### Q: How do I change the web port from 80 to something else?
A: Set the `WEB_PORT` variable in your `.env` file (e.g., `WEB_PORT=81`) and then restart the stack:
```bash
docker compose up -d
```