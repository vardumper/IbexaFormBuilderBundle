<?php

declare(strict_types=1);

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Ibexa\AdminUi\Menu\MenuItemFactory;
use Ibexa\Contracts\AdminUi\Menu\MenuItemFactoryInterface;
use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Core\Repository\Repository;
use Ibexa\Contracts\Core\Repository\SearchService;
use Ibexa\Contracts\Core\Repository\UserService;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Repository\ContentService as ConcreteContentService;
use Ibexa\Core\Repository\SiteAccessAware\SearchService as ConcreteSearchService;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Fragment\FragmentHandler;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Environment;
use vardumper\IbexaFormBuilderBundle\Twig\FormExtension;
use vardumper\IbexaFormBuilderBundle\VardumperIbexaFormBuilderBundle;

/**
 * Boots a minimal Symfony kernel with the bundle and compiles the real container.
 * Guards against autowiring regressions (e.g. services referenced by a type
 * that is not autowirable in the consuming application).
 */
function bootFormBuilderKernel(): \Symfony\Component\DependencyInjection\ContainerInterface
{
    $baseDir = \sys_get_temp_dir() . '/ibexa_form_builder_test_' . \uniqid();

    $kernel = new class($baseDir) extends Kernel {
        public function __construct(private readonly string $baseDir)
        {
            parent::__construct('test', true);
        }

        public function getCacheDir(): string
        {
            return $this->baseDir . '/cache';
        }

        public function getLogDir(): string
        {
            return $this->baseDir . '/log';
        }

        public function registerBundles(): iterable
        {
            return [
                new FrameworkBundle(),
                new TwigBundle(),
                new VardumperIbexaFormBuilderBundle(),
            ];
        }

        public function registerContainerConfiguration(\Symfony\Component\Config\Loader\LoaderInterface $loader): void
        {
            $loader->load(static function (ContainerBuilder $container): void {
                $container->loadFromExtension('framework', [
                    'http_method_override' => false,
                    'php_errors' => ['log' => false],
                    'test' => true,
                ]);
                $container->loadFromExtension('twig', ['strict_variables' => true]);
                $container->loadFromExtension('vardumper_ibexa_form_builder', []);

                /**
                 * Stub the external services the bundle autowires, as provided by an Ibexa application:
                 * concrete classes registered as services, contracts aliased to them.
                 */
                $container->register(ConcreteContentService::class, ConcreteContentService::class)->setPublic(true);
                $container->setAlias(ContentService::class, ConcreteContentService::class);
                $container->register(ConcreteSearchService::class, ConcreteSearchService::class)->setPublic(true);
                $container->setAlias(SearchService::class, ConcreteSearchService::class);
                $container->setAlias(MenuItemFactoryInterface::class, MenuItemFactory::class);

                foreach ([
                    LocationService::class,
                    ContentTypeService::class,
                    Repository::class,
                    PermissionResolver::class,
                    UserService::class,
                    MenuItemFactory::class,
                    EventDispatcherInterface::class,
                    TagAwareCacheInterface::class,
                    FormFactoryInterface::class,
                    MailerInterface::class,
                    Environment::class,
                    EntityManagerInterface::class,
                    ManagerRegistry::class,
                    ConfigResolverInterface::class,
                ] as $class) {
                    $container->register($class, $class)->setPublic(true);
                }
            });
        }
    };

    /** FrameworkBundle::boot() registers a global error handler — restore the previous one so the test stays clean. */
    $previousHandler = set_exception_handler(static fn () => null);
    try {
        $kernel->boot();
    } finally {
        set_exception_handler($previousHandler);
    }

    return $kernel->getContainer();
}

it('compiles the container with the render_form() extension wired to fragment.handler', function (): void {
    $container = bootFormBuilderKernel();

    /** @var \Symfony\Component\DependencyInjection\ContainerInterface $container */
    $container = $container->get('test.service_container');

    $twig = $container->get('twig');
    $formExtension = null;
    foreach ($twig->getExtensions() as $extension) {
        if ($extension instanceof FormExtension) {
            $formExtension = $extension;
        }
    }

    expect($formExtension)->toBeInstanceOf(FormExtension::class);

    $reflection = new \ReflectionProperty(FormExtension::class, 'fragmentHandler');
    $fragmentHandler = $reflection->getValue($formExtension);

    expect($fragmentHandler)->toBeInstanceOf(FragmentHandler::class);
});
