<?php

namespace TheCodingMachine\GraphQLite\Bundle\Tests;

use APCUIterator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use TheCodingMachine\GraphQLite\Schema;

class ApcuNamespaceTest extends TestCase
{
    private string $projectRoot;
    private array $kernels = [];
    private array $seeds = [];

    protected function setUp(): void
    {
        $this->projectRoot = sys_get_temp_dir().'/graphqlite-projects-'.bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        foreach ($this->seeds as $seed) {
            apcu_delete(new APCUIterator('/^graphqlite_(?:bundle_)?'.preg_quote($seed, '/').':/'));
        }
        foreach ($this->kernels as $kernel) {
            $kernel->shutdown();
            (new Filesystem())->remove(dirname($kernel->getCacheDir()));
        }
    }

    public function testSchemaCacheNamespaceIsUniquePerProject(): void
    {
        $first = $this->bootProject('first');
        $firstAgain = $this->bootProject('first');
        $second = $this->bootProject('second');

        $namespace = $first->getContainer()->getParameter('graphqlite.tests.apcu_namespace');
        $this->assertSame($namespace, $firstAgain->getContainer()->getParameter('graphqlite.tests.apcu_namespace'));
        $this->assertNotSame($namespace, $second->getContainer()->getParameter('graphqlite.tests.apcu_namespace'));
    }

    public function testProjectsShareNoApcuEntries(): void
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
            $this->markTestSkipped('APCu is not enabled. Set apc.enable_cli=1.');
        }

        // Both projects scan the same controller. Only the second provides its injected service.
        $first = $this->bootProject('first');
        $first->getContainer()->get(Schema::class)->assertValid();

        $second = $this->bootProject('second', 'Second project');
        $second->getContainer()->get(Schema::class)->assertValid();
        $request = Request::create('/graphql', 'GET', ['query' => '{ projectName }']);
        $response = $second->handle($request);
        $this->assertSame(['data' => ['projectName' => 'Second project']], json_decode($response->getContent(), true));

        $this->assertSame([], array_intersect($this->apcuKeys($first), $this->apcuKeys($second)));
    }

    /** @return string[] */
    private function apcuKeys(ApcuTestingKernel $kernel): array
    {
        $seed = $kernel->getContainer()->getParameter('graphqlite.apcu_seed');
        $keys = [];
        foreach (['graphqlite_', 'graphqlite_bundle_'] as $prefix) {
            $entries = iterator_to_array(new APCUIterator('/^'.$prefix.preg_quote($seed, '/').':/'));
            $this->assertNotEmpty($entries, 'Missing APCu entries for '.$prefix.$seed);
            $keys = array_merge($keys, array_keys($entries));
        }

        return $keys;
    }

    private function bootProject(string $directory, ?string $projectName = null): ApcuTestingKernel
    {
        $kernel = new ApcuTestingKernel($this->projectRoot.'/'.$directory, $projectName);
        $this->kernels[] = $kernel;
        $kernel->boot();
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $this->seeds[] = $kernel->getContainer()->getParameter('graphqlite.apcu_seed');
        }

        return $kernel;
    }
}
