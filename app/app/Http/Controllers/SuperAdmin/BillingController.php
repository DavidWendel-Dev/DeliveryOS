<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    /** Dashboard financeiro */
    public function index()
    {
        $priceTable = PlatformSettings::float('subscription_price', 20.00);

        // MRR: nº de restaurantes ativos × preço
        $activeCount = DB::table('restaurants')->where('subscription_status', 'active')->count();
        $trialCount  = DB::table('restaurants')->where('subscription_status', 'trial')->count();
        $suspendedCount = DB::table('restaurants')->where('subscription_status', 'suspended')->count();
        $pastDueCount = DB::table('restaurants')->where('subscription_status', 'past_due')->count();

        $mrr = $activeCount * $priceTable;
        $arr = $mrr * 12;

        // Recebido este mês
        $receivedMonth = (float) DB::table('platform_invoices')
            ->where('status', 'paid')
            ->whereYear('paid_at', now()->year)
            ->whereMonth('paid_at', now()->month)
            ->sum('amount');

        // Faturas vencidas (past_due)
        $overdueCount = DB::table('platform_invoices')
            ->where('status', 'pending')
            ->where('due_at', '<', now())
            ->count();

        // Últimas faturas
        $invoices = DB::table('platform_invoices')
            ->leftJoin('restaurants', 'restaurants.slug', '=', 'platform_invoices.restaurant_slug')
            ->select('platform_invoices.*', 'restaurants.name as restaurant_name')
            ->orderByDesc('platform_invoices.id')
            ->paginate(30);

        return view('superadmin.billing.index', compact(
            'mrr', 'arr', 'receivedMonth', 'priceTable',
            'activeCount', 'trialCount', 'suspendedCount', 'pastDueCount',
            'overdueCount', 'invoices'
        ));
    }

    /** Página de configuração do Mercado Pago */
    public function mercadoPago()
    {
        $s = PlatformSettings::all();

        $accessToken   = $s['mp_access_token']   ?? null;
        $clientId      = $s['mp_client_id']      ?? null;
        $clientSecret  = $s['mp_client_secret']  ?? null;
        $mpUserId      = $s['mp_user_id']        ?? null;
        $mpUserEmail   = $s['mp_user_email']     ?? null;
        $mpConnectedAt = $s['mp_connected_at']   ?? null;
        $mpLiveMode    = $s['mp_live_mode']      ?? null;

        return view('superadmin.billing.mercadopago', [
            'accessToken'    => $accessToken,
            'publicKey'      => $s['mp_public_key'] ?? null,
            'webhookSecret'  => $s['mp_webhook_secret'] ?? null,
            'clientId'       => $clientId,
            'clientSecret'   => $clientSecret,
            'oauthConnected' => !empty($accessToken) && !empty($mpUserId),
            'mpUserId'       => $mpUserId,
            'mpUserEmail'    => $mpUserEmail,
            'mpConnectedAt'  => $mpConnectedAt,
            'mpLiveMode'     => $mpLiveMode,
            'oauthRedirectUri' => route('superadmin.oauth.mercadopago.callback'),
            'pixEnabled'     => PlatformSettings::bool('pay_pix_enabled', true),
            'cardEnabled'    => PlatformSettings::bool('pay_credit_card_enabled', false),
            'boletoEnabled'  => PlatformSettings::bool('pay_boleto_enabled', false),
            'trialDays'      => PlatformSettings::int('trial_days', 7),
            'subscriptionPrice' => PlatformSettings::float('subscription_price', 20.00),
            'graceDays'      => PlatformSettings::int('grace_days_after_due', 3),
            'webhookUrl'     => url('/webhook/mercadopago/subscription'),
        ]);
    }

    public function saveMercadoPago(Request $request)
    {
        $data = $request->validate([
            'mp_client_id'      => ['nullable', 'string', 'max:255'],
            'mp_client_secret'  => ['nullable', 'string', 'max:500'],
            'mp_access_token'   => ['nullable', 'string', 'max:500'],
            'mp_public_key'     => ['nullable', 'string', 'max:500'],
            'mp_webhook_secret' => ['nullable', 'string', 'max:500'],
            'trial_days'        => ['required', 'integer', 'min:0', 'max:365'],
            'subscription_price' => ['required', 'numeric', 'min:0'],
            'grace_days_after_due' => ['required', 'integer', 'min:0', 'max:60'],
        ]);

        // Client ID (não sensível, sempre grava — pode ser vazio)
        PlatformSettings::set('mp_client_id', $data['mp_client_id'] ?? null);

        // Client Secret: só atualiza se preenchido (senão mantém)
        if (!empty($data['mp_client_secret'])) {
            PlatformSettings::set('mp_client_secret', $data['mp_client_secret']);
        }

        // Access Token: só atualiza se preenchido (senão mantém) — modo manual
        if (!empty($data['mp_access_token'])) {
            PlatformSettings::set('mp_access_token', $data['mp_access_token']);
        }
        if (!empty($data['mp_webhook_secret'])) {
            PlatformSettings::set('mp_webhook_secret', $data['mp_webhook_secret']);
        }
        PlatformSettings::set('mp_public_key', $data['mp_public_key'] ?? null);
        PlatformSettings::set('trial_days', (string) $data['trial_days']);
        PlatformSettings::set('subscription_price', number_format((float) $data['subscription_price'], 2, '.', ''));
        PlatformSettings::set('grace_days_after_due', (string) $data['grace_days_after_due']);

        // Toggles
        PlatformSettings::set('pay_pix_enabled',         $request->boolean('pay_pix_enabled') ? '1' : '0');
        PlatformSettings::set('pay_credit_card_enabled', $request->boolean('pay_credit_card_enabled') ? '1' : '0');
        PlatformSettings::set('pay_boleto_enabled',      $request->boolean('pay_boleto_enabled') ? '1' : '0');

        return back()->with('success', 'Configurações do Mercado Pago salvas!');
    }
}
