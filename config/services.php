
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */
    'whatsapp' => [
        'enabled' => env('ENABLE_WHATSAPP', false),
        'driver'  => env('WHATSAPP_DRIVER', 'evolution'),
        'api_url' => env('WHATSAPP_API_URL', ''),
        'token'   => env('WHATSAPP_API_TOKEN', ''),
    ],

    'evolution' => [
        'url'      => env('EVOLUTION_API_URL', ''),
        'key'      => env('EVOLUTION_API_KEY', ''),
        'instance' => env('EVOLUTION_API_INSTANCE', ''),
    ],

    // Emails autorizados a carregar saldo de WhatsApp (separados por vírgula em
    // SUPER_ADMIN_EMAILS no .env). Clientes com role Administrador continuam a
    // ver o extrato, mas só estes emails conseguem registar um carregamento.
    'super_admin_emails' => array_filter(array_map(
        'trim',
        explode(',', env('SUPER_ADMIN_EMAILS', ''))
    )),

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Token secreto para o endpoint de auto-actualização de IP das routers MikroTik.
    // Definir MIKROTIK_IP_UPDATE_SECRET no .env. Usar: openssl rand -hex 24
    'mikrotik_ip_update' => [
        'secret' => env('MIKROTIK_IP_UPDATE_SECRET', ''),
    ],

    // Integração MikroTik (RouterOS API)
    'mikrotik' => [
        'host'            => env('MIKROTIK_HOST', ''),
        'port'            => env('MIKROTIK_PORT', 8728),
        'username'        => env('MIKROTIK_USER', 'admin'),
        'password'        => env('MIKROTIK_PASSWORD', ''),
        'user_prefix'     => env('MIKROTIK_USER_PREFIX', ''),
        'default_profile' => env('MIKROTIK_DEFAULT_PROFILE', 'default'),
    ],

    // Integração com a loja (Storefront)
    // Usado pelo dashboard do SG para montar o link do painel da loja
    'sg' => [
        // URL pública da loja; por padrão, usa LOJA_URL do .env
        'loja_url' => env('LOJA_URL', 'http://127.0.0.1:8001'),

        // Token partilhado com a loja para acesso ao /admin
        // Deve ser igual ao SG_LOJA_ADMIN_TOKEN definido na .env da loja
        'admin_token' => env('SG_LOJA_ADMIN_TOKEN', ''),
    ],

];
