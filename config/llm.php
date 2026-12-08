<?php

return [
    'timeout_seconds' => 25,

    'providers' => [
        'gemini' => [
            'label' => 'Google Gemini',
            'driver' => 'gemini',
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'placeholder' => 'AIzaSy...',
        ],
        'openai' => [
            'label' => 'OpenAI',
            'driver' => 'openai_compatible',
            'base_url' => 'https://api.openai.com/v1',
            'placeholder' => 'sk-...',
        ],
        'claude' => [
            'label' => 'Anthropic Claude',
            'driver' => 'anthropic',
            'base_url' => 'https://api.anthropic.com/v1',
            'anthropic_version' => '2023-06-01',
            'placeholder' => 'sk-ant-...',
        ],
        'grok' => [
            'label' => 'xAI Grok',
            'driver' => 'openai_compatible',
            'base_url' => 'https://api.x.ai/v1',
            'placeholder' => 'xai-...',
        ],
    ],
];
