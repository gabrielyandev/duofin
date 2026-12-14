<?php

return [
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:contato@gabrielyandev.com.br'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'storage_path' => storage_path('app/private/vapid.json'),
    ],
];
