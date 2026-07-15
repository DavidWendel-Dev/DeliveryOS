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

    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'key' => env('SUPABASE_ANON_KEY'),
        'schema' => env('SUPABASE_SCHEMA', 'public'),
    ],

    'evolution_whatsapp' => [
        'enabled' => (bool) env('EVOLUTION_WHATSAPP_ENABLED', false),
        'base_url' => env('EVOLUTION_API_BASE_URL'),
        'api_key' => env('EVOLUTION_API_KEY'),
        'instance' => env('EVOLUTION_API_INSTANCE'),
        'instance_prefix' => env('EVOLUTION_API_INSTANCE_PREFIX', 'deliveryos_'),
        'send_text_path' => env('EVOLUTION_API_SEND_TEXT_PATH', '/message/sendText/{instance}'),
        'instance_create_path' => env('EVOLUTION_API_INSTANCE_CREATE_PATH', '/instance/create'),
        'instance_connect_path' => env('EVOLUTION_API_INSTANCE_CONNECT_PATH', '/instance/connect/{instance}'),
        'connection_state_path' => env('EVOLUTION_API_CONNECTION_STATE_PATH', '/instance/connectionState/{instance}'),
        'instance_logout_path' => env('EVOLUTION_API_INSTANCE_LOGOUT_PATH', '/instance/logout/{instance}'),
        'webhook_set_path' => env('EVOLUTION_API_WEBHOOK_SET_PATH', '/webhook/set/{instance}'),
        'inbound_webhook_url' => env('EVOLUTION_INBOUND_WEBHOOK_URL'),
        'webhook_secret' => env('EVOLUTION_WEBHOOK_SECRET'),
        'timeout' => (int) env('EVOLUTION_API_TIMEOUT', 10),
        'max_messages_per_hour' => (int) env('EVOLUTION_API_MAX_MESSAGES_PER_HOUR', 120),
    ],

    'focus_nfe' => [
        'base_url' => env('FOCUS_NFE_BASE_URL', 'https://api.focusnfe.com.br/v2'),
        'ambiente' => env('FOCUS_NFE_AMBIENTE', 'homologacao'),
        'token_homologacao' => env('FOCUS_NFE_TOKEN_HOMOLOGACAO'),
        'token_producao' => env('FOCUS_NFE_TOKEN_PRODUCAO'),
        'timeout' => (int) env('FOCUS_NFE_TIMEOUT', 20),
        'cancel_justificativa' => env('FOCUS_NFE_CANCEL_JUSTIFICATIVA', 'Cancelamento solicitado pelo emitente.'),
    ],

    'mercadopago' => [
        'client_id' => env('MP_CLIENT_ID'),
        'client_secret' => env('MP_CLIENT_SECRET'),
        'oauth_authorize_url' => env('MP_OAUTH_AUTHORIZE_URL', 'https://auth.mercadopago.com.br/authorization'),
        'oauth_token_url' => env('MP_OAUTH_TOKEN_URL', 'https://api.mercadopago.com/oauth/token'),
        'timeout' => (int) env('MP_TIMEOUT', 20),
    ],

    'stripe_connect' => [
        'client_id' => env('STRIPE_CONNECT_CLIENT_ID'),
        'secret_key' => env('STRIPE_SECRET'),
        'timeout' => (int) env('STRIPE_TIMEOUT', 20),
    ],

    'mapbox' => [
        'access_token' => env('MAPBOX_ACCESS_TOKEN'),
        'geocoding_url' => env('MAPBOX_GEOCODING_URL', 'https://api.mapbox.com/geocoding/v5/mapbox.places'),
        'directions_url' => env('MAPBOX_DIRECTIONS_URL', 'https://api.mapbox.com/directions/v5/mapbox/driving'),
        'timeout' => (int) env('MAPBOX_TIMEOUT', 12),
    ],

];
