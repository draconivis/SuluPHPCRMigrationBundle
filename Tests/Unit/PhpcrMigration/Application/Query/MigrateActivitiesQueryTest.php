<?php

declare(strict_types=1);

/*
 * This file is part of Sulu.
 *
 * (c) Sulu GmbH
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Sulu\Bundle\PhpcrMigrationBundle\Tests\Unit\PhpcrMigration\Application\Query;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Sulu\Bundle\PhpcrMigrationBundle\PhpcrMigration\Application\Query\MigrateActivitiesQuery;
use Sulu\Bundle\PhpcrMigrationBundle\PhpcrMigration\Application\Repository\EntityRepositoryInterface;

#[CoversClass(MigrateActivitiesQuery::class)]
final class MigrateActivitiesQueryTest extends TestCase
{
    use ProphecyTrait;

    public function testActivitiesAreSkippedWithoutTheActivityTable(): void
    {
        $connection = $this->prophesize(Connection::class);
        $repository = $this->prophesize(EntityRepositoryInterface::class);
        $repository->tableExists('ac_activities')->willReturn(false);

        $query = new MigrateActivitiesQuery($repository->reveal());
        $query->execute($connection->reveal());

        $connection->executeStatement(Argument::cetera())->shouldNotHaveBeenCalled();
    }
}
