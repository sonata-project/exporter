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

namespace Sonata\Exporter\Tests\Writer;

use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Exception\InvalidDataFormatException;
use Sonata\Exporter\Writer\ColumnMapper;

final class ColumnMapperTest extends TestCase
{
    public function testRowsAreMappedToTheColumnsOfTheFirstRow(): void
    {
        $mapper = new ColumnMapper();

        static::assertSame(['name' => 'alice', 'email' => 'a@x'], $mapper->map(['name' => 'alice', 'email' => 'a@x']));
        static::assertSame(['name' => 'bob', 'email' => 'b@x'], $mapper->map(['email' => 'b@x', 'name' => 'bob']));
        static::assertSame(['name' => 'carol', 'email' => null], $mapper->map(['name' => 'carol']));
        static::assertSame(['name' => 'dave', 'email' => ''], $mapper->map(['name' => 'dave'], ''));
    }

    public function testRowWithAnUnknownKeyIsRejected(): void
    {
        $mapper = new ColumnMapper();
        $mapper->map(['name' => 'alice']);

        $this->expectException(InvalidDataFormatException::class);
        $this->expectExceptionMessage('The row has the keys "email" which the first row does not have.');

        $mapper->map(['name' => 'bob', 'email' => 'b@x']);
    }

    public function testResetStartsWithNewColumns(): void
    {
        $mapper = new ColumnMapper();
        $mapper->map(['name' => 'alice']);
        $mapper->reset();

        static::assertSame(['id' => 1], $mapper->map(['id' => 1]));
    }
}
