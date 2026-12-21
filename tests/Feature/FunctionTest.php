<?php

declare(strict_types=1);

use CalebDW\SqlEntities\SqlEntityManager;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Workbench\Database\Entities\functions\AddFunction;

it('returns a query builder for the function', function () {
    config(['database.default' => 'pgsql']);

    $query = AddFunction::query(1, 2);

    expect($query)->toBeInstanceOf(Builder::class);
    expect($query->getConnection()->getName())->toBe('pgsql');
    expect($query->toSql())->toBe('select * from add_function(?, ?)');
    expect($query->getBindings())->toBe([1, 2]);
});

it('binds the function arguments before the query bindings', function () {
    config(['database.default' => 'pgsql']);

    $query = AddFunction::query(1, b: 2)->where('value', '>', 3);

    expect($query->toSql())->toBe('select * from add_function(?, b => ?) where "value" > ?');
    expect($query->getBindings())->toBe([1, 2, 3]);
});

it('calls the function', function (string $driver, string $statement) {
    config(['database.default' => $driver]);

    $queries = DB::pretend(fn () => AddFunction::call(1, 2));

    expect($queries)->toHaveCount(1);
    expect($queries[0])->toMatchArray(['query' => $statement, 'bindings' => [1, 2]]);
})->with([
    'pgsql'  => ['pgsql', 'SELECT add_function(1, 2)'],
    'sqlsrv' => ['sqlsrv', 'SELECT dbo.add_function(1, 2)'],
]);

it('throws when querying a function on SQLite', function () {
    AddFunction::query(1, 2);
})->throws(RuntimeException::class, 'SQLite does not support user-defined functions.');

it('throws when calling a function on SQLite', function () {
    AddFunction::call(1, 2);
})->throws(RuntimeException::class, 'SQLite does not support user-defined functions.');

it('throws when querying a function on MySQL and MariaDB', function (string $driver, string $label) {
    config(['database.default' => $driver]);

    expect(fn () => AddFunction::query(1, 2))
        ->toThrow(RuntimeException::class, "{$label} does not support table-valued functions.");
})->with([
    'mariadb' => ['mariadb', 'MariaDB'],
    'mysql'   => ['mysql', 'MySQL'],
]);

it('calls the function on the write connection', function () {
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('getDriverName')->andReturn('pgsql');
    $connection->shouldReceive('scalar')
        ->once()
        ->with('SELECT add_function(?, ?)', [1, 2], false)
        ->andReturn(3);

    DB::shouldReceive('connection')->with(null)->andReturn($connection);

    expect(AddFunction::call(1, 2))->toBe(3);
});

it('does not discover the entities when querying or calling the function', function () {
    config(['database.default' => 'pgsql']);
    app()->forgetInstance(SqlEntityManager::class);
    $manager = app(SqlEntityManager::class);

    AddFunction::query(1, 2)->toSql();
    DB::pretend(fn () => AddFunction::call(1, 2));

    expect((new ReflectionClass($manager))->isUninitializedLazyObject($manager))->toBeTrue();
});
