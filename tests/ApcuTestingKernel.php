<?php

namespace TheCodingMachine\GraphQLite\Bundle\Tests;

use stdClass;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use TheCodingMachine\GraphQLite\Bundle\Tests\ApcuFixtures\ProjectController;

final class ApcuTestingKernel extends GraphQLiteTestingKernel
{
    public function __construct(private string $projectDir, private ?string $projectName = null)
    {
        parent::__construct(debug: false, controllersNamespace: [__NAMESPACE__.'\\ApcuFixtures\\']);
    }

    public function getProjectDir(): string
    {
        return $this->projectDir;
    }

    public function configureContainer(ContainerBuilder $c, LoaderInterface $loader): void
    {
        parent::configureContainer($c, $loader);
        $c->register(ProjectController::class);
        if ($this->projectName !== null) {
            $c->register(stdClass::class, stdClass::class)->setPublic(false)->setProperty('name', $this->projectName);
        }
    }

    public function process(ContainerBuilder $container): void
    {
        parent::process($container);
        $container->setParameter(
            'graphqlite.tests.apcu_namespace',
            $container->getDefinition('graphqlite.apcucache')->getArgument(0)
        );
    }
}
