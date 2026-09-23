<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Service;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;

final readonly class ChatbotSettings
{
    public const string CACHE_TAG = 'respinar.ai_chatbot.settings';

    public function __construct(private ContaoFramework $framework)
    {
    }

    public function isEnabled(): bool
    {
        return '1' === $this->get('aiChatbotEnabled');
    }

    public function getTitle(): string
    {
        return $this->get('aiChatbotTitle');
    }

    public function getModel(): string
    {
        return $this->get('aiChatbotModel');
    }

    public function getInstructions(): string
    {
        return $this->get('aiChatbotInstructions');
    }

    private function get(string $key): string
    {
        $this->framework->initialize();

        return trim((string) $this->framework->getAdapter(Config::class)->get($key));
    }
}
