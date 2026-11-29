<?php

declare(strict_types=1);

////	ip_cidr_valid
// Whether $cidr is an address or CIDR range ip_in_cidr() can match: a bare
// IPv4/IPv6 address, or one with a "/prefix" no longer than its family allows.
// Surrounding whitespace makes it invalid; trimming is the caller's job.
function ip_cidr_valid(string $cidr): bool
{
    $parts = explode('/', $cidr);
    if (count($parts) > 2) {
        return false;
    }

    $address = $parts[0];
    if (filter_var($address, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    if (count($parts) === 1) {
        return true;
    }

    $prefix = $parts[1];
    if ($prefix === '' || ! ctype_digit($prefix)) {
        return false;
    }
    $max = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false ? 32 : 128;

    return (int) $prefix <= $max;
}
