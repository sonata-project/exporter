<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\Exporter\Tests\Source;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Source\DoctrineDBALConnectionSourceIterator;

final class DoctrineDBALConnectionSourceIteratorTest extends TestCase
{
    protected function setUp(): void
    {
        if (!\extension_loaded('pdo_sqlite') || !class_exists(Driver\PDO\SQLite\Driver::class)) {
            static::markTestSkipped('The sqlite extension is not available.');
        }
    }

    public function testRewindWithEmptyQuery(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => ':memory:']);

        $iterator = new DoctrineDBALConnectionSourceIterator($connection, 'SELECT :param AS foo', ['param' => '1']);
        $iterator->rewind();

        static::assertSame([0 => ['foo' => '1']], iterator_to_array($iterator));
    }

    public function testKeysStartAtZeroForEveryIteration(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => ':memory:']);
        $connection->executeStatement('CREATE TABLE item (id INTEGER)');
        $connection->executeStatement('INSERT INTO item (id) VALUES (1), (2)');

        $iterator = new DoctrineDBALConnectionSourceIterator($connection, 'SELECT id FROM item ORDER BY id');

        $expected = [0 => ['id' => 1], 1 => ['id' => 2]];

        static::assertSame($expected, iterator_to_array($iterator));
        static::assertSame($expected, iterator_to_array($iterator));
    }
}
