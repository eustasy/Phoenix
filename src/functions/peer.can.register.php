<?php

declare(strict_types=1);

////	peer_can_register
// Whether the client's connection address falls inside one of
// $settings['register_ips']. The address is peer_address_candidates()'s top
// pick with an empty $get: a trusted proxy's forwarded address, or REMOTE_ADDR.
// Leaving out $get stops allow_client_ip's ?ip= from claiming a listed address.

/**
 * @param PhoenixSettings $settings
 * @param array<string, mixed> $server
 */
function peer_can_register(array $settings, array $server): bool
{
    require_once __DIR__.'/peer.address.candidates.php';
    require_once __DIR__.'/ip.in.cidr.php';

    $address = peer_address_candidates($settings, [], $server)[0] ?? null;
    if ($address === null) {
        return false;
    }

    foreach ($settings['register_ips'] as $cidr) {
        if (ip_in_cidr($address, $cidr)) {
            return true;
        }
    }

    return false;
}
