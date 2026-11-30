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

/**
 * Keeps the values of every row in the columns of the first row, for the writers
 * that write the values of a row by position.
 *
 * @internal
 */
final class ColumnMapper
{
    /**
     * @var list<array-key>|null
     */
    private ?array $columns = null;

    /**
     * Starts a new export, the next row defines the columns.
     */
    public function reset(): void
    {
        $this->columns = null;
    }

    /**
     * @param array<mixed> $row
     *
     * @throws InvalidDataFormatException if the row has a key the first row does not have
     *
     * @return array<mixed> the values of the row in the order of the columns
     */
    public function map(array $row, mixed $missingValue = null): array
    {
        if (null === $this->columns) {
            $this->columns = array_keys($row);

            return $row;
        }

        $mapped = [];
        foreach ($this->columns as $column) {
            $mapped[$column] = \array_key_exists($column, $row) ? $row[$column] : $missingValue;
            unset($row[$column]);
        }

        if ([] !== $row) {
            throw new InvalidDataFormatException(\sprintf(
                'The row has the keys "%s" which the first row does not have. All rows of an export must have the same keys.',
                implode('", "', array_keys($row))
            ));
        }

        return $mapped;
    }
}
