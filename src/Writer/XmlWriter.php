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

namespace Sonata\Exporter\Writer;

use Sonata\Exporter\Exception\InvalidDataFormatException;
use Sonata\Exporter\Exception\RuntimeException;

/**
 * @author Thomas Rabaix <thomas.rabaix@sonata-project.org>
 */
final class XmlWriter implements TypedWriterInterface
{
    /**
     * @var resource|null
     *
     * @phpstan-var resource|null
     * @psalm-var resource|closed-resource|null
     */
    private $file;

    /**
     * @throws \RuntimeException
     */
    public function __construct(
        private string $filename,
        private string $mainElement = 'datas',
        private string $childElement = 'data',
    ) {
        if (is_file($filename)) {
            throw new \RuntimeException(\sprintf('The file %s already exist', $filename));
        }
    }

    public function getDefaultMimeType(): string
    {
        return 'text/xml';
    }

    public function getFormat(): string
    {
        return 'xml';
    }

    public function open(): void
    {
        $file = fopen($this->filename, 'w', false);
        if (false === $file) {
            throw new \Exception(\sprintf('Cannot open file %s.', $this->filename));
        }

        $this->file = $file;
        fwrite($this->file, \sprintf("<?xml version=\"1.0\" ?>\n<%s>\n", $this->mainElement));
    }

    public function close(): void
    {
        fwrite($this->getFile(), \sprintf('</%s>', $this->mainElement));
        fclose($this->getFile());
    }

    public function write(array $data): void
    {
        fwrite($this->getFile(), \sprintf("<%s>\n", $this->childElement));

        foreach ($data as $k => $v) {
            $this->generateNode(self::elementName((string) $k), $v);
        }

        fwrite($this->getFile(), \sprintf("</%s>\n", $this->childElement));
    }

    /**
     * @throws \RuntimeException
     */
    private function generateNode(string $name, mixed $value): void
    {
        if (\is_array($value)) {
            throw new RuntimeException('Not implemented');
        }
        if (\is_scalar($value) || null === $value) {
            // "]]>" would end the CDATA section, split it into two sections
            $value = str_replace(']]>', ']]]]><![CDATA[>', (string) $value);

            fwrite($this->getFile(), \sprintf("<%s><![CDATA[%s]]></%s>\n", $name, $value, $name));
        } else {
            throw new InvalidDataFormatException('Invalid data');
        }
    }

    /**
     * Turns a key of the data into a valid XML element name, e.g. "Created At" into "Created_At"
     * and 0 into "_0". Valid names, including names with non-ASCII letters, are not changed.
     */
    private static function elementName(string $key): string
    {
        $name = preg_replace('/[^\p{L}\p{N}_.-]/u', '_', $key) ?? '';

        if (1 !== preg_match('/^[\p{L}_]/u', $name)) {
            $name = '_'.$name;
        }

        return $name;
    }

    /**
     * @return resource
     */
    private function getFile()
    {
        if (!\is_resource($this->file)) {
            throw new \LogicException('You MUST open the file first');
        }

        return $this->file;
    }
}
