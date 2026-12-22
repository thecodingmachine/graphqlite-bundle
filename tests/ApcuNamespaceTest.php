<?php

namespace TheCodingMachine\GraphQLite\Bundle\Tests;

use APCUIterator;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Schema;
use function apcu_clear_cache;
use function apcu_enabled;
use function array_filter;
use function array_intersect;
use function array_keys;
use function count;
use function function_exists;
use function iterator_to_array;
use function strpos;

/**
 * Projects served by the same PHP process share APCu, so each needs its own names in it.
 */
class ApcuNamespaceTest extends TestCase
{
    public function testSchemaCacheNamespaceIsUniquePerProject(): void
    {
        $first = $this->bootProject('/projects/first');
        $firstAgain = $this->bootProject('/projects/first');
        $second = $this->bootProject('/projects/second');

        $namespace = $first->getContainer()->getParameter('graphqlite.tests.apcu_namespace');

        $this->assertSame($namespace, $firstAgain->getContainer()->getParameter('graphqlite.tests.apcu_namespace'));
        $this->assertNotSame($namespace, $second->getContainer()->getParameter('graphqlite.tests.apcu_namespace'));
    }

    /**
     * Needs apc.enable_cli=1.
     */
    public function testProjectsShareNoApcuEntries(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
            $this->markTestSkipped('APCu is not enabled.');
        }

        $first = $this->apcuKeysOfProject('/projects/first');
        $second = $this->apcuKeysOfProject('/projects/second');

        foreach ([$first, $second] as $keys) {
            $compilerPassKeys = array_filter($keys, static function (string $key): bool {
                return strpos($key, 'graphqlite_bundle') === 0;
            });
            $this->assertNotEmpty($compilerPassKeys);
            $this->assertGreaterThan(count($compilerPassKeys), count($keys));
        }

        $this->assertSame([], array_intersect($first, $second));
    }

    /**
     * @return string[]
     */
    private function apcuKeysOfProject(string $projectDir): array
    {
        apcu_clear_cache();
        $this->bootProject($projectDir)->getContainer()->get(Schema::class)->assertValid();
        $keys = array_keys(iterator_to_array(new APCUIterator('/^graphqlite/')));
        apcu_clear_cache();

        return $keys;
    }

    private function bootProject(string $projectDir): GraphQLiteTestingKernel
    {
        // Without debug, every kernel compiles its container in a new cache directory.
        $kernel = new GraphQLiteTestingKernel(debug: false, projectDir: $projectDir);
        $kernel->boot();

        return $kernel;
    }
}
