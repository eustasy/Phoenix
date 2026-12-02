<?php

declare(strict_types=1);

namespace Phoenix\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../src/functions/peer.can.register.php';

class PeerCanRegisterTest extends TestCase
{
    /**
     * Only the keys peer_can_register() and peer_address_candidates() read.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function settings(array $overrides = []): array
    {
        return array_merge([
            'register_ips' => ['198.51.100.7', '203.0.113.0/24', '2001:db8::/32'],
            'allow_client_ip' => true,
            'forwarded_headers' => [],
            'trusted_proxies' => [],
            'trust_any_forwarded' => false,
        ], $overrides);
    }

    public function testListedAddress(): void
    {
        $this->assertTrue(\peer_can_register($this->settings(), ['REMOTE_ADDR' => '198.51.100.7']));
    }

    public function testAddressInsideListedRange(): void
    {
        $this->assertTrue(\peer_can_register($this->settings(), ['REMOTE_ADDR' => '203.0.113.200']));
        $this->assertTrue(\peer_can_register($this->settings(), ['REMOTE_ADDR' => '2001:db8::42']));
    }

    public function testUnlistedAddress(): void
    {
        $this->assertFalse(\peer_can_register($this->settings(), ['REMOTE_ADDR' => '192.0.2.1']));
        $this->assertFalse(\peer_can_register($this->settings(), ['REMOTE_ADDR' => '2001:db9::1']));
    }

    public function testEmptyListRegistersNothing(): void
    {
        $this->assertFalse(\peer_can_register($this->settings(['register_ips' => []]), ['REMOTE_ADDR' => '198.51.100.7']));
    }

    public function testNoAddressRegistersNothing(): void
    {
        $this->assertFalse(\peer_can_register($this->settings(), []));
    }

    public function testPrivateConnectionAddressCanBeListed(): void
    {
        // Checked before reject_private_ips filtering, so a LAN seedbox counts.
        $settings = $this->settings(['register_ips' => ['10.0.0.0/8']]);
        $this->assertTrue(\peer_can_register($settings, ['REMOTE_ADDR' => '10.1.2.3']));
    }

    public function testForwardedAddressHonouredFromTrustedProxy(): void
    {
        $settings = $this->settings([
            'forwarded_headers' => ['x-forwarded-for'],
            'trusted_proxies' => ['10.0.0.0/8'],
        ]);
        $server = ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7'];

        $this->assertTrue(\peer_can_register($settings, $server));
    }

    public function testForwardedAddressIgnoredFromUntrustedProxy(): void
    {
        // The header names a listed address, but the connection isn't from a
        // trusted proxy, so only REMOTE_ADDR counts.
        $settings = $this->settings([
            'forwarded_headers' => ['x-forwarded-for'],
            'trusted_proxies' => ['10.0.0.0/8'],
        ]);
        $server = ['REMOTE_ADDR' => '192.0.2.1', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7'];

        $this->assertFalse(\peer_can_register($settings, $server));
    }

    public function testTrustedProxyAddressDoesNotRegisterForItsClients(): void
    {
        // Behind a trusted proxy the client is the forwarded address, not the
        // proxy — listing the proxy must not let every client through it register.
        $settings = $this->settings([
            'register_ips' => ['10.0.0.5'],
            'forwarded_headers' => ['x-forwarded-for'],
            'trusted_proxies' => ['10.0.0.0/8'],
        ]);
        $server = ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '192.0.2.1'];

        $this->assertFalse(\peer_can_register($settings, $server));
    }
}
