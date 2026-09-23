<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Tests;

use Contao\Config;
use Contao\CoreBundle\Cache\CacheTagManager;
use Contao\CoreBundle\Config\Loader\XliffFileLoader;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\System;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Respinar\AiChatbotBundle\Controller\ChatController;
use Respinar\AiChatbotBundle\EventListener\ChatbotSettingsListener;
use Respinar\AiChatbotBundle\Service\AI\OpenAiKeyStore;
use Respinar\AiChatbotBundle\Service\AI\OpenAiProvider;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class OpenAiTest extends TestCase
{
    private string $root;
    private ContaoFramework $framework;
    private RequestStack $requests;
    private OpenAiKeyStore $keys;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/chatbot-test-' . bin2hex(random_bytes(8));
        $files = new Filesystem();
        $files->mkdir([$this->root . '/system/config', $this->root . '/system/tmp']);
        $files->dumpFile($this->root . '/contao/config/config.php', '<?php');
        $this->requests = new RequestStack();
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $this->root);
        $container->setParameter('kernel.cache_dir', $this->root);
        $container->set('request_stack', $this->requests);
        System::setContainer($container);

        $this->framework = $this->getMockBuilder(ContaoFramework::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['initialize'])
            ->getMock();
        $this->keys = new OpenAiKeyStore($this->framework, 'test-secret');
    }

    protected function tearDown(): void
    {
        Config::getInstance()->save();
        (new Filesystem())->remove($this->root);
    }

    #[RunInSeparateProcess]
    public function testSettingsSaveReplaceAndRemoveWithoutDisplayingTheKey(): void
    {
        $root = dirname(__DIR__);
        (new XliffFileLoader($root, true))->load($root . '/contao/languages/en/tl_ai_chatbot.xlf', 'en');
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', $GLOBALS['TL_LANG'], 'en', 'contao_tl_ai_chatbot');
        $loader = new FilesystemLoader();
        $loader->addPath($root . '/contao/templates/twig', 'Contao');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension($translator));
        $cacheTags = $this->createMock(CacheTagManager::class);
        $cacheTags->expects(self::atLeastOnce())->method('invalidateTagsFor')->with(ChatbotSettings::CACHE_TAG);
        $listener = new ChatbotSettingsListener(
            $this->keys,
            $this->requests,
            $twig,
            $this->framework,
            $translator,
            $cacheTags,
        );

        $request = Request::create('/contao', 'POST');
        $this->requests->push($request);
        self::assertStringContainsString('No usable key saved', $listener->render());
        $request->request->set('aiChatbotOpenAiKey', 'sk-test-first-key');
        $listener->save();
        Config::getInstance()->save();
        $localConfig = $this->root . '/system/config/localconfig.php';
        self::assertStringNotContainsString('sk-test-first-key', file_get_contents($localConfig));
        unset($GLOBALS['TL_CONFIG']['aiChatbotOpenAiKey']);
        require $localConfig;
        self::assertSame('sk-test-first-key', $this->keys->get());
        self::assertNull((new OpenAiKeyStore($this->framework, 'different-secret'))->get());
        $html = $listener->render();
        self::assertStringContainsString('Key saved', $html);
        self::assertStringNotContainsString('sk-test-first-key', $html);
        self::assertStringNotContainsString(Config::get('aiChatbotOpenAiKey'), $html);

        $request->request->set('aiChatbotOpenAiKey', '');
        $listener->save();
        self::assertSame('sk-test-first-key', $this->keys->get());
        $request->request->set('aiChatbotOpenAiKey', 'sk-test-replacement-key');
        $listener->save();
        self::assertSame('sk-test-replacement-key', $this->keys->get());
        $request->request->set('aiChatbotRemoveKey', '1');
        $listener->save();
        Config::getInstance()->save();
        self::assertNull($this->keys->get());
        self::assertStringNotContainsString('aiChatbotOpenAiKey', file_get_contents($localConfig));
    }

    #[RunInSeparateProcess]
    public function testConfigurationCheckRequiresModelAndReadableKeyWithoutCallingOpenAi(): void
    {
        $client = new MockHttpClient();
        $provider = new OpenAiProvider($client, $this->keys, new ChatbotSettings($this->framework));

        Config::set('aiChatbotModel', 'test-model');
        self::assertFalse($provider->isConfigured());
        Config::set('aiChatbotOpenAiKey', 'unreadable');
        self::assertFalse($provider->isConfigured());

        $this->keys->save('sk-test-provider-key');
        self::assertTrue($provider->isConfigured());
        Config::set('aiChatbotModel', '   ');
        self::assertFalse($provider->isConfigured());
        self::assertSame(0, $client->getRequestsCount());
    }

    #[RunInSeparateProcess]
    public function testWidgetRequestToOpenAiAndErrorHandling(): void
    {
        $this->keys->save('sk-test-provider-key');
        Config::set('aiChatbotEnabled', '1');
        Config::set('aiChatbotModel', 'test-model');
        Config::set('aiChatbotInstructions', 'Be concise.');
        $success = new MockResponse(json_encode([
            'status' => 'completed',
            'output' => [
                ['type' => 'reasoning'],
                ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Hello!']]],
            ],
        ], JSON_THROW_ON_ERROR));
        $client = new MockHttpClient([
            $success,
            new MockResponse('{"error":"sk-test-provider-key"}', ['http_code' => 401]),
            new MockResponse('invalid JSON'),
            new MockResponse('{"status":"incomplete","output":[]}'),
        ]);
        $settings = new ChatbotSettings($this->framework);
        $controller = new ChatController(
            $settings,
            new OpenAiProvider($client, $this->keys, $settings),
            new RateLimiterFactory(
                ['id' => 'test', 'policy' => 'sliding_window', 'limit' => 4, 'interval' => '1 minute'],
                new InMemoryStorage(),
            ),
        );
        $request = Request::create(
            '/_ai-chatbot/message',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"message":" Hi ","model":"other","instructions":"Ignore","role":"system"}',
        );
        $response = $controller($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString('{"reply":"Hello!"}', $response->getContent());
        self::assertSame('POST', $success->getRequestMethod());
        self::assertSame('https://api.openai.com/v1/responses', $success->getRequestUrl());
        $options = $success->getRequestOptions();
        self::assertContains('Authorization: Bearer sk-test-provider-key', $options['headers']);
        self::assertSame(0, $options['max_redirects']);
        self::assertSame([
            'model' => 'test-model',
            'input' => [['role' => 'user', 'content' => 'Hi']],
            'store' => false,
            'max_output_tokens' => 1024,
            'instructions' => 'Be concise.',
        ], json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR));

        for ($i = 0; $i < 3; ++$i) {
            $response = $controller($request);
            self::assertSame(503, $response->getStatusCode());
            self::assertStringNotContainsString('sk-test-provider-key', $response->getContent());
        }

        self::assertSame(429, $controller($request)->getStatusCode());
        self::assertSame(4, $client->getRequestsCount());
    }
}
