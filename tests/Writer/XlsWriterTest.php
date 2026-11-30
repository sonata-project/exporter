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
use Sonata\Exporter\Writer\XlsWriter;

final class XlsWriterTest extends TestCase
{
    private string $filename;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filename = 'foobar.xls';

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

    public function testValidDataFormat(): void
    {
        $writer = new XlsWriter($this->filename, false);
        $writer->open();

        $writer->write(['firstname' => 'john "2', 'lastname' => 'doe', 'age' => '1']);
        $writer->close();

        $expected = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><meta name=ProgId content=Excel.Sheet><meta name=Generator content="https://github.com/sonata-project/exporter"></head><body><table><tr><td>john "2</td><td>doe</td><td>1</td></tr></table></body></html>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertSame($expected, trim($content));
    }

    public function testWithHeaders(): void
    {
        $writer = new XlsWriter($this->filename);
        $writer->open();

        $writer->write(['firtname' => 'john "2', 'surname' => 'doe', 'year' => '1']);
        $writer->close();

        $expected = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><meta name=ProgId content=Excel.Sheet><meta name=Generator content="https://github.com/sonata-project/exporter"></head><body><table><tr><th>firtname</th><th>surname</th><th>year</th></tr><tr><td>john "2</td><td>doe</td><td>1</td></tr></table></body></html>';

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertSame($expected, trim($content));
    }

    public function testSpecialCharactersAreEscaped(): void
    {
        $writer = new XlsWriter($this->filename);
        $writer->open();

        $writer->write(['name' => 'Fish & Chips', 'a<b' => '<b>bold</b>']);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString('<tr><th>name</th><th>a&lt;b</th></tr>', $content);
        static::assertStringContainsString('<tr><td>Fish &amp; Chips</td><td>&lt;b&gt;bold&lt;/b&gt;</td></tr>', $content);
    }

    public function testScalarValues(): void
    {
        $writer = new XlsWriter($this->filename, false);
        $writer->open();

        $writer->write(['int' => 1, 'float' => 1.5, 'true' => true, 'false' => false, 'null' => null]);
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);
        static::assertStringContainsString('<tr><td>1</td><td>1.5</td><td>1</td><td></td><td></td></tr>', $content);
    }
}
