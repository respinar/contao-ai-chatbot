<?php

declare(strict_types=1);

use Contao\DC_File;

$GLOBALS['TL_DCA']['tl_ai_chatbot'] = [
    'config' => [
        'dataContainer' => DC_File::class,
        'closed' => true,
    ],
    'palettes' => [
        'default' => '{aiChatbot_legend},aiChatbotTitle,aiChatbotEnabled;'
            . '{openAi_legend},aiChatbotModel,aiChatbotOpenAiKey,aiChatbotInstructions',
    ],
    'fields' => [
        'aiChatbotTitle' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 100, 'tl_class' => 'w50'],
        ],
        'aiChatbotEnabled' => [
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50 m12'],
        ],
        'aiChatbotModel' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'nospace' => true, 'tl_class' => 'w50'],
        ],
        'aiChatbotOpenAiKey' => [],
        'aiChatbotInstructions' => [
            'inputType' => 'textarea',
            'eval' => ['maxlength' => 2000, 'tl_class' => 'clr long'],
        ],
    ],
];
