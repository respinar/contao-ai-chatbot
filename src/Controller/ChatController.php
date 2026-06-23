<?php

declare(strict_types=1);

/*
 * This file is part of Contao AI Chatbot Bundle.
 *
 * (c) Hamid Peywasti
 *
 * @license MIT
 */

namespace Respinar\AiChatbotBundle\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/_ai-chatbot/message', name: 'respinar_ai_chatbot_message', methods: ['POST'])]
class ChatController
{
    public function __invoke(Request $request): JsonResponse
    {
        // TODO: Validate the request, resolve the conversation and call the chat service.
        return new JsonResponse([
            'error' => 'The AI chatbot endpoint is not implemented yet.',
        ], JsonResponse::HTTP_NOT_IMPLEMENTED);
    }
}
