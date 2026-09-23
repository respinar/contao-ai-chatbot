<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Service\AI;

use Respinar\AiChatbotBundle\Service\ChatbotSettings;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class OpenAiProvider implements AiProviderInterface
{
    public function __construct(
        private HttpClientInterface $client,
        private OpenAiKeyStore $keys,
        private ChatbotSettings $settings,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->settings->getModel() && null !== $this->keys->get();
    }

    public function generateResponse(array $messages): string
    {
        $key = $this->keys->get();
        $model = $this->settings->getModel();

        if (null === $key || '' === $model) {
            throw new \RuntimeException('OpenAI is not configured.');
        }

        $payload = [
            'model' => $model,
            'input' => $messages,
            'store' => false,
            'max_output_tokens' => 1024,
        ];
        $instructions = $this->settings->getInstructions();
        if ('' !== $instructions) {
            $payload['instructions'] = $instructions;
        }

        try {
            $response = $this->client->request('POST', 'https://api.openai.com/v1/responses', [
                'auth_bearer' => $key,
                'json' => $payload,
                'max_redirects' => 0,
                'max_duration' => 25,
                'extra' => ['trace_content' => false],
            ])->toArray();
        } catch (ExceptionInterface) {
            // Provider error bodies can include sensitive request details.
            throw new \RuntimeException('OpenAI request failed.');
        }

        $parts = [];
        if ('completed' === ($response['status'] ?? null) && is_array($response['output'] ?? null)) {
            foreach ($response['output'] as $item) {
                if ('message' !== ($item['type'] ?? null) || !is_array($item['content'] ?? null)) {
                    continue;
                }

                foreach ($item['content'] as $part) {
                    if ('output_text' === ($part['type'] ?? null) && is_string($part['text'] ?? null)) {
                        $parts[] = $part['text'];
                    }
                }
            }
        }

        $reply = trim(implode("\n", $parts));
        if ('' === $reply) {
            throw new \RuntimeException('OpenAI returned no completed text.');
        }

        return $reply;
    }
}
