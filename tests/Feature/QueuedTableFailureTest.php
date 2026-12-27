<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Middleware\ThrottlesExceptions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use MySQLOptimizer\Exceptions\OptimizationFailedException;
use MySQLOptimizer\Jobs\OptimizeTableJob;
use MySQLOptimizer\Jobs\OptimizeTablesJob;

const SEQUENTIAL_FAILURE = 'Optimization failed for 1 of 2 tables: users (Invalid default value; Corrupt)';
const TABLE_FAILURE = 'Optimization failed for 1 of 1 tables: users (Invalid default value; Corrupt)';

beforeEach(function () {
    config([
        'database.default' => 'testing',
        'database.connections.testing' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'queue.connections.optimizer' => [
            'driver' => 'database', 'table' => 'jobs', 'queue' => 'optimizer', 'retry_after' => 3700,
        ],
        'queue.failed.database' => 'testing',
        'mysql-optimizer.database' => 'test_db',
        'mysql-optimizer.queue.connection' => 'optimizer',
        'mysql-optimizer.queue.name' => 'optimizer',
        'mysql-optimizer.queue.tries' => 3,
    ]);

    Schema::create('jobs', function (Blueprint $table) {
        $table->id();
        $table->string('queue');
        $table->longText('payload');
        $table->unsignedTinyInteger('attempts');
        $table->unsignedInteger('reserved_at')->nullable();
        $table->unsignedInteger('available_at');
        $table->unsignedInteger('created_at');
    });

    Schema::create('failed_jobs', function (Blueprint $table) {
        $table->id();
        $table->string('uuid')->unique();
        $table->text('connection');
        $table->text('queue');
        $table->longText('payload');
        $table->longText('exception');
        $table->timestamp('failed_at')->useCurrent();
    });

    $this->failures = [];
    Queue::failing(function (JobFailed $event) {
        $this->failures[] = $event->exception;
    });

    // "users" and "comments" fail with rows instead of an exception, "posts" succeeds.
    $this->tables = ['users', 'posts'];
    $this->optimized = [];
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('select')->andReturnUsing(function (string $sql) {
        $this->optimized[] = $sql;

        return preg_match('/`(users|comments)`$/', $sql)
            ? [
                (object) ['Msg_type' => 'Error', 'Msg_text' => 'Invalid default value'],
                (object) ['Msg_type' => 'error', 'Msg_text' => 'Corrupt'],
                (object) ['Msg_type' => 'status', 'Msg_text' => 'Operation failed'],
            ]
            : [(object) ['Msg_type' => 'status', 'Msg_text' => 'OK']];
    });
    $query = Mockery::mock(Builder::class);
    mockExistingDatabase($query, 'test_db');
    $query->shouldReceive('selectRaw', 'fromRaw', 'whereRaw')->andReturnSelf();
    $query->shouldReceive('get')->andReturnUsing(
        fn () => collect($this->tables)->map(fn ($table) => (object) ['TABLE_NAME' => $table]),
    );
    $this->builder = Mockery::mock(Builder::class);
    $this->builder->shouldReceive('newQuery')->andReturn($query);
    $this->builder->shouldReceive('getConnection')->andReturn($connection);
    $this->app->bind(Builder::class, fn () => $this->builder);

    // Record the package's own lines; Laravel reports the exception separately.
    $this->logs = [];
    Log::listen(function ($message) {
        if (str_starts_with($message->message, 'MySQLOptimizer: ')) {
            $this->logs[] = [$message->level, substr($message->message, 16), $message->context['error'] ?? null];
        }
    });

    $this->work = fn () => $this->artisan('queue:work', [
        'connection' => 'optimizer', '--queue' => 'optimizer', '--once' => true, '--sleep' => 0,
    ])->run();
});

it('optimizes the remaining tables and fails the sequential job once without a retry', function () {
    OptimizeTablesJob::dispatch();
    ($this->work)();

    expect($this->optimized)->toBe(['OPTIMIZE TABLE `test_db`.`users`', 'OPTIMIZE TABLE `test_db`.`posts`'])
        ->and($this->failures)->toHaveCount(1)
        ->and($this->failures[0])->toBeInstanceOf(OptimizationFailedException::class)
        ->and($this->failures[0]->getMessage())->toBe(SEQUENTIAL_FAILURE)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and($this->logs)->toBe([
            ['info', 'Optimization job started ▶️', null],
            ['info', 'Table optimization FAILED: users', null],
            ['info', 'Table optimization SUCCESS: posts', null],
            ['error', 'Optimization job permanently failed ❌', SEQUENTIAL_FAILURE],
        ]);

    // The unique lock is free again.
    OptimizeTablesJob::dispatch();
    expect(DB::table('jobs')->count())->toBe(1);
});

