<?php

declare(strict_types=1);

use CalebDW\SqlEntities\SqlEntityManager;
use Illuminate\Support\Facades\DB;
use Workbench\Database\Entities\procedures\InsertLogProcedure;

it('calls the procedure', function (string $driver, string $statement) {
    config(['database.default' => $driver]);

    $queries = DB::pretend(fn () => InsertLogProcedure::call(1));

    expect($queries)->toHaveCount(1);
    expect($queries[0])->toMatchArray(['query' => $statement, 'bindings' => [1]]);
})->with([
    'mariadb' => ['mariadb', 'CALL insert_log_procedure(1)'],
    'mysql'   => ['mysql', 'CALL insert_log_procedure(1)'],
    'pgsql'   => ['pgsql', 'CALL insert_log_procedure(1)'],
    'sqlsrv'  => ['sqlsrv', 'EXEC insert_log_procedure 1'],
]);

it('calls the procedure with named arguments', function (string $driver, string $statement) {
    config(['database.default' => $driver]);

    $queries = DB::pretend(fn () => InsertLogProcedure::call(message: 1));

    expect($queries)->toHaveCount(1);
    expect($queries[0])->toMatchArray(['query' => $statement, 'bindings' => [1]]);
})->with([
    'pgsql'  => ['pgsql', 'CALL insert_log_procedure(message => 1)'],
    'sqlsrv' => ['sqlsrv', 'EXEC insert_log_procedure @message = 1'],
]);

it('throws when calling a procedure on SQLite', function () {
    InsertLogProcedure::call(1);
})->throws(RuntimeException::class, 'SQLite does not support stored procedures.');

it('does not discover the entities when calling the procedure', function () {
    config(['database.default' => 'pgsql']);
    app()->forgetInstance(SqlEntityManager::class);
    $manager = app(SqlEntityManager::class);

    DB::pretend(fn () => InsertLogProcedure::call(1));

    expect((new ReflectionClass($manager))->isUninitializedLazyObject($manager))->toBeTrue();
});
