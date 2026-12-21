<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities;

use CalebDW\SqlEntities\Attributes\Aggregate;
use CalebDW\SqlEntities\Attributes\Arguments;
use CalebDW\SqlEntities\Attributes\Language;
use CalebDW\SqlEntities\Attributes\Loadable;
use CalebDW\SqlEntities\Attributes\Returns;
use CalebDW\SqlEntities\Concerns\DefaultSqlEntityBehaviour;
use CalebDW\SqlEntities\Contracts\SqlEntity;
use CalebDW\SqlEntities\Grammars\Grammar;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

abstract class Function_ implements SqlEntity
{
    use DefaultSqlEntityBehaviour;

    /** If the function aggregates. */
    protected bool $aggregate = false;

    /**
     * The function arguments.
     *
     * @var list<string>
     */
    protected array $arguments = [];

    /** The language the function is written in. */
    protected string $language = 'SQL';

    /** If the function is loadable. */
    protected bool $loadable = false;

    /** The function return type. */
    protected string $returns;

    /** If the function aggregates. */
    public function aggregate(): bool
    {
        return $this->boolAttribute(Aggregate::class, 'aggregate');
    }

    /**
     * The function arguments.
     *
     * @return list<string>
     */
    public function arguments(): array
    {
        return $this->stringList(Arguments::class, 'arguments');
    }

    /** The language the function is written in. */
    public function language(): string
    {
        return $this->stringAttribute(Language::class, 'language');
    }

    /** If the function is loadable. */
    public function loadable(): bool
    {
        return $this->boolAttribute(Loadable::class, 'loadable');
    }

    /** The function return type. */
    public function returns(): string
    {
        return $this->stringAttribute(Returns::class, 'returns');
    }

    /** Start a query against the rows returned by the function. */
    public static function query(mixed ...$arguments): Builder
    {
        $instance   = app(static::class);
        $connection = DB::connection($instance->connectionName());
        $function   = Grammar::for($connection)->compileFunctionQuery($instance, $arguments);

        return $connection->query()
            /** @phpstan-ignore argument.type (the entity name is trusted, the arguments are bound) */
            ->fromRaw($function, array_values($arguments));
    }

    /** Call the function on the write connection and return the value it returns. */
    public static function call(mixed ...$arguments): mixed
    {
        $instance   = app(static::class);
        $connection = DB::connection($instance->connectionName());
        $function   = Grammar::for($connection)->compileFunctionCall($instance, $arguments);

        return $connection->scalar("SELECT {$function}", array_values($arguments), useReadPdo: false);
    }
}
