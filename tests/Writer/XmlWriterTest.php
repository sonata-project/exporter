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
use Sonata\Exporter\Writer\XmlWriter;

final class XmlWriterTest extends TestCase
{
    private string $filename;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filename = 'foobar.xml';

        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    protected function tearDown(): void
    {
        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    public function testArrayDataFormat(): void
    {
        $this->expectException(\RuntimeException::class);

        $writer = new XmlWriter($this->filename);
        $writer->open();

        $writer->write(['firstname' => 'john "2', 'lastname' => 'doe', 'id' => '1', 'tags' => ['foo', 'bar']]);
        $writer->close();
    }

    public function testInvalidDataFormat(): void
    {
        $writer = new XmlWriter($this->filename);
        $writer->open();

        $writer->write(['firstname' => 'john 1', 'lastname' => 'doe', 'id' => '1']);
        $writer->write(['firstname' => 'john 3', 'lastname' => 'doe', 'id' => '1']);
        $writer->close();

        $expected = <<<'XML'
            <?xml version="1.0" ?>
            <datas>
            <data>
            <firstname><![CDATA[john 1]]></firstname>
            <lastname><![CDATA[doe]]></lastname>
            <id><![CDATA[1]]></id>
            </data>
            <data>
            <firstname><![CDATA[john 3]]></firstname>
            <lastname><![CDATA[doe]]></lastname>
            <id><![CDATA[1]]></id>
            </data>
            </datas>
            XML;

        static::assertSame($expected, file_get_contents($this->filename));
    }

    public function testKeysAreTurnedIntoValidElementNames(): void
    {
        $writer = new XmlWriter($this->filename);
        $writer->open();
        $writer->write(['Created At' => '2026-01-01', 'prénom' => 'Zoé', '1st' => 'a', 0 => 'b', 'id' => '1']);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($content);

        static::assertSame([
            'Created_At' => '2026-01-01',
            'prénom' => 'Zoé',
            '_1st' => 'a',
            '_0' => 'b',
            'id' => '1',
        ], array_map(strval(...), iterator_to_array($xml->data->children(), true)));
    }

    public function testCdataEndInAValueIsKept(): void
    {
        $writer = new XmlWriter($this->filename);
        $writer->open();
        $writer->write(['code' => 'if (a[b[0]]>1) {}']);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($content);

        static::assertSame('if (a[b[0]]>1) {}', (string) $xml->data->code);
    }
}
