<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Tests;

use Contao\CoreBundle\Cache\CacheTagManager;
use Contao\CoreBundle\Config\Loader\XliffFileLoader;
use Contao\CoreBundle\Config\ResourceFinder;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\CoreBundle\Twig\Loader\TemplateLocator;
use Contao\CoreBundle\Twig\Loader\ThemeNamespace;
use Contao\ModuleModel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Respinar\AiChatbotBundle\Controller\FrontendModule\AiChatbotController;
use Respinar\AiChatbotBundle\Service\AI\AiProviderInterface;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[BackupGlobals(true)]
final class FrontendModuleTest extends TestCase
{
    public function testModuleHasDiscoverableTemplateAndPalette(): void
    {
        $root = dirname(__DIR__);
        $class = new \ReflectionClass(AiChatbotController::class);
        $options = $class->getAttributes(AsFrontendModule::class)[0]->newInstance()->attributes;
        require $root . '/contao/dca/tl_module.php';
        self::assertArrayHasKey($options['type'], $GLOBALS['TL_DCA']['tl_module']['palettes']);

        $locator = new TemplateLocator(
            $root,
            new ResourceFinder(['chatbot' => $root . '/contao']),
            new ThemeNamespace(),
            $this->createStub(Connection::class),
        );
        $templates = [];
        foreach ($locator->findResourcesPaths()['chatbot'] as $directory) {
            $templates += $locator->findTemplates($directory);
        }
        self::assertArrayHasKey($options['template'] . '.html.twig', $templates);
    }

    public function testModuleChecksProviderConfigurationOnlyWhenEnabled(): void
    {
        $framework = $this->getMockBuilder(ContaoFramework::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['initialize'])
            ->getMock();
        $provider = $this->createMock(AiProviderInterface::class);
        $provider->expects(self::exactly(2))->method('isConfigured')->willReturn(false, true);
        $provider->expects(self::never())->method('generateResponse');
        $controller = new AiChatbotController(new ChatbotSettings($framework), $provider);
        $tags = $this->createMock(CacheTagManager::class);
        $tags->expects(self::exactly(3))->method('tagWith')->with(ChatbotSettings::CACHE_TAG);
        $container = new ContainerBuilder();
        $container->set('contao.cache.tag_manager', $tags);
        $controller->setContainer($container);

        $render = new \ReflectionMethod($controller, 'getResponse');
        $template = new FragmentTemplate('frontend_module/ai_chatbot', static fn (): Response => new Response('widget'));
        $model = $this->createStub(ModuleModel::class);
        $request = Request::create('/');

        $GLOBALS['TL_CONFIG'] = [];
        self::assertSame('', $render->invoke($controller, $template, $model, $request)->getContent());

        $GLOBALS['TL_CONFIG']['aiChatbotEnabled'] = '1';
        $GLOBALS['TL_CONFIG']['aiChatbotTitle'] = '  Ask us  ';
        self::assertSame('widget', $render->invoke($controller, $template, $model, $request)->getContent());
        self::assertFalse($template->get('searchable'));
        self::assertSame('Ask us', $template->get('chatbot_title'));
        self::assertFalse($template->get('chatbot_configured'));

        $render->invoke($controller, $template, $model, $request);
        self::assertTrue($template->get('chatbot_configured'));
    }

    public function testWidgetTranslations(): void
    {
        $root = dirname(__DIR__);
        $loader = new XliffFileLoader($root, true);
        $template = file_get_contents($root . '/contao/templates/twig/frontend_module/ai_chatbot.html.twig');
        preg_match_all("/'MSC\.aiChatbot\.(\w+)'/", $template, $matches);
        self::assertNotEmpty($matches[1]);

        foreach (['en', 'fa'] as $language) {
            $GLOBALS['TL_LANG'] = [];
            $loader->load("$root/contao/languages/$language/modules.xlf", $language);
            $loader->load("$root/contao/languages/$language/default.xlf", $language);
            self::assertNotEmpty($GLOBALS['TL_LANG']['FMD']['ai_chatbot'][0]);
            foreach (array_unique($matches[1]) as $label) {
                self::assertNotEmpty($GLOBALS['TL_LANG']['MSC']['aiChatbot'][$label]);
            }
        }
    }
}
