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
use Sonata\Exporter\Writer\GsaFeedWriter;

/**
 * Tests the GSA feed writer class.
 *
 * @author Rémi Marseille <marseille@ekino.com>
 */
final class GsaFeedWriterTest extends TestCase
{
    private \SplFileInfo $folder;

    private string $dtd;

    private string $datasource;

    private string $feedtype;

    /**
     * Creates the folder useful to this test.
     */
    protected function setUp(): void
    {
        $path = sys_get_temp_dir().\DIRECTORY_SEPARATOR.'sonata_exporter_test';
        $this->folder = new \SplFileInfo($path);

        $this->tearDown();

        mkdir($path);

        $this->dtd = 'http://gsa.example.com/gsafeed.dtd';
        $this->datasource = 'default_collection';
        $this->feedtype = 'metadata-and-url';
    }

    /**
     * Deletes the generated XML and the created folder.
     */
    protected function tearDown(): void
    {
        if (false !== $this->folder->getRealPath()) {
            foreach ($this->getFiles() as $file) {
                unlink($file);
            }

            rmdir($this->folder->getRealPath());
        }
    }

    public function testNonExistentFolder(): void
    {
        $this->expectException(\RuntimeException::class);

        $writer = new GsaFeedWriter(new \SplFileInfo('foo'), $this->dtd, $this->datasource, $this->feedtype);
        $writer->open();
    }

    /**
     * Tests a simple write case.
     */
    public function testSimpleWrite(): void
    {
        $writer = new GsaFeedWriter($this->folder, $this->dtd, $this->datasource, $this->feedtype);
        $writer->open();
        $writer->write([
            'url' => 'https://sonata-project.org/about',
            'mime_type' => 'text/html',
            'action' => 'add',
        ]);
        $writer->write([
            'url' => 'https://sonata-project.org/bundles/',
            'mime_type' => 'text/html',
            'action' => 'delete',
        ]);
        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(1, $generatedFiles);
        static::assertSame($this->folder->getRealPath().'/feed_00001.xml', $generatedFiles[0]);

        $generatedFile = file_get_contents($generatedFiles[0]);
        static::assertIsString($generatedFile);

        // this will throw an exception if the xml is invalid
        new \SimpleXMLElement($generatedFile, \LIBXML_PARSEHUGE);

        $expected = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <!DOCTYPE gsafeed PUBLIC "-//Google//DTD GSA Feeds//EN" "$this->dtd">
            <gsafeed>
                <header>
                    <datasource>$this->datasource</datasource>
                    <feedtype>$this->feedtype</feedtype>
                </header>

                <group>
                    <record url="https://sonata-project.org/about" mimetype="text/html" action="add"/>
                    <record url="https://sonata-project.org/bundles/" mimetype="text/html" action="delete"/>
                </group>
            </gsafeed>
            XML;

        static::assertSame(trim($expected), $generatedFile);
    }

    /**
     * Tests the writer limit.
     */
    public function testLimitSize(): void
    {
        $writer = new GsaFeedWriter($this->folder, $this->dtd, $this->datasource, $this->feedtype);
        $writer->open();

        for ($i = 0; $i <= GsaFeedWriter::LIMIT_SIZE / 8196; ++$i) {
            $writer->write([
                'url' => str_repeat('x', 8196),
                'mime_type' => 'text/html',
                'action' => 'add',
            ]);
        }

        $writer->close();

        $generatedFiles = $this->getFiles();

        static::assertCount(2, $generatedFiles);

        $generatedFile1 = file_get_contents($generatedFiles[0]);
        static::assertIsString($generatedFile1);
        $generatedFile2 = file_get_contents($generatedFiles[1]);
        static::assertIsString($generatedFile2);

        // this will throw an exception if the xml is invalid
        new \SimpleXMLElement($generatedFile1, \LIBXML_PARSEHUGE);
        new \SimpleXMLElement($generatedFile2, \LIBXML_PARSEHUGE);

        $info = stat($generatedFiles[0]);
        static::assertNotFalse($info);

        static::assertLessThan(GsaFeedWriter::LIMIT_SIZE, $info['size']);
    }

    public function testValuesAreEscaped(): void
    {
        $writer = new GsaFeedWriter($this->folder, $this->dtd, 'news & blog', $this->feedtype);
        $writer->open();
        $writer->write([
            'url' => 'https://sonata-project.org/search?q=export&page=2',
            'mime_type' => 'text/html',
            'action' => 'add',
        ]);
        $writer->close();

        $generatedFile = file_get_contents($this->folder.'/feed_00001.xml');
        static::assertIsString($generatedFile);

        // this will throw an exception if the xml is invalid
        $xml = new \SimpleXMLElement($generatedFile);

        static::assertSame('news & blog', (string) $xml->header->datasource);
        static::assertSame('https://sonata-project.org/search?q=export&page=2', (string) $xml->group->record['url']);
    }

    /**
     * Gets an array of files of the main folder.
     *
     * @return string[]
     */
    public function getFiles(): array
    {
        $files = glob($this->folder->getRealPath().'/*.xml');
        static::assertNotFalse($files);

        sort($files);

        return $files;
    }
}
