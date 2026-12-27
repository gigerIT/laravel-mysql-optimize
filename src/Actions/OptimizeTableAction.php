<?php

namespace MySQLOptimizer\Actions;

use Illuminate\Database\Query\Builder;

class OptimizeTableAction
{
    public function __construct(protected Builder $builder) {}

    public function execute(string $database, string $table): bool
    {
        return $this->optimize($database, $table) === null;
    }

    /**
     * Optimize the table and return the server's failure message, or null on success.
     */
    public function optimize(string $database, string $table): ?string
    {
        $rows = collect($this->builder->getConnection()->select(
            'OPTIMIZE TABLE '.$this->quoteIdentifier($database).'.'.$this->quoteIdentifier($table)
        ));

        // The server translates note and error texts (lc_messages), but never these status texts.
        if ($rows->whereIn('Msg_text', ['OK', 'Table is already up to date'])->isNotEmpty()) {
            return null;
        }

        // Only notes: the storage engine, such as MEMORY or CSV, has nothing to optimize.
        if ($rows->isNotEmpty() && $rows->every('Msg_type', 'note')) {
            return null;
        }

        // The server sends both "Error" and "error".
        $errors = $rows->filter(fn ($row) => strtolower($row->Msg_type ?? '') === 'error');

        return ($errors->isEmpty() ? $rows : $errors)->implode('Msg_text', '; ');
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
