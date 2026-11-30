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
 * Read data from a Xml file.
 *
 * @author Vincent Touzet <vincent.touzet@gmail.com>
 */
final class XmlSourceIterator extends AbstractXmlSourceIterator
{
    /**
     * Name of the element whose content is read at the moment.
     */
    private ?string $currentColumn = null;

    public function __construct(
        string $filename,
        private string $mainTag = 'datas',
        private string $dataTag = 'data',
    ) {
        parent::__construct($filename, false);
    }

    public function tagStart(\XMLParser $parser, string $name, array $attributes = []): void
    {
        switch ($name) {
            case $this->mainTag:
                break;
            case $this->dataTag:
                $this->bufferedRow['i_'.$this->currentRowIndex] = [];

                break;
            default:
                // the values are stored by element name, the order of the elements may differ between rows
                if (!\in_array($name, $this->columns, true)) {
                    $this->columns[] = $name;
                }
                $this->currentColumn = $name;
                // set empty values when opening Cell tag
                $this->bufferedRow['i_'.$this->currentRowIndex][$name] = '';

                break;
        }
    }

    public function tagEnd(\XMLParser $parser, string $name): void
    {
        switch ($name) {
            case $this->mainTag:
                break;
            case $this->dataTag:
                $this->currentRowIndex++;
                $this->currentColumnIndex = 0;
                $this->currentRowEnded = true;

                break;
            default:
                $this->currentColumn = null;

                break;
        }
    }

    public function tagContent(\XMLParser $parser, string $data): void
    {
        if (null !== $this->currentColumn && isset(
            $this->bufferedRow['i_'.$this->currentRowIndex],
            $this->bufferedRow['i_'.$this->currentRowIndex][$this->currentColumn]
        )) {
            $this->bufferedRow['i_'.$this->currentRowIndex][$this->currentColumn] .= $data;
        }
    }

    protected function prepareCurrentRow(): void
    {
        $this->currentRow = array_shift($this->bufferedRow);
        if (\is_array($this->currentRow)) {
            // same column order for every row: the order in which the elements appeared first
            $datas = [];
            foreach ($this->columns as $column) {
                if (\array_key_exists($column, $this->currentRow)) {
                    $datas[$column] = $this->currentRow[$column];
                }
            }
            $this->currentRow = $datas;
        }
    }
}
