<?php

declare(strict_types=1);

/*
 * This file is part of Contao AI Chatbot Bundle.
 *
 * (c) Hamid Peywasti
 *
 * @license MIT
 */

namespace Respinar\AiChatbotBundle\Service\AI;

interface AiProviderInterface
{
    /**
     * @param list<array{role: string, content: string}> $messages
     */
    public function generateResponse(array $messages): string;
}
