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

namespace Sonata\Exporter\Tests\Source;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Sonata\Exporter\Source\DoctrineORMQuerySourceIterator;
use Sonata\Exporter\Tests\Source\Fixtures\Entity;

final class DoctrineORMQuerySourceIteratorTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        if (!\extension_loaded('pdo_sqlite') || !class_exists(Driver\PDO\SQLite\Driver::class)) {
            static::markTestSkipped('The sqlite extension is not available.');
        }

        /* @phpstan-ignore function.alreadyNarrowedType */
        if (method_exists(ORMSetup::class, 'createAttributeMetadataConfig')) {
            $config = ORMSetup::createAttributeMetadataConfig([], true);
            if (\PHP_VERSION_ID >= 80400) {
                $config->enableNativeLazyObjects(true);
            } else {
                $config->setProxyDir(sys_get_temp_dir());
                $config->setProxyNamespace('Sonata');
            }
        } else {
            $config = ORMSetup::createAttributeMetadataConfiguration([], true);
        }

        $this->em = new EntityManager(
            $this->createConnection(),
            $config,
        );

        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema([
            $this->em->getClassMetadata(Entity::class),
        ]);

        $entityA = new Entity();
        $entityB = new Entity();
        $entityC = new Entity();

        $this->em->persist($entityA);
        $this->em->persist($entityB);
        $this->em->persist($entityC);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (\extension_loaded('pdo_sqlite') && class_exists(Driver\PDO\SQLite\Driver::class)) {
            $this->em
                ->createQuery('DELETE FROM '.Entity::class)
                ->execute();
        }
    }

    public function testEntityManagerClear(): void
    {
        $query = $this->em
            ->getRepository(Entity::class)
            ->createQueryBuilder('e')
            ->getQuery();

        $batchSize = 2;
        $iterator = new DoctrineORMQuerySourceIterator($query, ['id'], 'r', $batchSize);

        // start with an empty unit of work, setUp() left the created objects in it
        $this->em->clear();

        foreach ($iterator as $i => $item) {
            static::assertSame($i > 0 && 0 === $i % $batchSize ? 0 : $i + 1, $this->em->getUnitOfWork()->size());
        }
    }

    public function testSmallExportDoesNotClearTheEntityManager(): void
    {
        $managed = $this->em->find(Entity::class, 1);
        static::assertNotNull($managed);
        $pending = new Entity();
        $this->em->persist($pending);

        $query = $this->em->createQuery('SELECT e FROM '.Entity::class.' e');
        iterator_to_array(new DoctrineORMQuerySourceIterator($query, ['id']));

        static::assertTrue($this->em->contains($managed));
        static::assertTrue($this->em->getUnitOfWork()->isScheduledForInsert($pending));
    }

    public function testNullBatchSizeNeverClearsTheEntityManager(): void
    {
        $managed = $this->em->find(Entity::class, 1);
        static::assertNotNull($managed);

        $query = $this->em->createQuery('SELECT e FROM '.Entity::class.' e');
        iterator_to_array(new DoctrineORMQuerySourceIterator($query, ['id'], 'r', null));

        static::assertTrue($this->em->contains($managed));
    }

    public function testInvalidBatchSize(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DoctrineORMQuerySourceIterator($this->em->createQuery('SELECT e FROM '.Entity::class.' e'), ['id'], 'r', 0);
    }

    private function createConnection(): Connection
    {
        // @phpstan-ignore-next-line method.internalClass
        return new Connection([], new Driver\PDO\SQLite\Driver());
    }
}
