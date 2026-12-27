<?php

use Illuminate\Database\Query\Builder;
use Mockery\MockInterface;
use Tests\Integration\IntegrationTestCase;
use Tests\RedisIntegration\RedisIntegrationTestCase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(IntegrationTestCase::class)->in('Integration');
pest()->extend(RedisIntegrationTestCase::class)->in('RedisIntegration');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Let the mocked query find the database in INFORMATION_SCHEMA.
 */
function mockExistingDatabase(Builder&MockInterface $query, string $database): void
{
    $query->shouldReceive('selectRaw')->with('SCHEMA_NAME')->andReturnSelf();
    $query->shouldReceive('fromRaw')->with('INFORMATION_SCHEMA.SCHEMATA')->andReturnSelf();
    $query->shouldReceive('whereRaw')->with('SCHEMA_NAME = ?', [$database])->andReturnSelf();
    $query->shouldReceive('value')->with('SCHEMA_NAME')->andReturn($database);
}
