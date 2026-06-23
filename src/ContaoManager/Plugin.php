<?php

declare(strict_types=1);

/*
 * This file is part of Contao AI Chatbot Bundle.
 *
 * (c) Hamid Peywasti
 *
 * @license MIT
 */

namespace Respinar\AiChatbotBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundleConfig;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Respinar\AiChatbotBundle\RespinarAiChatbotBundle;

class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(RespinarAiChatbotBundle::class)
                ->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }
}
