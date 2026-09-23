<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\EventListener;

use Contao\CoreBundle\Cache\CacheTagManager;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Message;
use Respinar\AiChatbotBundle\Service\AI\OpenAiKeyStore;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

final readonly class ChatbotSettingsListener
{
    public function __construct(
        private OpenAiKeyStore $keys,
        private RequestStack $requests,
        private Environment $twig,
        private ContaoFramework $framework,
        private TranslatorInterface $translator,
        private CacheTagManager $cacheTags,
    ) {
    }

    #[AsCallback(table: 'tl_ai_chatbot', target: 'fields.aiChatbotOpenAiKey.input_field')]
    public function render(): string
    {
        return $this->twig->render('@Contao/backend/ai_chatbot_key.html.twig', [
            'configured' => null !== $this->keys->get(),
        ]);
    }

    // Bypass DC_File's normal change log, which includes the old and new field values.
    #[AsCallback(table: 'tl_ai_chatbot', target: 'config.onsubmit')]
    public function save(): void
    {
        $this->cacheTags->invalidateTagsFor(ChatbotSettings::CACHE_TAG);

        $form = $this->requests->getCurrentRequest()->request;
        $key = trim($form->getString('aiChatbotOpenAiKey'));
        $form->remove('aiChatbotOpenAiKey');

        if ('' === $key) {
            if ($form->getBoolean('aiChatbotRemoveKey')) {
                $this->keys->save(null);
            }

            return;
        }

        if (!preg_match('/\Ask-[a-zA-Z0-9_-]{10,509}\z/', $key)) {
            $this->framework->getAdapter(Message::class)->addError(
                $this->translator->trans('tl_ai_chatbot.aiChatbotKeyInvalid', [], 'contao_tl_ai_chatbot'),
            );

            return;
        }

        $this->keys->save($key);
    }
}
