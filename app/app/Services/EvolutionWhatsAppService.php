<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class EvolutionWhatsAppService
{
    public function configured(): bool
    {
        return (bool) config('services.evolution_whatsapp.enabled', false)
            && filled(config('services.evolution_whatsapp.base_url'))
            && filled(config('services.evolution_whatsapp.api_key'));
    }

    public function instanceNameForRestaurant(string $restaurantSlug): string
    {
        $prefix = (string) config('services.evolution_whatsapp.instance_prefix', 'deliveryos_');
        $normalized = preg_replace('/[^a-z0-9_]+/i', '_', Str::lower($restaurantSlug)) ?: 'store';

        return trim($prefix).$normalized;
    }

    public function ensureInstance(string $instanceName): array
    {
        if (! $this->configured()) {
            return $this->fail('provider_not_configured');
        }

        $payload = [
            'instanceName' => $instanceName,
            'qrcode' => true,
            'integration' => 'WHATSAPP-BAILEYS',
        ];

        $response = $this->request('post', (string) config('services.evolution_whatsapp.instance_create_path', '/instance/create'), $instanceName, $payload);
        if (! $response['ok'] && ! $this->isInstanceAlreadyExistsResponse($response)) {
            return $this->fail($response['reason'] ?? 'provider_http_error', $payload, $response['response'] ?? null);
        }

        return [
            'ok' => true,
            'reason' => null,
            'payload' => $payload,
            'response' => $response['response'] ?? null,
        ];
    }

    public function connectionState(string $instanceName): array
    {
        if (! $this->configured()) {
            return [
                'ok' => false,
                'connected' => false,
                'state' => 'not_configured',
                'reason' => 'provider_not_configured',
            ];
        }

        $response = $this->request('get', (string) config('services.evolution_whatsapp.connection_state_path', '/instance/connectionState/{instance}'), $instanceName);
        if (! $response['ok']) {
            return [
                'ok' => false,
                'connected' => false,
                'state' => 'unknown',
                'reason' => $response['reason'] ?? 'provider_http_error',
                'response' => $response['response'] ?? null,
            ];
        }

        $body = $response['response'];
        $state = $this->extractState($body);

        return [
            'ok' => true,
            'connected' => in_array($state, ['open', 'connected'], true),
            'state' => $state,
            'reason' => null,
            'response' => $body,
        ];
    }

    public function connectQrCode(string $instanceName): array
    {
        if (! $this->configured()) {
            return [
                'ok' => false,
                'connected' => false,
                'qr_code' => null,
                'reason' => 'provider_not_configured',
            ];
        }

        $response = $this->request('get', (string) config('services.evolution_whatsapp.instance_connect_path', '/instance/connect/{instance}'), $instanceName);
        if (! $response['ok']) {
            return [
                'ok' => false,
                'connected' => false,
                'qr_code' => null,
                'reason' => $response['reason'] ?? 'provider_http_error',
                'response' => $response['response'] ?? null,
            ];
        }

        $body = $response['response'];
        $qr = $this->extractQrCode($body);
        $state = $this->extractState($body);
        $connected = in_array($state, ['open', 'connected'], true);

        return [
            'ok' => true,
            'connected' => $connected,
            'qr_code' => $connected ? null : $qr,
            'state' => $state,
            'reason' => null,
            'response' => $body,
        ];
    }

    public function disconnect(string $instanceName): array
    {
        if (! $this->configured()) {
            return [
                'ok' => false,
                'reason' => 'provider_not_configured',
            ];
        }

        $response = $this->request('delete', (string) config('services.evolution_whatsapp.instance_logout_path', '/instance/logout/{instance}'), $instanceName);
        if (! $response['ok'] && ! $this->isInstanceAlreadyDisconnectedResponse($response)) {
            $fallback = $this->request('post', (string) config('services.evolution_whatsapp.instance_logout_path', '/instance/logout/{instance}'), $instanceName);
            if (! $fallback['ok'] && ! $this->isInstanceAlreadyDisconnectedResponse($fallback)) {
                return [
                    'ok' => false,
                    'reason' => $fallback['reason'] ?? $response['reason'] ?? 'provider_http_error',
                    'response' => $fallback['response'] ?? $response['response'] ?? null,
                ];
            }
        }

        return [
            'ok' => true,
            'reason' => null,
        ];
    }

    public function ensureInboundWebhook(string $instanceName, ?string $preferredWebhookUrl = null): array
    {
        if (! $this->configured()) {
            return $this->fail('provider_not_configured');
        }

        $webhookUrl = trim((string) ($preferredWebhookUrl ?: ''));
        if ($webhookUrl === '') {
            $webhookUrl = trim((string) (config('services.evolution_whatsapp.inbound_webhook_url') ?: ''));
        }
        if ($webhookUrl === '') {
            $appUrl = rtrim((string) config('app.url', ''), '/');
            if ($appUrl !== '') {
                $webhookUrl = $appUrl.'/webhooks/evolution/whatsapp';
            }
        }

        if ($webhookUrl === '') {
            return $this->fail('webhook_url_not_defined');
        }

        $secret = trim((string) config('services.evolution_whatsapp.webhook_secret', ''));
        $headers = $secret !== '' ? ['x-evolution-secret' => $secret] : new \stdClass();

        $payload = [
            'webhook' => [
                'enabled' => true,
                'url' => $webhookUrl,
                'headers' => $headers,
                'byEvents' => false,
                'base64' => false,
                'events' => ['MESSAGES_UPSERT'],
            ],
        ];

        $response = $this->request('post', (string) config('services.evolution_whatsapp.webhook_set_path', '/webhook/set/{instance}'), $instanceName, $payload);
        if (! $response['ok']) {
            return $this->fail($response['reason'] ?? 'provider_http_error', $payload, $response['response'] ?? null);
        }

        return [
            'ok' => true,
            'reason' => null,
            'payload' => $payload,
            'response' => $response['response'] ?? null,
        ];
    }

    public function sendOrderStatusUpdate(string $restaurantName, int|string $orderNumber, string $status, string $rawPhone, ?string $instanceName = null, ?string $trackingUrl = null, ?string $cancelReason = null): array
    {
        if (! in_array($status, ['preparo', 'saiu', 'entregue', 'cancelado'], true)) {
            return $this->fail('status_not_allowed');
        }

        if (! $this->configured()) {
            return $this->fail('provider_not_configured');
        }

        $phone = $this->normalizePhone($rawPhone);
        if (blank($phone)) {
            return $this->fail('invalid_phone');
        }

        $message = $this->buildMessage($restaurantName, (string) $orderNumber, $status, $trackingUrl, $cancelReason);
        $instance = $instanceName ?: (string) config('services.evolution_whatsapp.instance');
        if (blank($instance)) {
            return $this->fail('instance_not_defined');
        }

        $payload = [
            'number' => $phone,
            'text' => $message,
            'options' => [
                'delay' => 1200,
            ],
        ];

        $response = $this->request('post', (string) config('services.evolution_whatsapp.send_text_path', '/message/sendText/{instance}'), $instance, $payload);

        if (! $response['ok']) {
            return $this->fail($response['reason'] ?? 'provider_http_error', $payload, $response['response'] ?? null);
        }

        return [
            'sent' => true,
            'reason' => null,
            'payload' => $payload,
            'response' => $response['response'] ?? null,
        ];
    }

    public function sendOrderPlacedSummary(string $restaurantName, int|string $orderNumber, string $rawPhone, array $summary, ?string $instanceName = null): array
    {
        if (! $this->configured()) {
            return $this->fail('provider_not_configured');
        }

        $phone = $this->normalizePhone($rawPhone);
        if (blank($phone)) {
            return $this->fail('invalid_phone');
        }

        $message = $this->buildPlacedMessage($restaurantName, (string) $orderNumber, $summary);
        $instance = $instanceName ?: (string) config('services.evolution_whatsapp.instance');
        if (blank($instance)) {
            return $this->fail('instance_not_defined');
        }

        $payload = [
            'number' => $phone,
            'text' => $message,
            'options' => [
                'delay' => 1200,
            ],
        ];

        $response = $this->request('post', (string) config('services.evolution_whatsapp.send_text_path', '/message/sendText/{instance}'), $instance, $payload);

        if (! $response['ok']) {
            return $this->fail($response['reason'] ?? 'provider_http_error', $payload, $response['response'] ?? null);
        }

        return [
            'sent' => true,
            'reason' => null,
            'payload' => $payload,
            'response' => $response['response'] ?? null,
        ];
    }

    public function sendReviewRequest(string $restaurantName, int|string $orderNumber, string $rawPhone, ?string $instanceName = null): array
    {
        $safeName = trim($restaurantName) !== '' ? trim($restaurantName) : 'Restaurante';
        $number = ltrim((string) $orderNumber, '#');
        $text = "✅ *{$safeName}*\n"
            ."Seu pedido *#{$number}* foi marcado como entregue. Obrigado pela preferencia!\n\n"
            ."Pode avaliar de *1 a 5* respondendo apenas com o numero da nota?\n"
            ."Exemplo: *5*";

        return $this->sendTextMessage($rawPhone, $text, $instanceName);
    }

    public function sendTextMessage(string $rawPhone, string $text, ?string $instanceName = null): array
    {
        if (! $this->configured()) {
            return $this->fail('provider_not_configured');
        }

        $phone = $this->normalizePhone($rawPhone);
        if (blank($phone)) {
            return $this->fail('invalid_phone');
        }

        $instance = $instanceName ?: (string) config('services.evolution_whatsapp.instance');
        if (blank($instance)) {
            return $this->fail('instance_not_defined');
        }

        $payload = [
            'number' => $phone,
            'text' => trim($text),
            'options' => [
                'delay' => 1200,
            ],
        ];

        $response = $this->request('post', (string) config('services.evolution_whatsapp.send_text_path', '/message/sendText/{instance}'), $instance, $payload);
        if (! $response['ok']) {
            return $this->fail($response['reason'] ?? 'provider_http_error', $payload, $response['response'] ?? null);
        }

        return [
            'sent' => true,
            'reason' => null,
            'payload' => $payload,
            'response' => $response['response'] ?? null,
        ];
    }

    private function buildMessage(string $restaurantName, string $orderNumber, string $status, ?string $trackingUrl = null, ?string $cancelReason = null): string
    {
        $safeName = trim($restaurantName) !== '' ? trim($restaurantName) : 'Restaurante';
        $number = ltrim($orderNumber, '#');
        $reason = trim((string) $cancelReason);

        return match ($status) {
            'preparo' => "🍳 *{$safeName}*\nSeu pedido *#{$number}* foi confirmado e entrou em preparo agora.\nA gente te avisa assim que sair para entrega.",
            'saiu' => "🛵 *{$safeName}*\nBoa noticia! Seu pedido *#{$number}* saiu para entrega e esta a caminho.".($trackingUrl ? "\n\nAcompanhe em tempo real: {$trackingUrl}" : ''),
            'entregue' => "✅ *{$safeName}*\nPedido *#{$number}* marcado como entregue.\nEsperamos que voce aproveite. Obrigado!",
            'cancelado' => "❌ *{$safeName}*\nSeu pedido *#{$number}* foi cancelado.".($reason !== '' ? "\nMotivo: {$reason}" : '')."\nSe tiver duvidas, entre em contato com a loja.",
            default => "📦 *{$safeName}*\nAtualizacao no pedido *#{$number}*.",
        };
    }

    private function buildPlacedMessage(string $restaurantName, string $orderNumber, array $summary): string
    {
        $safeName = trim($restaurantName) !== '' ? trim($restaurantName) : 'Restaurante';
        $number = ltrim($orderNumber, '#');
        $items = $summary['items'] ?? [];
        if (! is_array($items)) {
            $items = [];
        }

        $itemLines = [];
        foreach (array_slice($items, 0, 6) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $qty = max(1, (int) ($item['qty'] ?? 1));
            $name = trim((string) ($item['name'] ?? 'Item'));
            $itemLines[] = "- {$qty}x {$name}";
        }

        $hiddenItems = max(0, count($items) - count($itemLines));
        if ($hiddenItems > 0) {
            $itemLines[] = "+{$hiddenItems} item(ns)";
        }

        $subtotal = $this->money((float) ($summary['subtotal'] ?? 0));
        $deliveryFee = $this->money((float) ($summary['delivery_fee'] ?? 0));
        $couponDiscount = (float) ($summary['coupon_discount'] ?? 0);
        $total = $this->money((float) ($summary['total'] ?? 0));
        $payment = $this->paymentLabel((string) ($summary['payment_method'] ?? ''));
        $orderType = ((string) ($summary['order_type'] ?? 'delivery')) === 'retirada' ? 'Retirada' : 'Entrega';

        $message = "🧾 *{$safeName}*\n"
            ."Pedido *#{$number}* recebido com sucesso.\n"
            ."Ele esta aguardando confirmacao do estabelecimento.\n\n"
            ."*Itens:*\n"
            .(empty($itemLines) ? '- Itens nao informados' : implode("\n", $itemLines))."\n\n"
            ."*Tipo:* {$orderType}\n"
            ."*Subtotal:* {$subtotal}\n"
            ."*Entrega:* {$deliveryFee}\n";

        if ($couponDiscount > 0) {
            $message .= "*Desconto:* -".$this->money($couponDiscount)."\n";
        }

        $message .= "*Total:* {$total}\n"
            ."*Pagamento:* {$payment}\n\n"
            ."Assim que confirmarmos, voce recebe nova atualizacao aqui.";

        return $message;
    }

    private function paymentLabel(string $payment): string
    {
        return match (Str::lower(trim($payment))) {
            'pix' => 'Pix',
            'credito' => 'Cartao',
            'dinheiro' => 'Dinheiro',
            'vale' => 'Vale',
            default => 'Nao informado',
        };
    }

    private function money(float $value): string
    {
        return 'R$ '.number_format($value, 2, ',', '.');
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        if (blank($digits)) {
            return '';
        }

        if (Str::startsWith($digits, '55')) {
            $digits = (string) substr($digits, 2);
        }

        if (strlen($digits) === 10) {
            $digits = substr($digits, 0, 2).'9'.substr($digits, 2);
        }

        if (strlen($digits) < 10 || strlen($digits) > 11) {
            return '';
        }

        return '55'.$digits;
    }

    private function request(string $method, string $pathTemplate, string $instanceName, ?array $payload = null): array
    {
        $url = rtrim((string) config('services.evolution_whatsapp.base_url'), '/').'/'.ltrim(str_replace('{instance}', $instanceName, $pathTemplate), '/');

        try {
            $request = Http::timeout((int) config('services.evolution_whatsapp.timeout', 10))
                ->withHeaders([
                    'apikey' => (string) config('services.evolution_whatsapp.api_key'),
                ])
                ->acceptJson();

            $response = match (Str::lower($method)) {
                'get' => $request->get($url),
                'delete' => $request->delete($url),
                default => $request->post($url, $payload ?? []),
            };

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'reason' => $response->successful() ? null : 'provider_http_error',
                'response' => $response->json() ?: $response->body(),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => null,
                'reason' => 'provider_exception',
                'response' => ['message' => $e->getMessage()],
            ];
        }
    }

    private function extractQrCode(mixed $body): ?string
    {
        if (is_string($body) && trim($body) !== '') {
            if (Str::startsWith(trim($body), 'data:image')) {
                return trim($body);
            }
        }

        $candidate = null;
        if (is_array($body)) {
            $candidate = $body['base64']
                ?? $body['qr']
                ?? $body['qrcode']
                ?? $body['code']
                ?? ($body['data']['base64'] ?? null)
                ?? ($body['data']['qr'] ?? null)
                ?? ($body['data']['qrcode'] ?? null)
                ?? ($body['qrcode']['base64'] ?? null)
                ?? ($body['qrcode']['code'] ?? null);
        }

        if (! is_string($candidate) || trim($candidate) === '') {
            return null;
        }

        $value = trim($candidate);
        if (Str::startsWith($value, 'data:image')) {
            return $value;
        }

        if (preg_match('/^[A-Za-z0-9+\/]+=*$/', $value) === 1) {
            return 'data:image/png;base64,'.$value;
        }

        return $value;
    }

    private function extractState(mixed $body): string
    {
        if (is_array($body)) {
            $raw = $body['instance']['state']
                ?? $body['state']
                ?? $body['connectionStatus']
                ?? $body['status']
                ?? ($body['data']['state'] ?? null)
                ?? ($body['data']['status'] ?? null);

            if (is_string($raw) && trim($raw) !== '') {
                return Str::lower(trim($raw));
            }
        }

        return 'unknown';
    }

    private function isInstanceAlreadyExistsResponse(array $response): bool
    {
        if ((int) ($response['status'] ?? 0) === 409) {
            return true;
        }

        if ((int) ($response['status'] ?? 0) !== 403) {
            return false;
        }

        $body = $response['response'] ?? null;
        $message = '';

        if (is_array($body)) {
            $raw = $body['response']['message'] ?? $body['message'] ?? '';
            if (is_array($raw)) {
                $message = (string) implode(' ', array_map('strval', $raw));
            } else {
                $message = (string) $raw;
            }
        } elseif (is_string($body)) {
            $message = $body;
        }

        return Str::contains(Str::lower($message), 'already in use');
    }

    private function isInstanceAlreadyDisconnectedResponse(array $response): bool
    {
        if ((int) ($response['status'] ?? 0) !== 400) {
            return false;
        }

        $body = $response['response'] ?? null;
        $message = '';

        if (is_array($body)) {
            $raw = $body['response']['message'] ?? $body['message'] ?? '';
            if (is_array($raw)) {
                $message = (string) implode(' ', array_map('strval', $raw));
            } else {
                $message = (string) $raw;
            }
        } elseif (is_string($body)) {
            $message = $body;
        }

        return Str::contains(Str::lower($message), 'is not connected');
    }

    private function fail(string $reason, ?array $payload = null, mixed $response = null): array
    {
        return [
            'sent' => false,
            'reason' => $reason,
            'payload' => $payload,
            'response' => $response,
        ];
    }
}
