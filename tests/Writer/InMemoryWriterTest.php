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
use Sonata\Exporter\Handler;
use Sonata\Exporter\Writer\InMemoryWriter;

final class InMemoryWriterTest extends TestCase
{
    public function testElementsAreAvailableAfterTheExport(): void
    {
        $writer = new InMemoryWriter();

        Handler::create(new \ArrayIterator([['id' => 1], ['id' => 2]]), $writer)->export();

        static::assertSame([['id' => 1], ['id' => 2]], $writer->getElements());
    }

    public function testOpenStartsANewExport(): void
    {
        $writer = new InMemoryWriter();

        Handler::create(new \ArrayIterator([['id' => 1]]), $writer)->export();
        Handler::create(new \ArrayIterator([['id' => 2]]), $writer)->export();

        static::assertSame([['id' => 2]], $writer->getElements());
    }
}
