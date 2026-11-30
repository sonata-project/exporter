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

use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Exception\InvalidDataFormatException;
use Sonata\Exporter\Writer\CsvWriter;
use Sonata\Exporter\Writer\WriterInterface;
use Sonata\Exporter\Writer\XlsWriter;
use Sonata\Exporter\Writer\XlsxWriter;
use Sonata\Exporter\Writer\XmlExcelWriter;

/**
 * The tabular writers write the values of a row by position, under the headers of the first row.
 */
final class TabularWriterColumnsTest extends TestCase
{
    private const ROWS = [
        ['name' => 'alice', 'email' => 'a@x'],
        ['email' => 'b@x', 'name' => 'bob'],
        ['name' => 'carol'],
    ];

    private string $filename;

    protected function setUp(): void
    {
        $this->filename = sys_get_temp_dir().'/sonata_exporter_columns_'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_file($this->filename)) {
            unlink($this->filename);
        }
    }

    public function testCsvWriter(): void
    {
        static::assertSame("name,email\nalice,a@x\nbob,b@x\ncarol,\n", $this->export(new CsvWriter($this->filename)));
    }

    public function testXlsWriter(): void
    {
        $content = $this->export(new XlsWriter($this->filename));

        static::assertStringContainsString('<tr><td>bob</td><td>b@x</td></tr><tr><td>carol</td><td></td></tr>', $content);
    }

    public function testXlsxWriter(): void
    {
        $this->export(new XlsxWriter($this->filename, true, false));

        static::assertSame(
            [['name', 'email'], ['alice', 'a@x'], ['bob', 'b@x'], ['carol', null]],
            IOFactory::load($this->filename)->getActiveSheet()->toArray(null, true, false)
        );
    }

    public function testXmlExcelWriter(): void
    {
        $content = $this->export(new XmlExcelWriter($this->filename));

        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">bob</Data></Cell><Cell><Data ss:Type="String">b@x</Data></Cell></Row>', $content);
        static::assertStringContainsString('<Row><Cell><Data ss:Type="String">carol</Data></Cell><Cell><Data ss:Type="String"></Data></Cell></Row>', $content);
    }

    public function testRowWithAnUnknownKeyIsRejected(): void
    {
        $writer = new CsvWriter($this->filename);
        $writer->open();
        $writer->write(['name' => 'alice']);

        $this->expectException(InvalidDataFormatException::class);

        $writer->write(['name' => 'bob', 'email' => 'b@x']);
    }

    private function export(WriterInterface $writer): string
    {
        $writer->open();
        foreach (self::ROWS as $row) {
            $writer->write($row);
        }
        $writer->close();

        $content = file_get_contents($this->filename);
        static::assertIsString($content);

        return $content;
    }
}
