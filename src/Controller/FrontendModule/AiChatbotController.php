<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Respinar\AiChatbotBundle\Service\AI\AiProviderInterface;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AsFrontendModule(type: 'ai_chatbot', template: 'frontend_module/ai_chatbot')]
final class AiChatbotController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly ChatbotSettings $settings,
        private readonly AiProviderInterface $provider,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $this->tagResponse(ChatbotSettings::CACHE_TAG);

        if (!$this->settings->isEnabled()) {
            return new Response();
        }

        $template->set('searchable', false);
        $template->set('chatbot_configured', $this->provider->isConfigured());
        $template->set('chatbot_title', $this->settings->getTitle());

        return $template->getResponse();
    }
}
