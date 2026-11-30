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

use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Source\ArraySourceIterator;
use Sonata\Exporter\Source\ChainSourceIterator;

final class ChainSourceIteratorTest extends TestCase
{
    public function testIterator(): void
    {
        $source = static::createStub(\Iterator::class);

        $iterator = new ChainSourceIterator([$source]);

        static::assertSame([], iterator_to_array($iterator, false));
    }

    public function testEmptyIterator(): void
    {
        $iterator = new ChainSourceIterator([]);

        static::assertSame([], iterator_to_array($iterator, false));
    }

    public function testItCanBeIteratedAgain(): void
    {
        $iterator = new ChainSourceIterator([
            new ArraySourceIterator([['a' => 1], ['a' => 2]]),
            new ArraySourceIterator([['a' => 3]]),
        ]);

        $expected = [['a' => 1], ['a' => 2], ['a' => 3]];

        static::assertSame($expected, iterator_to_array($iterator, false));
        static::assertSame($expected, iterator_to_array($iterator, false));
    }
}
