<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Tests;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Respinar\AiChatbotBundle\ContaoManager\Plugin;
use Respinar\AiChatbotBundle\RespinarAiChatbotBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\RouteCollection;
use Twig\Environment;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function getProjectDir(): string
    {
        return dirname(__DIR__) . '/var/test-project';
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new RespinarAiChatbotBundle();
    }

    private function configureContainer(ContainerBuilder $container): void
    {
        $container->loadFromExtension('framework', [
            'test' => true,
            'secret' => 'test-only',
            'translator' => ['enabled' => true],
        ]);
        $container->register(Environment::class)->setSynthetic(true)->setPublic(true);

        // The test kernel does not boot Contao's full application stack.
        foreach (AbstractFrontendModuleController::getSubscribedServices() as $id => $class) {
            if (str_starts_with($id, 'contao.')) {
                $container->register($class)->setSynthetic(true)->setPublic(true);
            }
        }
    }

    public function loadRoutes(LoaderInterface $loader): RouteCollection
    {
        return (new Plugin())->getRouteCollection($loader->getResolver(), $this);
    }
}
