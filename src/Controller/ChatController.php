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

use Respinar\AiChatbotBundle\Service\AI\AiProviderInterface;
use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('/_ai-chatbot/message', name: 'respinar_ai_chatbot_message', defaults: ['_scope' => 'frontend'], methods: ['POST'])]
class ChatController
{
    public function __construct(
        private readonly ChatbotSettings $settings,
        private readonly AiProviderInterface $provider,
        #[Autowire(service: 'limiter.respinar_ai_chatbot')]
        private readonly RateLimiterFactoryInterface $limiter,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        if (!$this->settings->isEnabled()) {
            return new JsonResponse(['error' => 'Chat unavailable.'], JsonResponse::HTTP_NOT_FOUND);
        }

        if ('json' !== $request->getContentTypeFormat()) {
            return new JsonResponse(['error' => 'Expected JSON.'], JsonResponse::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        if (strlen($request->getContent()) > 16384) {
            return new JsonResponse(['error' => 'Request too large.'], JsonResponse::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        try {
            $message = $request->toArray()['message'] ?? null;
        } catch (JsonException) {
            $message = null;
        }

        if (!is_string($message) || '' === trim($message) || mb_strlen($message) > 2000) {
            return new JsonResponse(['error' => 'Invalid message.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $limit = $this->limiter->create($request->getClientIp())->consume();
        if (!$limit->isAccepted()) {
            return new JsonResponse(['error' => 'Too many requests.'], JsonResponse::HTTP_TOO_MANY_REQUESTS, [
                'Retry-After' => (string) max(1, $limit->getRetryAfter()->getTimestamp() - time()),
            ]);
        }

        try {
            $reply = $this->provider->generateResponse([['role' => 'user', 'content' => trim($message)]]);
        } catch (\RuntimeException) {
            return new JsonResponse(['error' => 'The chat service is currently unavailable.'], JsonResponse::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse(['reply' => $reply]);
    }
}
