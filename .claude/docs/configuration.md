# Configuration

Configuration is a single flat `$settings` array threaded through every function
call.

## The settings model

- `config/phoenix.default.php` is the template holding **every** key with a
  sensible default and a one-line `/* comment */`. Code reads `$settings['key']`
  directly with **no fallback layer**, so every key a new feature reads MUST
  exist here. (Its header says "do not modify" — that's for installs; during
  development this is exactly where you add a new setting.)
- `config/phoenix.custom.php` (gitignored) is the operator override, written by
  the installer as `$settings['key'] = 'value';` lines. The installer only knows
  about the keys it writes; everything else falls back to the default file.
- `settings_load()` loads default then custom and returns the merged array; the
  bootstrap then injects `phoenix_version` into `$settings` at runtime — same
  mechanism, not persisted.

**`$settings` also carries request state, and it is not all configuration.**
`admin_panel_controller()` injects `nav_counts`, `nav_alerts` and `server_stats`
so the shared layout can render badges and gauges without doing I/O of its own.
Anything that iterates `$settings` must skip them — the admin Settings page
lists the array verbatim and rendered them as though an operator had set them,
until it grew a skip list. Keys are declared optional (`nav_counts?:`) in the
`PhoenixSettings` alias in `.qlty/configs/phpstan.dist.neon`, which is also
where a new setting has to be registered or phpstan fails the build.

When adding a tunable: add the key + default + comment here, read
`$settings['key']` where needed, and (if operator-relevant) make the installer /
admin Settings page write it.

## Notable keys

Full list with comments is in `config/phoenix.default.php`. Highlights:

**Tracker behavior**
- `open_tracker` — **tracks anything announced to it, by anyone**, and open
  trackers are routinely found and abused. Off = closed/private tracker
  (BEP 27); only registered `info_hash`es may announce/scrape.
- `register_ips` — IPs/CIDRs whose announces register an unknown `info_hash`
  on a closed tracker (any event; unlisted, ownerless row via
  `torrent_register()`). Matched against the connection address only —
  `peer_can_register()` calls `peer_address_candidates()` with an empty `$get`
  so `allow_client_ip` params can't claim it. Ignored when `open_tracker` is on.
- `announce_rec_interval` / `announce_min_interval` — client request cadence.
- `default_peers` / `max_peers` — peer-list sizing.
- `default_compact`, `announce_external_ip` (BEP 24).
- `full_scrape` — allow info_hash-less scrapes returning every torrent: it lets
  a torrent client list the whole tracker, the same reach `public_index` gives a
  browser. Turn it off alongside `public_index` when the list is meant to be
  private — on its own it ignores the allowed-torrents filter, so it does not
  respect a closed tracker.
- `scrape_min_interval` — advertised as `flags.min_request_interval`, an
  unofficial scrape extension rather than anything in BEP 48.
- `random_peers` / `random_peers_threshold` — peer-selection randomization.

**Cleanup**
- `clean_request_percent` — % of announces that trigger idle-peer cleanup.
- `clean_with_cron` — move cleanup to cron (`bin/prune-database.php`) for
  faster responses.
- `task_retention`, `stats_retention`, `backup_retention` — pruning windows.

**Proxy / IP resolution**
- `forwarded_headers` — ordered list of forwarded-address headers to trust
  (`x-forwarded-for`, `forwarded`, `x-real-ip`, `cf-connecting-ip`,
  `true-client-ip`, `client-ip`); empty (default) trusts none, using `REMOTE_ADDR`
  only. Chain headers are walked right-to-left, skipping `trusted_proxies`, so an
  appending proxy can't be spoofed. Handles IPv4 and IPv6 (incl. bracketed forms).
- `trusted_proxies` — CIDR ranges a forwarded header is honored from (the direct
  `REMOTE_ADDR` must fall inside one).
- `trust_any_forwarded` — let an empty `trusted_proxies` still trust forwarded headers
  from *any* peer (insecure opt-in; default false).
- `allow_client_ip` — allow clients to specify their IP (`?ip` / `?ipv4` / `?ipv6`).
- `reject_private_ips` — drop RFC 1918 / reserved addresses from the swarm.

**Public index**
- `public_index`, `index_show_meta`, `announce_url` (first tracker in index
  magnet links).
- `public_favicon`, `public_mark`, `public_wordmark` — the public pages'
  branding (index, stats, magnet); empty = Phoenix's own. The admin and login
  pages keep Phoenix's branding. Image URLs must be same-origin: the public CSP
  is `img-src 'self' data:`.

**API** (see [http-api.md](http-api.md))
- `api_keys` — `'user' => sha256-hash` pairs, written by the admin API Keys page; `'*'` user is the admin. Empty disables.
- `api_allow_delete` — allow deletion via the API (admin always can).
- `torrent_upload_max` — max `.torrent` upload size for server-side parsing.

**Admin / 2FA** (see [http-api.md](http-api.md))
- `admin_password` (bcrypt; empty = the set-password gate, or no auth with `admin_auth_optional`), `admin_login_delay` /
  `admin_login_delay_max`, `admin_totp_secret`, `admin_peers_rows`,
  `admin_torrents_rows`, `admin_bandwidth_rows`.

**Stats / geo** (see [stats-hooks.md](stats-hooks.md))
- `stats_enabled`, `stats_events`, `stats_geo`, `stats_geo_database`.

**Database**
- `db_host`/`db_user`/`db_pass`/`db_name`/`db_prefix`, `db_persist` (the `p:`
  gotcha — see [database.md](database.md)), `db_reset`.

**Logging / backups**
- `debug` (NEVER in production — `display_errors` corrupts bencode; errors are
  always logged regardless), `error_log`, `backup_dir`.
- `report_errors` — fire the `error` hook for server-side failures and uncaught
  exceptions/fatals. Off by default; required for any external monitor.
- `sentry_dsn` — empty (the default) leaves the shipped `phoenix.init.php` /
  `phoenix.error.php` hooks inert. Set it, with `report_errors` on and
  `sentry/sentry` installed, to report. Keep the DSN in `phoenix.custom.php`.
  `sentry_environment`, `sentry_traces_sample_rate` (announce is the hot path —
  1.0 traces every announce), `sentry_profiles_sample_rate` (needs ext-excimer,
  inert without it) and `sentry_enable_logs` tune it.
