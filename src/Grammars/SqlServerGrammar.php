<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Grammars;

use CalebDW\SqlEntities\Function_;
use CalebDW\SqlEntities\Procedure;
use CalebDW\SqlEntities\Trigger;
use CalebDW\SqlEntities\View;
use Override;
use RuntimeException;

class SqlServerGrammar extends Grammar
{
    /** Scalar functions must be schema-qualified, so unqualified names use the `dbo` schema. */
    #[Override]
    public function compileFunctionCall(Function_ $entity, array $arguments): string
    {
        foreach (array_keys($arguments) as $name) {
            if (is_string($name)) {
                throw new RuntimeException('SQL Server does not support named arguments for functions.');
            }
        }

        $name = $entity->name();

        if (! str_contains($name, '.')) {
            $name = "dbo.{$name}";
        }

        return "{$name}({$this->compileArguments($arguments)})";
    }

    #[Override]
    public function compileProcedureCall(Procedure $entity, array $arguments): string
    {
        return rtrim("EXEC {$entity->name()} {$this->compileArguments($arguments)}");
    }

    #[Override]
    protected function compileNamedArgument(string $name): string
    {
        $this->ensureValidArgumentName($name);

        return "@{$name} = ?";
    }

    #[Override]
    protected function compileFunctionCreate(Function_ $entity): string
    {
        $arguments       = $this->compileList($entity->arguments());
        $characteristics = implode("\n", $entity->characteristics());
        $definition      = $entity->toString();

        if ($entity->loadable()) {
            $definition = "EXTERNAL NAME {$definition}";
        }

        return <<<SQL
            CREATE OR ALTER FUNCTION {$entity->name()} {$arguments}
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
            CREATE OR ALTER PROCEDURE {$entity->name()} {$arguments}
            AS
            {$characteristics}
            {$entity->toString()}
            SQL;
    }

    #[Override]
    protected function compileTriggerCreate(Trigger $entity): string
    {
        $events          = implode(', ', $entity->events());
        $characteristics = implode("\n", $entity->characteristics());

        return <<<SQL
            CREATE OR ALTER TRIGGER {$entity->name()}
            ON {$entity->table()}
            {$entity->timing()} {$events}
            {$characteristics}
            {$entity->toString()}
            SQL;
    }

    #[Override]
    protected function compileViewCreate(View $entity): string
    {
        $checkOption     = $this->compileCheckOption($entity->checkOption());
        $columns         = $this->compileList($entity->columns());
        $characteristics = implode("\n", $entity->characteristics());

        return <<<SQL
            CREATE OR ALTER VIEW {$entity->name()} {$columns}
            {$characteristics}
            AS {$entity->toString()}
            {$checkOption}
            SQL;
    }
}
