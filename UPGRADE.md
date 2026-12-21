# Upgrade Guide

## Upgrading to 2.0 from 1.x

### Requirements

Laravel 13 is now required. Support for Laravel 12 has been dropped. PHP 8.4 is
still the minimum.

Update your `composer.json`:

```diff
-"calebdw/laravel-sql-entities": "^1.0",
+"calebdw/laravel-sql-entities": "^2.0",
```

If you test a package against this one with Orchestra Testbench, use
Testbench 11.

### `query()` and `call()` on functions and procedures

`Function_` now defines `public static function query(mixed ...$arguments)` and
`public static function call(mixed ...$arguments)`, and `Procedure` defines
`public static function call(mixed ...$arguments)`.

If one of your function or procedure entities already declares a `query()` or
`call()` method, PHP will reject it unless its signature is compatible.
Rename your method, or remove it and use the new one:

```php
Add::call(1, 2);                               // SELECT add(?, ?)
AuthorizedItemsForUser::query($userId)->get(); // SELECT * FROM authorized_items_for_user(?)
InsertLog::call('Order shipped');              // CALL insert_log(?)
```

On SQL Server, `call()` qualifies an unqualified function name with the `dbo`
schema (`SELECT dbo.add(?, ?)`), because SQL Server only resolves
schema-qualified scalar function calls. If your functions are created in a
different default schema, include the schema in the entity's name, e.g.
`#[Name('reporting.add')]`.

### `ReadsClassAttributes` concern removed

`CalebDW\SqlEntities\Concerns\ReadsClassAttributes` was a copy of Laravel's
`Illuminate\Support\Traits\ReadsClassAttributes` for Laravel 12. It has been
removed, and entities now use Laravel's trait.

If your code used the package's trait directly, use Laravel's instead. If an
entity overrides one of its methods, match Laravel's signatures. In
particular, `getAttributeInstance()` takes a by-reference `$declaringClass`
third parameter.

A `null` **public** property declared on a child entity no longer overrides an
attribute inherited from its parent. The attribute's value is used instead.
To clear an inherited setting, override the accessor method (for example
`connectionName()`) or set a non-null value.

### Grammar lookup

`SqlEntityManager` no longer has the protected `grammar()` and
`createGrammar()` methods, or the `$grammars` cache. The manager and the
entities all get their grammar from `CalebDW\SqlEntities\Grammars\Grammar::for()`,
which picks it from the connection's driver.

If you extended the manager to add or replace a driver's grammar, that hook
is gone.

### Final classes

These classes are now `final` and can no longer be extended:

- the console commands (`CreateCommand`, `DropCommand`, `RefreshCommand`,
  `RefreshMaterializedDataCommand`)
- the attribute classes in `CalebDW\SqlEntities\Attributes`, which are also
  `readonly`, so their properties can't be changed after construction
- `Listeners\SyncSqlEntities`, which is also `readonly`
- `Support\Composer` (internal)

To change a command's behaviour, register your own command that calls
`SqlEntityManager`. To group attributes, put them on a trait or a parent
entity class, since attributes are read from both.

<!--
TODO before release: add a section for each proposal adopted for 2.0, e.g.
- property-based configuration deprecated or removed in favour of attributes
- manager parameter renames (e.g. refreshMaterializedData `$entities` → `$types`)
- `SqlEntityManager::$entities` no longer writable
- entity discovery paths
-->
