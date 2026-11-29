<?php

declare(strict_types=1);

namespace Phoenix\Tests;

class TorrentRegisterTest extends PhoenixTestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once __DIR__.'/../../src/model/torrent.register.php';
    }

    protected function tearDown(): void
    {
        mysqli_query(
            self::$connection,
            'DELETE FROM `'.self::$settings['db_prefix'].'torrents` WHERE `info_hash` LIKE \'__TEST_%\';',
        );
    }

    /** @return array<string, string|null>|false */
    private function fetchRow(string $info_hash): array|false
    {
        $result = mysqli_query(
            self::$connection,
            'SELECT `user`, `name`, `size`, `listed`, `downloads` '.
            'FROM `'.self::$settings['db_prefix'].'torrents` '.
            'WHERE `info_hash` = \''.$info_hash.'\';',
        );

        return $result ? (mysqli_fetch_assoc($result) ?: false) : false;
    }

    public function testRegistersAnUnlistedOwnerlessRow(): void
    {
        $this->assertTrue(\torrent_register(self::$connection, self::$settings, '__TEST_REG_1__'));

        $row = $this->fetchRow('__TEST_REG_1__');
        $this->assertNotFalse($row);
        $this->assertNull($row['user']);
        $this->assertNull($row['name']);
        $this->assertNull($row['size']);
        $this->assertSame('0', $row['listed']);
        $this->assertSame('0', $row['downloads']);
    }

    public function testLeavesAnExistingRowUntouched(): void
    {
        mysqli_query(
            self::$connection,
            'INSERT INTO `'.self::$settings['db_prefix'].'torrents` '.
            '(`user`, `name`, `info_hash`, `size`, `listed`, `downloads`) '.
            'VALUES (\'alice\', \'Existing\', \'__TEST_REG_2__\', 1024, 1, 7);',
        );

        $this->assertTrue(\torrent_register(self::$connection, self::$settings, '__TEST_REG_2__'));

        $row = $this->fetchRow('__TEST_REG_2__');
        $this->assertNotFalse($row);
        $this->assertSame('alice', $row['user']);
        $this->assertSame('Existing', $row['name']);
        $this->assertSame('1024', $row['size']);
        $this->assertSame('1', $row['listed']);
        $this->assertSame('7', $row['downloads']);
    }
}
