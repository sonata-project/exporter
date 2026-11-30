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

use Sonata\Exporter\Exception\SonataExporterException;

/**
 * A writer can be used for several exports, one after the other: open() starts a new
 * export and resets the state of the previous one, close() finishes it.
 */
interface WriterInterface
{
    /**
     * @throws SonataExporterException
     */
    public function open(): void;

    /**
     * @param mixed[] $data
     *
     * @throws SonataExporterException
     */
    public function write(array $data): void;

    public function close(): void;
}
