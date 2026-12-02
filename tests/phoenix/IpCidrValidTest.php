<?php

declare(strict_types=1);

namespace Phoenix\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../src/functions/ip.cidr.valid.php';

class IpCidrValidTest extends TestCase
{
    public function testBareAddresses(): void
    {
        $this->assertTrue(\ip_cidr_valid('198.51.100.7'));
        $this->assertTrue(\ip_cidr_valid('2001:db8::1'));
    }

    public function testRanges(): void
    {
        $this->assertTrue(\ip_cidr_valid('203.0.113.0/24'));
        $this->assertTrue(\ip_cidr_valid('0.0.0.0/0'));
        $this->assertTrue(\ip_cidr_valid('10.0.0.1/32'));
        $this->assertTrue(\ip_cidr_valid('2001:db8::/32'));
        $this->assertTrue(\ip_cidr_valid('::/0'));
        $this->assertTrue(\ip_cidr_valid('2001:db8::1/128'));
    }

    public function testPrefixLongerThanTheFamily(): void
    {
        $this->assertFalse(\ip_cidr_valid('203.0.113.0/33'));
        $this->assertFalse(\ip_cidr_valid('2001:db8::/129'));
    }

    public function testMalformed(): void
    {
        $this->assertFalse(\ip_cidr_valid(''));
        $this->assertFalse(\ip_cidr_valid('seedbox.example'));
        $this->assertFalse(\ip_cidr_valid('203.0.113.0/'));
        $this->assertFalse(\ip_cidr_valid('203.0.113.0/-1'));
        $this->assertFalse(\ip_cidr_valid('203.0.113.0/24/8'));
        $this->assertFalse(\ip_cidr_valid('203.0.113.256'));
        $this->assertFalse(\ip_cidr_valid(' 198.51.100.7'));
    }
}
