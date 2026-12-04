<?php

declare(strict_types=1);

namespace CurtainCall\LifeCycle;

use CurtainCall\Controllers\InitController;
use CurtainCall\Exceptions\WordpressDbInstanceNotFoundException;
use Override;

class Activator implements LifeCycleHook
{
    /**
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    #[Override]
    public static function run(): void
    {
        Migrator::run();

        // Register post types and taxonomies before flushing rewrite rules so permalinks work immediately.
        $initController = new InitController();
        $initController->createProductionPostType();
        $initController->createProductionSeasonsTaxonomy();
        $initController->createCastAndCrewPostType();

        flush_rewrite_rules(false);
    }
}
