<?php

declare(strict_types=1);

////	admin_settings_save_action
// Handles the Settings page form (process=settings): the boolean flags (an
// unchecked box sends nothing, so isset() is the on/off signal) and the
// register_ips list, one entry per line. Persists them via config_write, which
// preserves every other custom setting. Returns the message for the panel and
// the values written, or null when nothing was: one malformed register_ips
// line refuses the whole save. The caller has already verified the CSRF token
// and that the config is writable.

/** @return array{0: string, 1: array{open_tracker: bool, public_index: bool, full_scrape: bool, stats_enabled: bool, stats_geo: bool, db_reset: bool, register_ips?: array<int, string>}|null} */
function admin_settings_save_action(string $config_path): array
{
    require_once __DIR__.'/../functions/config.write.php';
    require_once __DIR__.'/../functions/ip.cidr.valid.php';

    $values = [
        'open_tracker' => isset($_POST['open_tracker']),
        'public_index' => isset($_POST['public_index']),
        'full_scrape' => isset($_POST['full_scrape']),
        'stats_enabled' => isset($_POST['stats_enabled']),
        'stats_geo' => isset($_POST['stats_geo']),
        'db_reset' => isset($_POST['db_reset']),
    ];

    if (isset($_POST['register_ips']) && is_string($_POST['register_ips'])) {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $_POST['register_ips']) ?: []),
            static fn (string $line): bool => $line !== '',
        ));
        $invalid = array_values(array_filter($lines, static fn (string $line): bool => ! ip_cidr_valid($line)));
        if ($invalid !== []) {
            return ['Not saved: not an IP address or CIDR range: '.implode(', ', $invalid).'.', null];
        }
        $values['register_ips'] = $lines;
    }

    if (! config_write($config_path, $values)) {
        return ['Could not write the configuration file.', null];
    }

    return ['Settings saved.', $values];
}
