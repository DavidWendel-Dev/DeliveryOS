<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Fluxo OAuth Marketplace do Mercado Pago para o dono do SaaS (super admin).
 * O access_token obtido aqui é gravado em platform_settings.mp_access_token
 * e usado pelo MercadoPagoPixService para gerar as cobranças da MENSALIDADE
 * dos restaurantes assinantes do DeliveryOS.
 */
class MercadoPagoOAuthController extends Controller
{
    private const AUTHORIZE_URL_DEFAULT = 'https://auth.mercadopago.com.br/authorization';
    private const TOKEN_URL_DEFAULT     = 'https://api.mercadopago.com/oauth/token';

    /**
     * Redireciona o super admin para o Mercado Pago autorizar a conexão.
     */
    public function connect(Request $request): RedirectResponse
    {
        $clientId = trim((string) PlatformSettings::get('mp_client_id', ''));
        if ($clientId === '') {
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_client_id' => 'Cadastre o Client ID antes de conectar sua conta Mercado Pago.']);
        }

        $state = $this->buildState((int) ($request->user()->id ?? 0));

        $base = rtrim((string) (
            config('services.mercadopago.oauth_authorize_url')
                ?: self::AUTHORIZE_URL_DEFAULT
        ), '/');

        $redirectUri = $this->redirectUri();

        $url = $base . '?' . http_build_query([
            'client_id' => $clientId,
            'response_type' => 'code',
            'platform_id' => 'mp',
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);

        return redirect()->away($url);
    }

    /**
     * Callback: recebe o code do Mercado Pago, troca por access_token
     * e salva tudo em platform_settings.
     */
    public function callback(Request $request): RedirectResponse
    {
        $error = trim((string) $request->query('error', ''));
        $errorDescription = trim((string) $request->query('error_description', ''));
        if ($error !== '') {
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => $errorDescription !== '' ? $errorDescription : $error]);
        }

        $code  = trim((string) $request->query('code', ''));
        $state = trim((string) $request->query('state', ''));
        if ($code === '' || $state === '' || ! $this->validateState($state)) {
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => 'Requisição de autorização inválida ou expirada. Tente novamente.']);
        }

        $clientId     = trim((string) PlatformSettings::get('mp_client_id', ''));
        $clientSecret = trim((string) PlatformSettings::get('mp_client_secret', ''));
        if ($clientId === '' || $clientSecret === '') {
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => 'Client ID e Client Secret precisam estar cadastrados.']);
        }

        $tokenUrl = (string) (
            config('services.mercadopago.oauth_token_url') ?: self::TOKEN_URL_DEFAULT
        );

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout((int) config('services.mercadopago.timeout', 20))
                ->post($tokenUrl, [
                    'grant_type'    => 'authorization_code',
                    'client_id'     => $clientId,
                    'client_secret' => $clientSecret,
                    'code'          => $code,
                    'redirect_uri'  => $this->redirectUri(),
                ]);
        } catch (\Throwable $e) {
            Log::error('MP OAuth exchange failed', ['error' => $e->getMessage()]);
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => 'Falha de rede ao contatar o Mercado Pago: ' . $e->getMessage()]);
        }

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (! $response->successful()) {
            Log::warning('MP OAuth token error', ['status' => $response->status(), 'body' => $body]);
            $msg = (string) ($body['message'] ?? $body['error_description'] ?? $body['error'] ?? 'Erro desconhecido');
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => 'Mercado Pago rejeitou a autorização: ' . $msg]);
        }

        $accessToken  = isset($body['access_token']) ? (string) $body['access_token'] : '';
        $refreshToken = isset($body['refresh_token']) ? (string) $body['refresh_token'] : null;
        $userId       = isset($body['user_id']) ? (string) $body['user_id'] : null;
        $publicKey    = isset($body['public_key']) ? (string) $body['public_key'] : null;
        $liveMode     = isset($body['live_mode']) ? ($body['live_mode'] ? '1' : '0') : null;
        $expiresIn    = isset($body['expires_in']) ? (int) $body['expires_in'] : null;
        $expiresAt    = $expiresIn ? now()->addSeconds($expiresIn)->toIso8601String() : null;

        if ($accessToken === '') {
            return redirect()
                ->route('superadmin.billing.mercadopago')
                ->withErrors(['mp_oauth' => 'Mercado Pago não retornou access_token.']);
        }

        // Grava tudo em platform_settings
        PlatformSettings::set('mp_access_token',      $accessToken);
        PlatformSettings::set('mp_refresh_token',     $refreshToken);
        PlatformSettings::set('mp_user_id',           $userId);
        PlatformSettings::set('mp_token_expires_at',  $expiresAt);
        PlatformSettings::set('mp_live_mode',         $liveMode);
        PlatformSettings::set('mp_connected_at',      now()->toIso8601String());

        if ($publicKey) {
            PlatformSettings::set('mp_public_key', $publicKey);
        }

        // Tenta buscar o e-mail do usuário para exibir no painel
        try {
            $meResp = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(10)
                ->get('https://api.mercadopago.com/users/me');
            if ($meResp->successful()) {
                $email = (string) ($meResp->json('email') ?? '');
                if ($email !== '') {
                    PlatformSettings::set('mp_user_email', $email);
                }
            }
        } catch (\Throwable $e) {
            // silencioso — não é crítico
        }

        return redirect()
            ->route('superadmin.billing.mercadopago')
            ->with('success', 'Conta Mercado Pago conectada com sucesso!');
    }

    /**
     * Desconecta (apaga tokens salvos).
     */
    public function disconnect(Request $request): RedirectResponse
    {
        PlatformSettings::set('mp_access_token',     null);
        PlatformSettings::set('mp_refresh_token',    null);
        PlatformSettings::set('mp_user_id',          null);
        PlatformSettings::set('mp_user_email',       null);
        PlatformSettings::set('mp_token_expires_at', null);
        PlatformSettings::set('mp_live_mode',        null);
        PlatformSettings::set('mp_connected_at',     null);

        return redirect()
            ->route('superadmin.billing.mercadopago')
            ->with('success', 'Conta Mercado Pago desconectada.');
    }

    private function redirectUri(): string
    {
        return URL::route('superadmin.oauth.mercadopago.callback');
    }

    private function buildState(int $userId): string
    {
        $payload = json_encode([
            'ctx' => 'superadmin_mp',
            'uid' => $userId,
            'nonce' => Str::random(16),
            'iat' => now()->timestamp,
        ], JSON_UNESCAPED_UNICODE);

        return Crypt::encryptString((string) $payload);
    }

    private function validateState(string $state): bool
    {
        try {
            $decrypted = Crypt::decryptString($state);
            $decoded = json_decode($decrypted, true);
            if (! is_array($decoded)) return false;
            if (($decoded['ctx'] ?? null) !== 'superadmin_mp') return false;

            $iat = (int) ($decoded['iat'] ?? 0);
            if ($iat <= 0) return false;
            // válido por 30 minutos
            if (now()->timestamp - $iat > 1800) return false;

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
