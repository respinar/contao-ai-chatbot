<?php

declare(strict_types=1);

/*
 * This file is part of Contao AI Chatbot Bundle.
 *
 * (c) Hamid Peywasti
 *
 * @license MIT
 */

namespace Respinar\AiChatbotBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class RespinarAiChatbotBundle extends AbstractBundle
{
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->extension('framework', [
            'rate_limiter' => [
                'respinar_ai_chatbot' => [
                    'policy' => 'sliding_window',
                    'limit' => 10,
                    'interval' => '1 minute',
                ],
            ],
        ]);
    }

    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import('../config/services.yaml');
    }
}
