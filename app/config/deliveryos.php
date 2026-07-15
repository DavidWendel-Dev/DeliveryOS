<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configurações centrais do DeliveryOS
    |--------------------------------------------------------------------------
    |
    | Este arquivo centraliza valores que antes estavam hardcoded pelo código.
    | Todos os valores podem ser sobrescritos via .env.
    |
    */

    'driver' => [
        // Percentual da taxa de entrega que vai para o motoboy.
        'earning_share' => (float) env('DRIVER_EARNING_SHARE', 0.90),
        // Ganho mínimo garantido por corrida, mesmo que a taxa seja menor.
        'earning_floor' => (float) env('DRIVER_EARNING_FLOOR', 6.50),
        // Após completar uma corrida, o driver continua online por padrão.
        'keep_online_after_run' => (bool) env('DRIVER_KEEP_ONLINE_AFTER_RUN', true),
        // Segundos que uma oferta de corrida permanece disponível antes de expirar visualmente na PWA.
        'offer_ttl_seconds' => (int) env('DRIVER_OFFER_TTL', 120),
        // Duração máxima (dias) de uma sessão de driver.
        'session_lifetime_days' => (int) env('DRIVER_SESSION_LIFETIME_DAYS', 14),
    ],

    'tracking' => [
        // Horas que o link público de rastreamento fica válido após criação.
        'link_ttl_hours' => (int) env('TRACKING_LINK_TTL_HOURS', 24),
        // Horas que o link continua acessível DEPOIS que o pedido é entregue (para review).
        'link_post_delivery_hours' => (int) env('TRACKING_LINK_POST_DELIVERY_HOURS', 6),
        // Intervalo de polling do cliente/tracking em ms.
        'poll_interval_ms' => (int) env('TRACKING_POLL_INTERVAL_MS', 7000),
    ],

    'orders' => [
        // Número inicial de pedido de cada restaurante.
        'initial_number' => (int) env('ORDERS_INITIAL_NUMBER', 1001),
        // Status válidos e transições permitidas. Alterar aqui muda o fluxo global.
        'valid_statuses' => ['aguardando_pagamento', 'novo', 'preparo', 'saiu', 'entregue', 'cancelado'],
        'transitions' => [
            'aguardando_pagamento' => ['novo', 'cancelado'],
            'novo' => ['preparo', 'cancelado'],
            'preparo_delivery' => ['saiu', 'cancelado'],
            'preparo_other' => ['entregue', 'cancelado'],
            'saiu' => ['entregue', 'cancelado'],
            'entregue' => [],
            'cancelado' => [],
        ],
        // Métodos de pagamento que exigem confirmação de gateway antes do pedido ir para "novo".
        // pix_manual e cash são pagamentos offline / entrega — vão direto para "novo".
        'online_payment_methods' => ['pix', 'credit', 'credit_card', 'debit', 'debit_card', 'stripe', 'mercadopago', 'mercado_pago'],
        // Minutos até auto-cancelar um pedido em "aguardando_pagamento" se o pagamento não confirmar.
        'pending_payment_timeout_minutes' => (int) env('ORDERS_PENDING_PAYMENT_TIMEOUT', 15),
    ],

    'whatsapp' => [
        'templates' => [
            'order_placed' => env('WA_TPL_ORDER_PLACED', 'Olá {customer}! Recebemos seu pedido #{number} em {restaurant}. Total: R$ {total}. Acompanhe: {link}'),
            'preparo' => env('WA_TPL_PREPARO', 'Seu pedido #{number} em {restaurant} está sendo preparado. 👨‍🍳'),
            'saiu' => env('WA_TPL_SAIU', 'Seu pedido #{number} saiu para entrega! Acompanhe em tempo real: {link}'),
            'entregue' => env('WA_TPL_ENTREGUE', 'Seu pedido #{number} foi entregue. Bom apetite! 🍽️'),
            'cancelado' => env('WA_TPL_CANCELADO', 'Seu pedido #{number} em {restaurant} foi cancelado. Motivo: {reason}'),
            'review_request' => env('WA_TPL_REVIEW_REQUEST', 'Como foi seu pedido #{number} em {restaurant}? Responda com uma nota de 1 a 5.'),
        ],
    ],

    'realtime' => [
        // Intervalo (segundos) entre ticks do endpoint SSE que envia dados do painel.
        'sse_tick_seconds' => (int) env('REALTIME_SSE_TICK_SECONDS', 4),
        // Tempo máximo (segundos) que a conexão SSE fica aberta antes do cliente reconectar.
        'sse_max_lifetime_seconds' => (int) env('REALTIME_SSE_MAX_LIFETIME', 60),
    ],

    'payments' => [
        // Provedor padrão quando o restaurante não tem OAuth conectado.
        'default_driver' => env('PAYMENTS_DEFAULT_DRIVER', 'pix_manual'),
        // Habilita o driver mock para desenvolvimento local sem tokens externos.
        'allow_mock' => (bool) env('PAYMENTS_ALLOW_MOCK', true),
        // Timeout (segundos) para chamadas externas de pagamento.
        'timeout' => (int) env('PAYMENTS_TIMEOUT', 20),
    ],
];
