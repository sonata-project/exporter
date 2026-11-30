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

use Doctrine\ODM\MongoDB\Query\Query;

final class DoctrineODMQuerySourceIterator extends AbstractPropertySourceIterator
{
    private Query $query;

    /**
     * @param array<string> $fields    Fields to export
     * @param int|null      $batchSize The document manager is cleared after every $batchSize rows to free memory.
     *                                 This detaches all managed objects, also the ones of your application,
     *                                 and discards changes that are not flushed yet. Pass null to never clear it.
     */
    public function __construct(
        Query $query,
        array $fields,
        string $dateTimeFormat = \DateTimeInterface::ATOM,
        private ?int $batchSize = 100,
        bool $useBackedEnumValue = true,
    ) {
        $this->query = clone $query;

        if (null !== $batchSize && $batchSize < 1) {
            throw new \InvalidArgumentException(\sprintf('The batch size must be a positive integer or null, %d given.', $batchSize));
        }

        parent::__construct($fields, $dateTimeFormat, $useBackedEnumValue);
    }

    /**
     * @return array<string, mixed>
     */
    public function current(): array
    {
        $current = $this->getIterator()->current();

        $data = $this->getCurrentData($current);

        // Not on the first row, so a small export does not touch the document manager at all
        $key = $this->getIterator()->key();
        if (null !== $this->batchSize && \is_int($key) && $key > 0 && 0 === $key % $this->batchSize) {
            $this->query->getDocumentManager()->clear();
        }

        return $data;
    }

    public function rewind(): void
    {
        $this->iterator ??= $this->query->getIterator();

        $this->iterator->rewind();
    }
}
