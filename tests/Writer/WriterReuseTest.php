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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Writer\CsvWriter;
use Sonata\Exporter\Writer\GsaFeedWriter;
use Sonata\Exporter\Writer\JsonWriter;
use Sonata\Exporter\Writer\SitemapWriter;
use Sonata\Exporter\Writer\WriterInterface;
use Sonata\Exporter\Writer\XlsWriter;
use Sonata\Exporter\Writer\XlsxWriter;
use Sonata\Exporter\Writer\XmlExcelWriter;
use Sonata\Exporter\Writer\XmlWriter;

/**
 * A writer is often a shared service, so the same instance is used for several exports.
 */
final class WriterReuseTest extends TestCase
{
    /**
     * @var non-empty-string
     */
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/sonata_exporter_reuse_'.bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        $files = glob($this->folder.'/*');
        if (false !== $files) {
            foreach ($files as $file) {
                unlink($file);
            }
        }

        rmdir($this->folder);
    }

    #[DataProvider('provideWriterProducesTheSameOutputWhenItIsReusedCases')]
    public function testWriterProducesTheSameOutputWhenItIsReused(string $writerName): void
    {
        $rows = [
            ['id' => '1', 'name' => 'foo'],
            ['id' => '2', 'name' => 'bar'],
        ];
        $outputFile = $this->folder.'/export';

        $writer = match ($writerName) {
            'csv' => new CsvWriter($outputFile),
            'json' => new JsonWriter($outputFile),
            'xls' => new XlsWriter($outputFile),
            'xml' => new XmlWriter($outputFile),
            'xml excel' => new XmlExcelWriter($outputFile),
            'sitemap' => new SitemapWriter($this->folder, '', [], false),
            'gsa feed' => new GsaFeedWriter(new \SplFileInfo($this->folder), 'https://gsa.example.com/gsafeed.dtd', 'sonata', 'full'),
            default => throw new \LogicException(\sprintf('Unknown writer "%s".', $writerName)),
        };

        if ($writer instanceof SitemapWriter) {
            $rows = [['url' => 'https://sonata-project.org/', 'lastmod' => '2026-01-01']];
            $outputFile = $this->folder.'/sitemap_00001.xml';
        } elseif ($writer instanceof GsaFeedWriter) {
            $rows = [['url' => 'https://sonata-project.org/', 'mime_type' => 'text/html', 'action' => 'add']];
            $outputFile = $this->folder.'/feed_00001.xml';
        }

        $first = $this->export($writer, $rows, $outputFile);
        $second = $this->export($writer, $rows, $outputFile);

        static::assertNotSame('', $first);
        static::assertSame($first, $second);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideWriterProducesTheSameOutputWhenItIsReusedCases(): iterable
    {
        yield ['csv'];
        yield ['json'];
        yield ['xls'];
        yield ['xml'];
        yield ['xml excel'];
        yield ['sitemap'];
        yield ['gsa feed'];
    }

    public function testXlsxWriterProducesTheSameCellsWhenItIsReused(): void
    {
        $file = $this->folder.'/export.xlsx';
        $writer = new XlsxWriter($file);
        $rows = [
            ['id' => 1, 'name' => 'foo'],
            ['id' => 2, 'name' => 'bar'],
        ];

        $this->export($writer, $rows, $file);
        $first = IOFactory::load($file)->getActiveSheet()->toArray(null, true, false);

        $this->export($writer, $rows, $file);
        $second = IOFactory::load($file)->getActiveSheet()->toArray(null, true, false);

        static::assertSame([['id', 'name'], [1, 'foo'], [2, 'bar']], $first);
        static::assertSame($first, $second);
    }

    /**
     * @param array<array<mixed>> $rows
     */
    private function export(WriterInterface $writer, array $rows, string $outputFile): string
    {
        $writer->open();
        foreach ($rows as $row) {
            $writer->write($row);
        }
        $writer->close();

        $content = file_get_contents($outputFile);
        static::assertIsString($content);

        return $content;
    }
}
