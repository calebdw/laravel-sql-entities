<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Grammars;

use CalebDW\SqlEntities\Function_;
use CalebDW\SqlEntities\Procedure;
use CalebDW\SqlEntities\Trigger;
use CalebDW\SqlEntities\View;
use Override;
use RuntimeException;

class MySqlGrammar extends Grammar
{
    #[Override]
    public function compileFunctionQuery(Function_ $entity, array $arguments): string
    {
        throw new RuntimeException('MySQL does not support table-valued functions.');
    }

    #[Override]
    protected function compileFunctionCreate(Function_ $entity): string
    {
        $arguments       = $this->compileList($entity->arguments());
        $aggregate       = '';
        $definition      = $entity->toString();
        $characteristics = implode("\n", $entity->characteristics());

        if ($entity->loadable()) {
            $aggregate  = $entity->aggregate() ? 'AGGREGATE' : '';
            $arguments  = '';
            $definition = "SONAME {$definition}";
        }

        return <<<SQL
            CREATE {$aggregate} FUNCTION IF NOT EXISTS {$entity->name()}{$arguments}
            RETURNS {$entity->returns()}
            {$characteristics}
            {$definition}
            SQL;
    }

    #[Override]
    protected function compileProcedureCreate(Procedure $entity): string
    {
        $arguments       = $this->compileList($entity->arguments());
        $characteristics = implode("\n", $entity->characteristics());

        return <<<SQL
            CREATE PROCEDURE IF NOT EXISTS {$entity->name()}{$arguments}
            {$characteristics}
            {$entity->toString()}
            SQL;
    }

    #[Override]
    protected function compileTriggerCreate(Trigger $entity): string
    {
        $characteristics = implode("\n", $entity->characteristics());

        return <<<SQL
            CREATE TRIGGER IF NOT EXISTS {$entity->name()}
            {$entity->timing()} {$entity->events()[0]}
            ON {$entity->table()} FOR EACH ROW
            {$characteristics}
            {$entity->toString()}
            SQL;
    }

    #[Override]
    protected function compileViewCreate(View $entity): string
    {
        $columns     = $this->compileList($entity->columns());
        $checkOption = $this->compileCheckOption($entity->checkOption());

        return <<<SQL
            CREATE OR REPLACE VIEW {$entity->name()} {$columns} AS
            {$entity->toString()}
            {$checkOption}
            SQL;
    }
}
