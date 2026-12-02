<?php

declare(strict_types=1);

////	torrent_register
// Registers an info_hash with no name, size or owner, unlisted, as
// torrent_increment_downloads() does. An existing row is left untouched. Returns
// false on a DB error, reported when report_errors is on; the announce carries
// on regardless and its next announce retries.

/** @param PhoenixSettings $settings */
function torrent_register(mysqli $connection, array $settings, string $info_hash): bool
{
    try {
        $result = mysqli_execute_query(
            $connection,
            'INSERT INTO `'.$settings['db_prefix'].'torrents` '.
            '(`info_hash`) VALUES (?) '.
            'ON DUPLICATE KEY UPDATE `info_hash` = `info_hash`;',
            [$info_hash],
        );
    } catch (mysqli_sql_exception $e) {
        if ($settings['report_errors']) {
            require_once __DIR__.'/../functions/phoenix.hook.event.php';
            phoenix_hook_event('error', ['throwable' => $e, 'source' => 'torrent_register']);
        }

        return false;
    }

    return $result !== false;
}
