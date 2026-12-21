<?php

declare(strict_types=1);

use CalebDW\SqlEntities\Concerns\DefaultSqlEntityBehaviour;
use CalebDW\SqlEntities\Contracts\SqlEntity;
use CalebDW\SqlEntities\Function_;
use CalebDW\SqlEntities\Grammars\Grammar;
use CalebDW\SqlEntities\Grammars\MariaDbGrammar;
use CalebDW\SqlEntities\Grammars\MySqlGrammar;
use CalebDW\SqlEntities\Grammars\PostgresGrammar;
use CalebDW\SqlEntities\Grammars\SQLiteGrammar;
use CalebDW\SqlEntities\Grammars\SqlServerGrammar;
use CalebDW\SqlEntities\Procedure;
use CalebDW\SqlEntities\Trigger;
use CalebDW\SqlEntities\View;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Workbench\Database\Entities\functions\AddFunction;
use Workbench\Database\Entities\procedures\InsertLogProcedure;
use Workbench\Database\Entities\triggers\AccountAuditTrigger;
use Workbench\Database\Entities\views\ActiveUserMaterializedView;
use Workbench\Database\Entities\views\UserView;

beforeEach(function () {
    $connection = Mockery::mock(Connection::class);

    test()->grammar = new TestGrammar($connection);
});

it('creates the grammar for the connection', function (string $driver, string $grammar) {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->andReturn($driver);

    expect(Grammar::for($connection))->toBeInstanceOf($grammar);
})->with([
    'mariadb' => ['mariadb', MariaDbGrammar::class],
    'mysql'   => ['mysql', MySqlGrammar::class],
    'pgsql'   => ['pgsql', PostgresGrammar::class],
    'sqlite'  => ['sqlite', SQLiteGrammar::class],
    'sqlsrv'  => ['sqlsrv', SqlServerGrammar::class],
]);

it('throws when creating the grammar for an unsupported driver', function () {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->andReturn('unknown');

    Grammar::for($connection);
})->throws(InvalidArgumentException::class, 'Unsupported driver [unknown].');

it('throws exception when creating unknown entity', function () {
    $entity = new UnknownSqlEntity();

    test()->grammar->compileCreate($entity);
})->throws(InvalidArgumentException::class, 'Unsupported entity [UnknownSqlEntity].');

it('throws exception when dropping unknown entity', function () {
    $entity = new UnknownSqlEntity();

    test()->grammar->compileDrop($entity);
})->throws(InvalidArgumentException::class, 'Unsupported entity [UnknownSqlEntity].');

it('compiles function drop', function () {
    $sql = test()->grammar->compileDrop(new AddFunction());

    expect($sql)->toBe(<<<'SQL'
        DROP FUNCTION IF EXISTS add_function
        SQL);
});

it('compiles procedure drop', function () {
    $sql = test()->grammar->compileDrop(new InsertLogProcedure());

    expect($sql)->toBe(<<<'SQL'
        DROP PROCEDURE IF EXISTS insert_log_procedure
        SQL);
});

it('compiles trigger drop', function () {
    $sql = test()->grammar->compileDrop(new AccountAuditTrigger());

    expect($sql)->toBe(<<<'SQL'
        DROP TRIGGER IF EXISTS account_audit_trigger
        SQL);
});

it('throws when creating materialized view on unsupported driver', function () {
    test()->grammar->compileCreate(new ActiveUserMaterializedView());
})->throws(RuntimeException::class, 'Driver does not support materialized views.');

it('throws when dropping materialized view on unsupported driver', function () {
    test()->grammar->compileDrop(new ActiveUserMaterializedView());
})->throws(RuntimeException::class, 'Driver does not support materialized views.');

it('throws when refreshing materialized view data on unsupported driver', function () {
    test()->grammar->compileRefreshData(new ActiveUserMaterializedView());
})->throws(RuntimeException::class, 'Driver does not support materialized views.');

it('does not support materialized views by default', function () {
    expect(test()->grammar->supportsEntity(new ActiveUserMaterializedView()))->toBeFalse();
});

it('compiles view drop', function () {
    $sql = test()->grammar->compileDrop(new UserView());

    expect($sql)->toBe(<<<'SQL'
        DROP VIEW IF EXISTS user_view
        SQL);
});

it('compiles function call', function (array $arguments, string $expected) {
    $sql = test()->grammar->compileFunctionCall(new AddFunction(), $arguments);

    expect($sql)->toBe($expected);
})->with([
    'no arguments'  => [[], 'add_function()'],
    'two arguments' => [[1, 2], 'add_function(?, ?)'],
]);

it('compiles procedure call', function (array $arguments, string $expected) {
    $sql = test()->grammar->compileProcedureCall(new InsertLogProcedure(), $arguments);

    expect($sql)->toBe($expected);
})->with([
    'no arguments' => [[], 'CALL insert_log_procedure()'],
    'one argument' => [['hello'], 'CALL insert_log_procedure(?)'],
]);

it('throws when calling with named arguments', function () {
    test()->grammar->compileFunctionCall(new AddFunction(), ['a' => 1]);
})->throws(RuntimeException::class, 'Driver does not support named arguments.');

class TestGrammar extends Grammar
{
    public function compileViewCreate(View $view): string
    {
        return '';
    }

    protected function compileFunctionCreate(Function_ $entity): string
    {
        return '';
    }

    protected function compileProcedureCreate(Procedure $entity): string
    {
        return '';
    }

    protected function compileTriggerCreate(Trigger $entity): string
    {
        return '';
    }
}

class UnknownSqlEntity implements SqlEntity
{
    use DefaultSqlEntityBehaviour;

    public function definition(): Builder|string
    {
        return '';
    }
}
