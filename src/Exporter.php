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

namespace Sonata\Exporter;

use Sonata\Exporter\Writer\TypedWriterInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @author Grégoire Paris <postmaster@greg0ire.fr>
 */
final class Exporter implements ExporterInterface
{
    /**
     * @var array<TypedWriterInterface>
     */
    private array $writers;

    /**
     * @param array<TypedWriterInterface> $writers the allowed writers, the keys are ignored:
     *                                             the format comes from TypedWriterInterface::getFormat()
     */
    public function __construct(array $writers = [])
    {
        $this->writers = [];

        foreach ($writers as $writer) {
            $this->addWriter($writer);
        }
    }

    /**
     * @param \Iterator<array<mixed>> $source
     *
     * @throws \RuntimeException
     */
    public function getResponse(string $format, string $filename, \Iterator $source): StreamedResponse
    {
        if (!\array_key_exists($format, $this->writers)) {
            throw new \RuntimeException(\sprintf(
                'Invalid "%s" format, supported formats are : "%s"',
                $format,
                implode(', ', array_keys($this->writers))
            ));
        }
        $writer = $this->writers[$format];

        $callback = static function () use ($source, $writer): void {
            $handler = Handler::create($source, $writer);
            $handler->export();
        };

        $headers = [
            'Content-Disposition' => self::contentDisposition($filename),
        ];

        $headers['Content-Type'] = $writer->getDefaultMimeType();

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * Returns a simple array of export formats.
     *
     * @return string[] writer formats as returned by the TypedWriterInterface::getFormat() method
     */
    public function getAvailableFormats(): array
    {
        return array_keys($this->writers);
    }

    /**
     * The main benefit of this method is the type hinting.
     * A writer replaces a previously added writer of the same format.
     *
     * @param TypedWriterInterface $writer a possible writer for exporting data
     */
    public function addWriter(TypedWriterInterface $writer): void
    {
        $this->writers[$writer->getFormat()] = $writer;
    }

    /**
     * Keeps the simple header for ASCII file names and adds an UTF-8 file name (RFC 6266)
     * for names with other characters, quotes or percent signs.
     */
    private static function contentDisposition(string $filename): string
    {
        // a file name can not contain a path
        $filename = str_replace(['/', '\\'], '_', $filename);
        $fallback = preg_replace('/[^\x20-\x7e]|["%]/', '_', $filename) ?? '';

        if ($fallback === $filename) {
            return \sprintf('attachment; filename="%s"', $filename);
        }

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename, $fallback);
    }
}
