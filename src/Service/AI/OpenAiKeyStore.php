<?php

declare(strict_types=1);

namespace Respinar\AiChatbotBundle\Service\AI;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class OpenAiKeyStore
{
    private const string FIELD = 'aiChatbotOpenAiKey';

    private string $encryptionKey;

    public function __construct(
        private ContaoFramework $framework,
        #[\SensitiveParameter]
        #[Autowire('%kernel.secret%')]
        string $secret,
    ) {
        $this->encryptionKey = hash_hkdf('sha256', $secret, SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'respinar.ai_chatbot.openai');
    }

    public function get(): ?string
    {
        $this->framework->initialize();
        $encoded = $this->framework->getAdapter(Config::class)->get(self::FIELD);
        $data = is_string($encoded) ? base64_decode($encoded, true) : false;
        $length = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

        if (false === $data || strlen($data) <= $length + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return null;
        }

        $key = sodium_crypto_secretbox_open(substr($data, $length), substr($data, 0, $length), $this->encryptionKey);

        return false === $key ? null : $key;
    }

    public function save(#[\SensitiveParameter] ?string $key): void
    {
        $this->framework->initialize();
        $config = $this->framework->getAdapter(Config::class);
        if (null === $key) {
            $config->remove(self::FIELD);
            $config->set(self::FIELD, null);

            return;
        }

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $encoded = base64_encode($nonce . sodium_crypto_secretbox($key, $nonce, $this->encryptionKey));
        $config->persist(self::FIELD, $encoded);
        $config->set(self::FIELD, $encoded);
    }
}
