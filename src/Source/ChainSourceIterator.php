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
 * @phpstan-implements \Iterator<array<mixed>>
 */
final class ChainSourceIterator implements \Iterator
{
    /**
     * @var \ArrayIterator<array-key, \Iterator<array<mixed>>>
     */
    private \ArrayIterator $sources;

    /**
     * @param array<\Iterator<array<mixed>>> $sources
     */
    public function __construct(array $sources = [])
    {
        $this->sources = new \ArrayIterator();

        foreach ($sources as $source) {
            $this->addSource($source);
        }
    }

    /**
     * @param \Iterator<array<mixed>> $source
     */
    public function addSource(\Iterator $source): void
    {
        $this->sources->append($source);
    }

    /**
     * @return array<mixed>
     */
    public function current(): array
    {
        $current = $this->sources->current();
        \assert(null !== $current);

        return $current->current();
    }

    public function next(): void
    {
        if ($this->sources->valid()) {
            $current = $this->sources->current();
            \assert(null !== $current);
            $current->next();
        }
    }

    public function key(): mixed
    {
        $current = $this->sources->current();
        \assert(null !== $current);

        return $current->key();
    }

    public function valid(): bool
    {
        if (!$this->sources->valid()) {
            return false;
        }

        $current = $this->sources->current();
        \assert(null !== $current);
        while (!$current->valid()) {
            $this->sources->next();

            if (!$this->sources->valid()) {
                return false;
            }

            $current = $this->sources->current();
            \assert(null !== $current);
            $current->rewind();
        }

        return true;
    }

    public function rewind(): void
    {
        // start again with the first source
        $this->sources->rewind();

        if ($this->sources->valid()) {
            $current = $this->sources->current();
            \assert(null !== $current);
            $current->rewind();
        }
    }
}
