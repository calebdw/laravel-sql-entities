<?php

declare(strict_types=1);

namespace CalebDW\SqlEntities\Console\Commands;

use CalebDW\SqlEntities\SqlEntityManager;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;

#[AsCommand('sql-entities:refresh-materialized-data', 'Refresh data for materialized views.')]
final class RefreshMaterializedDataCommand extends BaseCommand
{
    public function __invoke(SqlEntityManager $manager): int
    {
        $concurrent = $this->option('concurrent');

        $manager->refreshMaterializedData(
            /** @phpstan-ignore argument.type */
            entities: $this->argument('entities'),
            connections: $this->option('connection'),
            concurrent: is_bool($concurrent) ? $concurrent : null,
        );

        return self::SUCCESS;
    }

    #[Override]
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            new InputOption('concurrent', null, InputOption::VALUE_NEGATABLE, 'Force a concurrent refresh (requires a unique index), or a non-concurrent one with --no-concurrent.'),
        ];
    }
}
