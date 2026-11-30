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

namespace Sonata\Exporter\Tests\Bridge\Symfony;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Bridge\Symfony\DependencyInjection\SonataExporterExtension;
use Sonata\Exporter\Bridge\Symfony\SonataExporterBundle;
use Sonata\Exporter\ExporterInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Uses the compiled container of the bundle, the writers are shared services there.
 */
final class ExporterIntegrationTest extends TestCase
{
    #[DataProvider('provideExporterServiceCanBeUsedForSeveralExportsCases')]
    public function testExporterServiceCanBeUsedForSeveralExports(string $format): void
    {
        $exporter = $this->createContainer()->get('sonata.exporter.exporter');
        static::assertInstanceOf(ExporterInterface::class, $exporter);

        $first = $this->export($exporter, $format);
        $second = $this->export($exporter, $format);

        static::assertNotSame('', $first);
        static::assertSame($first, $second);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideExporterServiceCanBeUsedForSeveralExportsCases(): iterable
    {
        yield ['csv'];
        yield ['json'];
        yield ['xls'];
        yield ['xml'];
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new SonataExporterExtension());
        $container->loadFromExtension('sonata_exporter');
        (new SonataExporterBundle())->build($container);
        $container->compile();

        return $container;
    }

    private function export(ExporterInterface $exporter, string $format): string
    {
        $source = new \ArrayIterator([
            ['id' => 1, 'name' => 'foo'],
            ['id' => 2, 'name' => 'bar'],
        ]);

        ob_start();
        $exporter->getResponse($format, 'export.'.$format, $source)->sendContent();

        return (string) ob_get_clean();
    }
}
