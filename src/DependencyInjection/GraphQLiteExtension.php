<?php


namespace TheCodingMachine\GraphQLite\Bundle\DependencyInjection;


use GraphQL\Error\DebugFlag;
use GraphQL\Server\ServerConfig;
use GraphQL\Type\Definition\ObjectType;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryInterface;
use function array_map;
use function rtrim;

class GraphQLiteExtension extends Extension
{

    public function getAlias(): string
    {
        return 'graphqlite';
    }

    /**
     * Loads a specific configuration.
     *
     * @param mixed[] $configs
     * @throws \Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__.'/../Resources/config/container'));

        if (!isset($config['namespace'])) {
            $config['namespace'] = [];
        }
        \assert(\is_array($config['namespace']));
        if (isset($config['namespace']['controllers'])) {
            $controllers = $config['namespace']['controllers'];
            if (!is_array($controllers)) {
                $controllers = [ $controllers ];
            }

            $namespaceController = array_map(
                function($namespace): string {
                    \assert(\is_string($namespace));

                    return rtrim($namespace, '\\');
                },
                $controllers
            );
        } else {
            $namespaceController = [];
        }

        \assert(\is_array($config['namespace']));
        if (isset($config['namespace']['types'])) {
            $types = $config['namespace']['types'];
            if (!is_array($types)) {
                $types = [ $types ];
            }
            $namespaceType = array_map(
                function($namespace): string {
                    \assert(\is_string($namespace));

                    return rtrim($namespace, '\\');
                },
                $types
            );
        } else {
            $namespaceType = [];
        }

        if (!isset($config['schema'])) {
            $config['schema'] = [];
        }
        \assert(\is_array($config['schema']));
        $autoReload = $container->getParameterBag()->resolveValue($config['schema']['auto_reload'] ?? '%kernel.debug%');

        if (!isset($config['security'])) {
            $config['security'] = [];
        }
        \assert(\is_array($config['security']));
        $enableLogin = $config['security']['enable_login'] ?? 'auto';
        $enableMe = $config['security']['enable_me'] ?? 'auto';

        $container->setParameter('graphqlite.namespace.controllers', $namespaceController);
        $container->setParameter('graphqlite.namespace.types', $namespaceType);
        $container->setParameter('graphqlite.schema.auto_reload', (bool) $autoReload);
        $container->setParameter('graphqlite.security.enable_login', $enableLogin);
        $container->setParameter('graphqlite.security.enable_me', $enableMe);
        $container->setParameter('graphqlite.security.disableIntrospection', !($config['security']['introspection'] ?? true));
        $container->setParameter('graphqlite.security.maximum_query_complexity', $config['security']['maximum_query_complexity'] ?? null);
        $container->setParameter('graphqlite.security.maximum_query_depth', $config['security']['maximum_query_depth'] ?? null);
        $container->setParameter('graphqlite.security.firewall_name', $config['security']['firewall_name'] ?? 'main');

        // Projects served by the same PHP process share APCu. Use the same inputs as Symfony's default cache pool seed.
        $container->setParameter('graphqlite.apcu_seed', ContainerBuilder::hash([
            $container->getParameter('kernel.project_dir'),
            $container->getParameter('kernel.container_class'),
        ]));

        $loader->load('graphqlite.php');

        $definition = $container->getDefinition(ServerConfig::class);
        if (isset($config['debug']) && \is_array($config['debug'])) {
            /** @var array<string, int> $configDebug */
            $configDebug = $config['debug'];

            $debugCode = $this->toDebugCode($configDebug);
        } else {
            $debugCode = DebugFlag::RETHROW_UNSAFE_EXCEPTIONS;
        }

        $definition->addMethodCall('setDebugFlag', [$debugCode]);

        $container->registerForAutoconfiguration(ObjectType::class)
            ->addTag('graphql.output_type');
        $container->registerForAutoconfiguration(RootTypeMapperFactoryInterface::class)
            ->addTag('graphql.root_type_mapper_factory');
    }

    /**
     * @param array<string, int> $debug
     * @return int
     */
    private function toDebugCode(array $debug): int
    {
        $code = 0;
        $code |= ($debug['INCLUDE_DEBUG_MESSAGE'] ?? 0)*DebugFlag::INCLUDE_DEBUG_MESSAGE;
        $code |= ($debug['INCLUDE_TRACE'] ?? 0)*DebugFlag::INCLUDE_TRACE;
        $code |= ($debug['RETHROW_INTERNAL_EXCEPTIONS'] ?? 0)*DebugFlag::RETHROW_INTERNAL_EXCEPTIONS;
        $code |= ($debug['RETHROW_UNSAFE_EXCEPTIONS'] ?? 0)*DebugFlag::RETHROW_UNSAFE_EXCEPTIONS;
        return $code;
    }
}
