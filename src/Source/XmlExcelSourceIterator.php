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

namespace Sonata\Exporter\Source;

/**
 * Read data from a Xml Excel file.
 *
 * @author Vincent Touzet <vincent.touzet@gmail.com>
 */
final class XmlExcelSourceIterator extends AbstractXmlSourceIterator
{
    /**
     * Whether the parser is inside a <Data> element, only its content is a value.
     */
    private bool $inData = false;

    public function __construct(string $filename, bool $hasHeaders = true)
    {
        parent::__construct($filename, $hasHeaders);
    }

    public function tagStart(\XMLParser $parser, string $name, array $attributes = []): void
    {
        switch ($name) {
            case 'ss:Row':
            case 'Row':
                $this->bufferedRow['i_'.$this->currentRowIndex] = [];

                break;
            case 'ss:Cell':
            case 'Cell':
                // set empty values when opening Cell tag
                $this->bufferedRow['i_'.$this->currentRowIndex][$this->currentColumnIndex] = '';

                break;
            case 'ss:Data':
            case 'Data':
                $this->inData = true;

                break;
        }
    }

    public function tagEnd(\XMLParser $parser, string $name): void
    {
        switch ($name) {
            case 'ss:Row':
            case 'Row':
                $this->currentRowIndex++;
                $this->currentColumnIndex = 0;
                $this->currentRowEnded = true;

                break;
            case 'ss:Cell':
            case 'Cell':
                $this->currentColumnIndex++;

                break;
            case 'ss:Data':
            case 'Data':
                $this->inData = false;

                break;
        }
    }

    public function tagContent(\XMLParser $parser, string $data): void
    {
        // ignore the whitespace between the elements of an indented file
        if (!$this->inData || !isset($this->bufferedRow['i_'.$this->currentRowIndex][$this->currentColumnIndex])) {
            return;
        }

        $this->bufferedRow['i_'.$this->currentRowIndex][$this->currentColumnIndex] .= $data;
    }
}
