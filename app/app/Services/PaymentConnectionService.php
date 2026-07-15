<?php

namespace App\Services;

use App\Models\RestaurantPaymentAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PaymentConnectionService
{
    /**
     * @return array{provider:string,state:string,redirect_url:string}
     */
    public function buildConnectPayload(string $provider, string $slug, int $userId): array
    {
        $providerKey = $this->normalizeProvider($provider);
        $state = $this->buildState($providerKey, $slug, $userId);

        $redirectUrl = match ($providerKey) {
            'mercadopago' => $this->mercadoPagoAuthorizeUrl($slug, $state),
            'stripe' => $this->stripeAuthorizeUrl($slug, $state),
            default => throw new \InvalidArgumentException('Gateway de pagamento invalido.'),
        };

        return [
            'provider' => $providerKey,
            'state' => $state,
            'redirect_url' => $redirectUrl,
        ];
    }

    /**
     * @return array{provider:string,external_account_id:string|null,external_account_email:string|null,status:string,metadata:array<string,mixed>,scope:string|null,access_token:string|null,refresh_token:string|null,token_expires_at:Carbon|null}
     */
    public function exchangeCallback(string $provider, string $slug, string $code, string $state): array
    {
        $providerKey = $this->normalizeProvider($provider);
        $decodedState = $this->decodeState($state);

        if (
            ! is_array($decodedState)
            || ($decodedState['provider'] ?? null) !== $providerKey
            || ($decodedState['slug'] ?? null) !== $slug
        ) {
            throw new \RuntimeException('Estado de autenticacao invalido ou expirado.');
        }

        return match ($providerKey) {
            'mercadopago' => $this->exchangeMercadoPago($slug, $code),
            'stripe' => $this->exchangeStripe($slug, $code),
            default => throw new \RuntimeException('Gateway nao suportado.'),
        };
    }

    /**
     * @param  array{provider:string,external_account_id:string|null,external_account_email:string|null,status:string,metadata:array<string,mixed>,scope:string|null,access_token:string|null,refresh_token:string|null,token_expires_at:Carbon|null}  $result
     */
    public function persistConnection(string $slug, array $result): RestaurantPaymentAccount
    {
        $provider = $this->normalizeProvider((string) ($result['provider'] ?? ''));

        $encryptedAccessToken = filled($result['access_token'] ?? null)
            ? Crypt::encryptString((string) $result['access_token'])
            : null;

        $encryptedRefreshToken = filled($result['refresh_token'] ?? null)
            ? Crypt::encryptString((string) $result['refresh_token'])
            : null;

        RestaurantPaymentAccount::query()->updateOrCreate(
            [
                'restaurant_slug' => $slug,
                'provider' => $provider,
            ],
            [
                'status' => (string) ($result['status'] ?? 'connected'),
                'auth_type' => 'oauth',
                'external_account_id' => $result['external_account_id'] ?? null,
                'external_account_email' => $result['external_account_email'] ?? null,
                'access_token' => $encryptedAccessToken,
                'refresh_token' => $encryptedRefreshToken,
                'scope' => $result['scope'] ?? null,
                'token_expires_at' => $result['token_expires_at'] ?? null,
                'metadata' => $result['metadata'] ?? [],
                'last_error' => null,
                'connected_at' => now(),
                'disconnected_at' => null,
            ]
        );

        return RestaurantPaymentAccount::query()
            ->where('restaurant_slug', $slug)
            ->where('provider', $provider)
            ->firstOrFail();
    }

    public function disconnect(string $slug, string $provider): void
    {
        $providerKey = $this->normalizeProvider($provider);

        RestaurantPaymentAccount::query()
            ->where('restaurant_slug', $slug)
            ->where('provider', $providerKey)
            ->update([
                'status' => 'disconnected',
                'access_token' => null,
                'refresh_token' => null,
                'scope' => null,
                'token_expires_at' => null,
                'last_error' => null,
                'disconnected_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array{mercadopago:array<string,mixed>,stripe:array<string,mixed>}
     */
    public function statuses(string $slug): array
    {
        $records = RestaurantPaymentAccount::query()
            ->where('restaurant_slug', $slug)
            ->whereIn('provider', ['mercadopago', 'stripe'])
            ->get()
            ->keyBy('provider');

        $base = fn (string $provider): array => [
            'provider' => $provider,
            'status' => 'disconnected',
            'connected' => false,
            'account_id' => null,
            'account_email' => null,
            'last_error' => null,
            'connected_at' => null,
            'updated_at' => null,
        ];

        return [
            'mercadopago' => $this->hydrateStatus((array) $base('mercadopago'), $records->get('mercadopago')),
            'stripe' => $this->hydrateStatus((array) $base('stripe'), $records->get('stripe')),
        ];
    }

    private function hydrateStatus(array $default, ?RestaurantPaymentAccount $account): array
    {
        if (! $account) {
            return $default;
        }

        $status = (string) ($account->status ?: 'disconnected');

        return [
            'provider' => $default['provider'],
            'status' => $status,
            'connected' => $status === 'connected',
            'account_id' => $account->external_account_id,
            'account_email' => $account->external_account_email,
            'last_error' => $account->last_error,
            'connected_at' => optional($account->connected_at)->toIso8601String(),
            'updated_at' => optional($account->updated_at)->toIso8601String(),
        ];
    }

    private function normalizeProvider(string $provider): string
    {
        $value = Str::lower(trim($provider));
        if (in_array($value, ['mp', 'mercado_pago', 'mercadopago'], true)) {
            return 'mercadopago';
        }
        if (in_array($value, ['stripe'], true)) {
            return 'stripe';
        }

        throw new \InvalidArgumentException('Gateway de pagamento invalido.');
    }

    private function buildState(string $provider, string $slug, int $userId): string
    {
        $payload = json_encode([
            'provider' => $provider,
            'slug' => $slug,
            'uid' => $userId,
            'iat' => now()->timestamp,
        ], JSON_UNESCAPED_UNICODE);

        return Crypt::encryptString((string) $payload);
    }

    /** @return array<string,mixed> */
    private function decodeState(string $state): array
    {
        try {
            $decrypted = Crypt::decryptString($state);
            $decoded = json_decode($decrypted, true);
            if (! is_array($decoded)) {
                return [];
            }

            $issuedAt = (int) ($decoded['iat'] ?? 0);
            if ($issuedAt <= 0 || now()->timestamp - $issuedAt > 1800) {
                return [];
            }

            return $decoded;
        } catch (\Throwable) {
            return [];
        }
    }

    private function mercadoPagoAuthorizeUrl(string $slug, string $state): string
    {
        $clientId = $this->mercadoPagoClientId();
        if ($clientId === '') {
            throw new \RuntimeException('Mercado Pago client_id nao configurado na plataforma.');
        }

        $base = rtrim((string) config('services.mercadopago.oauth_authorize_url', 'https://auth.mercadopago.com.br/authorization'), '/');
        $redirectUri = URL::route('admin.restaurante.payments.callback', ['slug' => $slug, 'provider' => 'mercadopago']);

        return $base.'?'.http_build_query([
            'client_id' => $clientId,
            'response_type' => 'code',
            'platform_id' => 'mp',
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);
    }

    private function stripeAuthorizeUrl(string $slug, string $state): string
    {
        $clientId = trim((string) config('services.stripe_connect.client_id', ''));
        if ($clientId === '') {
            throw new \RuntimeException('Stripe Connect client_id nao configurado na plataforma.');
        }

        $redirectUri = URL::route('admin.restaurante.payments.callback', ['slug' => $slug, 'provider' => 'stripe']);

        return 'https://connect.stripe.com/oauth/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'scope' => 'read_write',
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);
    }

    /**
     * @return array{provider:string,external_account_id:string|null,external_account_email:string|null,status:string,metadata:array<string,mixed>,scope:string|null,access_token:string|null,refresh_token:string|null,token_expires_at:Carbon|null}
     */
    private function exchangeMercadoPago(string $slug, string $code): array
    {
        $clientId     = $this->mercadoPagoClientId();
        $clientSecret = $this->mercadoPagoClientSecret();

        if ($clientId === '' || $clientSecret === '') {
            throw new \RuntimeException('Credenciais Mercado Pago nao configuradas na plataforma.');
        }

        $tokenUrl = (string) config('services.mercadopago.oauth_token_url', 'https://api.mercadopago.com/oauth/token');
        $redirectUri = URL::route('admin.restaurante.payments.callback', ['slug' => $slug, 'provider' => 'mercadopago']);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout((int) config('services.mercadopago.timeout', 20))
            ->post($tokenUrl, [
                'grant_type' => 'authorization_code',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'code' => $code,
                'redirect_uri' => $redirectUri,
            ]);

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (! $response->successful()) {
            throw new \RuntimeException((string) ($body['message'] ?? 'Falha ao autenticar Mercado Pago.'));
        }

        $expires = isset($body['expires_in']) ? now()->addSeconds((int) $body['expires_in']) : null;

        return [
            'provider' => 'mercadopago',
            'external_account_id' => isset($body['user_id']) ? (string) $body['user_id'] : null,
            'external_account_email' => isset($body['user_email']) ? (string) $body['user_email'] : null,
            'status' => 'connected',
            'metadata' => [
                'public_key' => $body['public_key'] ?? null,
                'live_mode' => $body['live_mode'] ?? null,
            ],
            'scope' => isset($body['scope']) ? (string) $body['scope'] : null,
            'access_token' => isset($body['access_token']) ? (string) $body['access_token'] : null,
            'refresh_token' => isset($body['refresh_token']) ? (string) $body['refresh_token'] : null,
            'token_expires_at' => $expires,
        ];
    }

    /**
     * @return array{provider:string,external_account_id:string|null,external_account_email:string|null,status:string,metadata:array<string,mixed>,scope:string|null,access_token:string|null,refresh_token:string|null,token_expires_at:Carbon|null}
     */
    private function exchangeStripe(string $slug, string $code): array
    {
        $clientSecret = trim((string) config('services.stripe_connect.secret_key', ''));
        if ($clientSecret === '') {
            throw new \RuntimeException('Stripe secret key nao configurada na plataforma.');
        }

        $redirectUri = URL::route('admin.restaurante.payments.callback', ['slug' => $slug, 'provider' => 'stripe']);

        $response = Http::asForm()
            ->acceptJson()
            ->timeout((int) config('services.stripe_connect.timeout', 20))
            ->post('https://connect.stripe.com/oauth/token', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
            ]);

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (! $response->successful()) {
            throw new \RuntimeException((string) ($body['error_description'] ?? $body['error'] ?? 'Falha ao autenticar Stripe.'));
        }

        return [
            'provider' => 'stripe',
            'external_account_id' => isset($body['stripe_user_id']) ? (string) $body['stripe_user_id'] : null,
            'external_account_email' => isset($body['stripe_user_email']) ? (string) $body['stripe_user_email'] : null,
            'status' => 'connected',
            'metadata' => [
                'livemode' => $body['livemode'] ?? null,
                'stripe_publishable_key' => $body['stripe_publishable_key'] ?? null,
            ],
            'scope' => isset($body['scope']) ? (string) $body['scope'] : null,
            'access_token' => isset($body['access_token']) ? (string) $body['access_token'] : null,
            'refresh_token' => isset($body['refresh_token']) ? (string) $body['refresh_token'] : null,
            'token_expires_at' => null,
        ];
    }

    /**
     * Client ID do Mercado Pago: primeiro tenta platform_settings
     * (configurado pelo super admin), com fallback ao .env legado.
     */
    private function mercadoPagoClientId(): string
    {
        $fromDb = trim((string) PlatformSettings::get('mp_client_id', ''));
        if ($fromDb !== '') {
            return $fromDb;
        }

        return trim((string) config('services.mercadopago.client_id', ''));
    }

    /**
     * Client Secret do Mercado Pago com mesma prioridade (DB > .env).
     */
    private function mercadoPagoClientSecret(): string
    {
        $fromDb = trim((string) PlatformSettings::get('mp_client_secret', ''));
        if ($fromDb !== '') {
            return $fromDb;
        }

        return trim((string) config('services.mercadopago.client_secret', ''));
    }
}
