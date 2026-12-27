<?php

namespace MySQLOptimizer\Actions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

class OptimizeTablesAction
{
    protected ResolveOptimizationTargetsAction $resolveTargets;

    protected OptimizeTableAction $optimizeTableAction;

    public function __construct(Builder $builder)
    {
        $this->resolveTargets = new ResolveOptimizationTargetsAction($builder);
        $this->optimizeTableAction = new OptimizeTableAction($builder);
    }

    public function getTableCount(?string $database = null, array $tables = []): int
    {
        return $this->resolveTargets->execute($database, $tables)->tables->count();
    }

    public function execute(?string $database = null, array $tables = [], ?callable $progressCallback = null): Collection
    {
        $targets = $this->resolveTargets->execute($database, $tables);

        return $targets->tables->map(function ($table) use ($targets, $progressCallback) {
            $failure = $this->optimizeTableAction->optimize($targets->database, $table);
            $success = $failure === null;

            if ($progressCallback) {
                $progressCallback($table, $success);
            }

            return $this->resultFor($table, $failure);
        });
    }

    public function optimizeTable(string $table, ?string $database = null): bool
    {
        return $this->optimizeTableAction->execute(
            $database ?? config('mysql-optimizer.database'),
            $table,
        );
    }

    private function resultFor(string $table, ?string $failure): array
    {
        return [
            'table' => $table,
            'success' => $failure === null,
            'message' => $failure,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }
}
