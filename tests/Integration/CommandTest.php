<?php

use Illuminate\Support\Facades\DB;
use MySQLOptimizer\Exceptions\DatabaseNotFoundException;
use MySQLOptimizer\Exceptions\OptimizationFailedException;
use MySQLOptimizer\Jobs\OptimizeTablesJob;

beforeEach(function () {
    DB::statement('CREATE TABLE IF NOT EXISTS test_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255)
    ) ENGINE=InnoDB');

    DB::statement('CREATE TABLE IF NOT EXISTS test_posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255)
    ) ENGINE=InnoDB');

    DB::table('test_users')->insert(['name' => 'Test User']);
    DB::table('test_posts')->insert(['title' => 'Test Post']);
});

afterEach(function () {
    DB::statement('DROP TABLE IF EXISTS test_users');
    DB::statement('DROP TABLE IF EXISTS test_posts');
});

describe('db:optimize command', function () {
    it('optimizes all tables synchronously', function () {
        $this->artisan('db:optimize')
            ->expectsOutputToContain('Starting Optimization')
            ->expectsOutputToContain('Optimization Completed')
            ->assertExitCode(0);
    });

    it('optimizes specific tables synchronously', function () {
        $this->artisan('db:optimize', ['--table' => ['test_users']])
            ->expectsOutputToContain('Starting Optimization')
            ->expectsOutputToContain('1/1 tables optimized successfully')
            ->assertExitCode(0);
    });

    it('does not fail for a table whose storage engine does not support optimize', function () {
        DB::statement('CREATE TABLE test_memory (id INT) ENGINE=MEMORY');

        try {
            $this->artisan('db:optimize', ['--table' => ['test_memory']])
                ->expectsOutputToContain('1/1 tables optimized successfully')
                ->assertExitCode(0);
        } finally {
            DB::statement('DROP TABLE test_memory');
        }
    });

    it('does not fail for an unsupported storage engine when server messages are translated', function () {
        DB::statement("SET SESSION lc_messages = 'de_DE'");
        DB::statement('CREATE TABLE test_memory (id INT) ENGINE=MEMORY');

        try {
            expect(DB::select('OPTIMIZE TABLE test_memory')[0]->Msg_text)->toContain('unterstützt kein');

            $this->artisan('db:optimize', ['--table' => ['test_memory']])
                ->expectsOutputToContain('1/1 tables optimized successfully')
                ->assertExitCode(0);
        } finally {
            DB::statement('DROP TABLE test_memory');
        }
    });

    it('fails with the server message when a note is followed by an error', function () {
        // Rebuilding a table with a zero date default is rejected in strict mode.
        DB::statement("SET SESSION sql_mode = ''");
        DB::statement("CREATE TABLE test_zero_date (d DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00') ENGINE=InnoDB");
        DB::statement("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");

        try {
            $this->artisan('db:optimize', ['--table' => ['test_zero_date', 'test_users']])
                ->expectsOutputToContain('1/2 tables optimized successfully')
                ->expectsOutputToContain("Optimization failed for: test_zero_date (Invalid default value for 'd')")
                ->assertExitCode(1);
        } finally {
            DB::statement('DROP TABLE test_zero_date');
        }
    });

    it('fails when the configured database does not exist', function () {
        config(['mysql-optimizer.database' => 'non_existent_db_xyz']);

        $this->artisan('db:optimize')
            ->expectsOutputToContain("Optimization failed: This database non_existent_db_xyz doesn't exists.")
            ->assertExitCode(1);
    });

    it('succeeds when the configured database is empty', function () {
        DB::statement('CREATE DATABASE test_optimizer_empty');
        config(['mysql-optimizer.database' => 'test_optimizer_empty']);

        try {
            $this->artisan('db:optimize')
                ->expectsOutputToContain('0/0 tables optimized successfully')
                ->assertExitCode(0);
        } finally {
            DB::statement('DROP DATABASE test_optimizer_empty');
        }
    });

    it('fails the queued job when the configured database does not exist', function () {
        config([
            'mysql-optimizer.database' => 'non_existent_db_xyz',
            'queue.connections.sync' => ['driver' => 'sync'],
        ]);

        OptimizeTablesJob::dispatchSync();
    })->throws(DatabaseNotFoundException::class);

    it('fails the queued job with the server message when one table fails', function () {
        config(['queue.connections.sync' => ['driver' => 'sync']]);
        DB::statement("SET SESSION sql_mode = ''");
        DB::statement("CREATE TABLE test_zero_date (d DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00') ENGINE=InnoDB");
        DB::statement("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE'");

        try {
            OptimizeTablesJob::dispatchSync(null, ['test_zero_date', 'test_users']);
        } finally {
            DB::statement('DROP TABLE test_zero_date');
        }
    })->throws(
        OptimizationFailedException::class,
        "Optimization failed for 1 of 2 tables: test_zero_date (Invalid default value for 'd')",
    );

    it('shows error for non-existent database', function () {
        $this->artisan('db:optimize', ['--database' => 'non_existent_db_xyz'])
            ->expectsOutputToContain('Optimization failed')
            ->assertExitCode(1);
    });

    it('shows error for non-existent table', function () {
        $this->artisan('db:optimize', ['--table' => ['non_existent_table_xyz']])
            ->expectsOutputToContain('Optimization failed')
            ->assertExitCode(1);
    });
});
