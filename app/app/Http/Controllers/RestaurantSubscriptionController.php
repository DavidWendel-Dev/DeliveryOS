<?php

namespace App\Http\Controllers;

use App\Services\MercadoPagoPixService;
use App\Services\PlatformSettings;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantSubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subs,
        private readonly MercadoPagoPixService $mp,
    ) {}

    /**
     * Página /admin/{slug}/assinatura
     */
    public function show(string $slug)
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        abort_unless($restaurant, 404);

        $state = $this->subs->stateFor($slug);
        $invoices = DB::table('platform_invoices')
            ->where('restaurant_slug', $slug)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $price = PlatformSettings::float('subscription_price', 20.00);
        $pixEnabled = PlatformSettings::bool('pay_pix_enabled', true);
        $cardEnabled = PlatformSettings::bool('pay_credit_card_enabled', false);
        $mpConfigured = $this->mp->isConfigured();
        $mpPublicKey = trim((string) PlatformSettings::get('mp_public_key', ''));

        return view('admin.subscription', compact(
            'restaurant', 'state', 'invoices', 'price',
            'pixEnabled', 'cardEnabled', 'mpConfigured', 'mpPublicKey'
        ));
    }

    /**
     * Gera (ou reaproveita) uma cobrança PIX pendente.
     */
    public function generatePix(string $slug)
    {
        if (!PlatformSettings::bool('pay_pix_enabled', true)) {
            return back()->withErrors(['pix' => 'Pagamento por PIX está desativado no momento.']);
        }

        try {
            $invoice = $this->subs->createOrGetPixInvoice($slug);
            return back()->with('success', 'PIX gerado! Escaneie o QR Code ou use o Copia e Cola.');
        } catch (\Throwable $e) {
            return back()->withErrors(['pix' => $e->getMessage()]);
        }
    }

    /**
     * Prepara uma fatura pendente de CARTÃO e devolve JSON com dados para o
     * Card Payment Brick renderizar o formulário embutido.
     */
    public function prepareCard(string $slug)
    {
        if (!PlatformSettings::bool('pay_credit_card_enabled', false)) {
            return response()->json(['message' => 'Pagamento por cartão está desativado.'], 403);
        }
        if (!$this->mp->isConfigured()) {
            return response()->json(['message' => 'Mercado Pago não configurado.'], 503);
        }
        $publicKey = trim((string) PlatformSettings::get('mp_public_key', ''));
        if ($publicKey === '') {
            return response()->json(['message' => 'Public Key do Mercado Pago não configurada. O super admin precisa conectar a conta MP.'], 503);
        }

        try {
            $invoice = $this->subs->createOrGetCardInvoice($slug);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'invoice_id' => (int) $invoice->id,
            'amount' => (float) $invoice->amount,
            'public_key' => $publicKey,
        ]);
    }

    /**
     * Recebe o token do cartão gerado pelo Brick e cobra via /v1/payments.
     * Sem redirecionar o restaurante para o Mercado Pago.
     */
    public function payCardToken(string $slug, Request $request)
    {
        if (!PlatformSettings::bool('pay_credit_card_enabled', false)) {
            return response()->json(['message' => 'Pagamento por cartão está desativado.'], 403);
        }

        $data = $request->validate([
            'invoice_id'        => ['required', 'integer'],
            'token'             => ['required', 'string', 'max:200'],
            'payment_method_id' => ['required', 'string', 'max:60'],
            'installments'      => ['nullable', 'integer', 'min:1', 'max:12'],
            'issuer_id'         => ['nullable', 'string', 'max:60'],
            'payer_email'       => ['nullable', 'email', 'max:190'],
            'payer_id_type'     => ['nullable', 'string', 'max:20'],
            'payer_id_number'   => ['nullable', 'string', 'max:40'],
        ]);

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (!$restaurant) {
            return response()->json(['message' => 'Restaurante não encontrado.'], 404);
        }

        $invoice = DB::table('platform_invoices')
            ->where('id', (int) $data['invoice_id'])
            ->where('restaurant_slug', $slug)
            ->where('method', 'credit_card')
            ->first();
        if (!$invoice) {
            return response()->json(['message' => 'Fatura não encontrada.'], 404);
        }
        if ($invoice->status === 'paid') {
            return response()->json(['ok' => true, 'status' => 'paid', 'message' => 'Fatura já paga.']);
        }

        try {
            $result = $this->mp->chargeCardToken($invoice, $restaurant, [
                'token'             => $data['token'],
                'payment_method_id' => $data['payment_method_id'],
                'installments'      => (int) ($data['installments'] ?? 1),
                'issuer_id'         => $data['issuer_id'] ?? null,
                'payer_email'       => $data['payer_email'] ?? null,
                'payer_id_type'     => $data['payer_id_type'] ?? null,
                'payer_id_number'   => $data['payer_id_number'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        DB::table('platform_invoices')->where('id', $invoice->id)->update([
            'mp_payment_id' => $result['external_id'],
            'updated_at' => now(),
        ]);

        if ($result['status'] === 'paid') {
            $this->subs->markInvoicePaid((int) $invoice->id, $result['raw']);
        } elseif (in_array($result['status'], ['failed', 'cancelled'], true)) {
            DB::table('platform_invoices')->where('id', $invoice->id)->update([
                'status' => $result['status'],
                'failure_reason' => $result['status_detail'],
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'status' => $result['status'],
            'status_detail' => $result['status_detail'],
            'payment_id' => $result['external_id'],
        ]);
    }

    /**
     * Botão "Já paguei" — consulta MP e atualiza a fatura.
     */
    public function checkPayment(string $slug, Request $request)
    {
        $invoiceId = (int) $request->input('invoice_id');
        $invoice = DB::table('platform_invoices')->where('id', $invoiceId)->where('restaurant_slug', $slug)->first();
        if (!$invoice || !$invoice->mp_payment_id) {
            return back()->withErrors(['check' => 'Fatura não encontrada.']);
        }

        $data = $this->mp->fetchPayment($invoice->mp_payment_id);
        if (!$data) return back()->withErrors(['check' => 'Não foi possível consultar o Mercado Pago agora. Tente novamente em instantes.']);

        if (($data['status'] ?? '') === 'approved') {
            $this->subs->markInvoicePaid($invoice->id, $data);
            return back()->with('success', '✅ Pagamento confirmado! Sua assinatura está ativa por mais 30 dias.');
        }

        return back()->with('warning', 'Ainda não recebemos o pagamento. Aguarde alguns instantes e tente novamente.');
    }
}
