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

namespace Sulu\Bundle\PhpcrMigrationBundle\PhpcrMigration\Application\Query;

use Doctrine\DBAL\Connection;
use Sulu\Bundle\PhpcrMigrationBundle\PhpcrMigration\Application\Repository\EntityRepositoryInterface;

/**
 * Renames the Sulu 2.6 security contexts of the activities like MigratePermissionContextsQuery renames the
 * permissions, because the activity list only shows activities whose security context matches a permission
 * of the user. Also renames the types of the publish, unpublish and remove draft activities of pages and
 * articles to the workflow transitions Sulu 3 has translations for.
 */
class MigrateActivitiesQuery implements PostMigrationQueryInterface
{
    private const SECURITY_CONTEXT_RENAMES = [
        ['sulu.modules.articles', 'sulu.article.articles', 'sulu.modules.articles%'],
        ['sulu.global.snippets', 'sulu.snippet.snippets', 'sulu.global.snippets'],
        ['.default-snippets', '.snippet-areas', 'sulu.webspaces.%.default-snippets'],
    ];

    private const TYPE_RENAMES = [
        'published' => 'workflow_transition.publish',
        'unpublished' => 'workflow_transition.unpublish',
        'draft_removed' => 'workflow_transition.remove_draft',
    ];

    public function __construct(
        private readonly EntityRepositoryInterface $entityRepository,
    ) {
    }

    public function execute(Connection $connection): void
    {
        if (!$this->entityRepository->tableExists('ac_activities')) {
            return;
        }

        foreach (self::SECURITY_CONTEXT_RENAMES as [$old, $new, $pattern]) {
            $connection->executeStatement(
                'UPDATE ac_activities SET resourceSecurityContext = REPLACE(resourceSecurityContext, :old, :new) WHERE resourceSecurityContext LIKE :pattern',
                ['old' => $old, 'new' => $new, 'pattern' => $pattern]
            );
        }

        foreach (self::TYPE_RENAMES as $old => $new) {
            $connection->executeStatement(
                "UPDATE ac_activities SET type = :new WHERE type = :old AND resourceKey IN ('articles', 'pages')",
                ['old' => $old, 'new' => $new]
            );
        }
    }
}
