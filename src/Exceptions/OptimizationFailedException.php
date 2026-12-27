<?php

namespace MySQLOptimizer\Exceptions;

use Exception;

class OptimizationFailedException extends Exception
{
    /**
     * @param  array<string, string>  $failures  The server's message per failed table
     */
    public function __construct(public readonly array $failures, int $totalTables)
    {
        $tables = collect($failures)->map(fn ($message, $table) => "{$table} ({$message})")->implode(', ');

        parent::__construct('Optimization failed for '.count($failures)." of {$totalTables} tables: {$tables}");
    }
}