it('stays failed when a middleware releases jobs that throw', function () {
    Exceptions::fake();

    OptimizeTablesJob::dispatch()->through([new ThrottlesExceptions(10, 60)]);
    foreach (range(1, 3) as $ignored) {
        ($this->work)();
    }

    expect($this->optimized)->toHaveCount(2)
        ->and($this->failures)->toHaveCount(1)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->pluck('exception')->sole())->toContain(SEQUENTIAL_FAILURE);
    Exceptions::assertNothingReported();
});

it('optimizes every table in per-table mode on a sync connection and then fails once', function () {
    config([
        'queue.connections.sync' => ['driver' => 'sync'],
        'mysql-optimizer.queue.connection' => 'sync',
        'mysql-optimizer.queue.per_table' => true,
    ]);
    $this->tables = ['users', 'posts', 'comments'];

    expect(fn () => OptimizeTablesJob::dispatch())->toThrow(
        OptimizationFailedException::class,
        'Optimization failed for 2 of 3 tables: users (Invalid default value; Corrupt), comments (Invalid default value; Corrupt)',
    );

    // Two children and one orchestrator.
    expect($this->optimized)->toHaveCount(3)
        ->and($this->failures)->toHaveCount(3)
        ->and(array_count_values(array_column($this->logs, 1)))->toMatchArray([
            'Table optimization completed' => 1,
            'Table optimization permanently failed' => 2,
            'Optimization orchestration permanently failed' => 1,
        ]);
});

it('retries the per-table job for its own table and then fails it', function () {
    config(['mysql-optimizer.queue.tries' => 2, 'mysql-optimizer.queue.backoff' => 0]);

    OptimizeTableJob::dispatch('test_db', 'users', true, 'run-id');
    ($this->work)();

    expect($this->failures)->toBe([])
        ->and(DB::table('jobs')->count())->toBe(1);

    ($this->work)();

    expect($this->optimized)->toBe(array_fill(0, 2, 'OPTIMIZE TABLE `test_db`.`users`'))
        ->and($this->failures)->toHaveCount(1)
        ->and($this->failures[0])->toBeInstanceOf(OptimizationFailedException::class)
        ->and($this->failures[0]->getMessage())->toBe(TABLE_FAILURE)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and($this->logs)->toBe([
            ['info', 'Table optimization started', null],
            ['error', 'Table optimization attempt failed', TABLE_FAILURE],
            ['info', 'Table optimization started', null],
            ['error', 'Table optimization attempt failed', TABLE_FAILURE],
            ['error', 'Table optimization permanently failed', TABLE_FAILURE],
        ]);

    OptimizeTableJob::dispatch('test_db', 'users', true, 'run-id');
    expect(DB::table('jobs')->count())->toBe(1);
});

it('fails without package log lines when logging is disabled', function (object $job) {
    $job->tries = 1;

    dispatch($job);
    ($this->work)();

    expect($this->failures)->toHaveCount(1)
        ->and($this->failures[0])->toBeInstanceOf(OptimizationFailedException::class)
        ->and($this->logs)->toBe([]);
})->with([
    'sequential' => [fn () => new OptimizeTablesJob(shouldLog: false)],
    'per table' => [fn () => new OptimizeTableJob('test_db', 'users', false, 'run-id')],
]);

it('throws to the caller when the sequential job runs without a queue', function () {
    (new OptimizeTablesJob)->handle($this->builder);
})->throws(OptimizationFailedException::class, SEQUENTIAL_FAILURE);

it('throws to the caller when the sequential job is dispatched with dispatchNow', function () {
    config(['queue.connections.sync' => ['driver' => 'sync']]);

    Bus::dispatchNow(new OptimizeTablesJob);
})->throws(OptimizationFailedException::class, SEQUENTIAL_FAILURE);
