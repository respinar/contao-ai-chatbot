<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Tests;

use Contao\CoreBundle\Config\Loader\XliffFileLoader;
use Contao\CoreBundle\ContaoCoreBundle;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\DC_File;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Routing\RoutingPluginInterface;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Respinar\AiChatbotBundle\RespinarAiChatbotBundle;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Component\HttpFoundation\Request;

#[BackupGlobals(true)]
final class BundleTest extends TestCase
{
    public function testManagerRegistration(): void
    {
        $composer = json_decode(file_get_contents(__DIR__ . '/../composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $plugin = new $composer['extra']['contao-manager-plugin']();
        self::assertInstanceOf(RoutingPluginInterface::class, $plugin);

        [$bundle] = $plugin->getBundles($this->createStub(ParserInterface::class));
        self::assertSame(RespinarAiChatbotBundle::class, $bundle->getName());
        self::assertSame([ContaoCoreBundle::class], $bundle->getLoadAfter());
    }

    public function testChatRouteUsesContaoSettings(): void
    {
        $kernel = new TestKernel('test', true);
        $kernel->boot();

        try {
            $framework = $this->getMockBuilder(ContaoFramework::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['initialize'])
                ->getMock();
            $kernel->getContainer()->set(ContaoFramework::class, $framework);
            $settings = $kernel->getContainer()->get('test.service_container')->get(ChatbotSettings::class);

            $GLOBALS['TL_CONFIG'] = [];
            self::assertSame('', $settings->getTitle());
            self::assertSame('', $settings->getModel());
            self::assertSame('', $settings->getInstructions());
            $path = '/_ai-chatbot/message';
            self::assertSame(404, $kernel->handle(Request::create($path, 'POST'))->getStatusCode());

            $GLOBALS['TL_CONFIG'] = [
                'aiChatbotEnabled' => 1,
                'aiChatbotModel' => 'example-model',
                'aiChatbotInstructions' => ' Answer briefly. ',
            ];
            self::assertSame('example-model', $settings->getModel());
            self::assertSame('Answer briefly.', $settings->getInstructions());
            self::assertSame(415, $kernel->handle(Request::create($path, 'POST'))->getStatusCode());

            $post = static fn (string $body) => $kernel->handle(Request::create(
                $path,
                'POST',
                server: ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '192.0.2.1'],
                content: $body,
            ));
            self::assertSame(400, $post('{')->getStatusCode());
            self::assertSame(400, $post('{"message":"   "}')->getStatusCode());
            self::assertSame(400, $post('{"message":[]}')->getStatusCode());
            self::assertSame(400, $post(json_encode(['message' => str_repeat('a', 2001)]))->getStatusCode());
            self::assertSame(413, $post(str_repeat('a', 16385))->getStatusCode());
            $kernel->getContainer()->get('test.service_container')
                ->get('limiter.respinar_ai_chatbot')->create('192.0.2.1')->reset();
            self::assertSame(503, $post('{"message":"Hello"}')->getStatusCode());
            $router = $kernel->getContainer()->get('router');
            $route = $router->getRouteCollection()->get('respinar_ai_chatbot_message');
            self::assertSame(['POST'], $route->getMethods());
            self::assertSame('frontend', $route->getDefault('_scope'));
        } finally {
            $kernel->shutdown();
        }
    }

    public function testChatbotHasItsOwnBackendModule(): void
    {
        require __DIR__ . '/../contao/config/config.php';
        $module = $GLOBALS['BE_MOD']['system']['ai_chatbot'];
        self::assertSame(['tl_ai_chatbot'], $module['tables']);
        self::assertFalse($module['disablePermissionChecks'] ?? false);

        require __DIR__ . '/../contao/dca/tl_ai_chatbot.php';
        $settings = $GLOBALS['TL_DCA']['tl_ai_chatbot'];
        self::assertSame(DC_File::class, $settings['config']['dataContainer']);
        self::assertSame(
            '{aiChatbot_legend},aiChatbotTitle,aiChatbotEnabled;{openAi_legend},aiChatbotModel,aiChatbotOpenAiKey,aiChatbotInstructions',
            $settings['palettes']['default'],
        );
        self::assertSame('text', $settings['fields']['aiChatbotTitle']['inputType']);
        self::assertSame('checkbox', $settings['fields']['aiChatbotEnabled']['inputType']);
        self::assertSame('text', $settings['fields']['aiChatbotModel']['inputType']);
        self::assertSame('textarea', $settings['fields']['aiChatbotInstructions']['inputType']);
    }

    public function testSettingsTranslations(): void
    {
        $loader = new XliffFileLoader(dirname(__DIR__), true);

        foreach (['en', 'fa'] as $language) {
            $GLOBALS['TL_LANG'] = [];
            $loader->load(dirname(__DIR__) . "/contao/languages/$language/modules.xlf", $language);
            self::assertNotEmpty($GLOBALS['TL_LANG']['MOD']['ai_chatbot'][0]);
            self::assertNotEmpty($GLOBALS['TL_LANG']['MOD']['ai_chatbot'][1]);
            $loader->load(dirname(__DIR__) . "/contao/languages/$language/tl_ai_chatbot.xlf", $language);

            $labels = $GLOBALS['TL_LANG']['tl_ai_chatbot'];
            self::assertNotEmpty($labels['aiChatbot_legend']);
            self::assertNotEmpty($labels['openAi_legend']);
            foreach (['aiChatbotTitle', 'aiChatbotEnabled', 'aiChatbotModel', 'aiChatbotOpenAiKey', 'aiChatbotInstructions'] as $field) {
                self::assertNotEmpty($labels[$field][0]);
                self::assertNotEmpty($labels[$field][1]);
            }
        }
    }
}
