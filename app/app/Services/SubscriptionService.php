<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Serviço central de assinatura da plataforma DeliveryOS.
 * Sabe: criar fatura, gerar cobrança PIX, marcar como paga, suspender, reativar.
 */
class SubscriptionService
{
    public function __construct(private readonly MercadoPagoPixService $mp)
    {
    }

    /**
     * Retorna o estado consolidado da assinatura de um restaurante.
     */
    public function stateFor(string $slug): array
    {
        $r = DB::table('restaurants')->where('slug', $slug)->first();
        if (!$r) return ['status' => 'unknown'];

        $now = now();
        $trialEnds = $r->trial_ends_at ? \Carbon\Carbon::parse($r->trial_ends_at) : null;
        $periodEnds = $r->current_period_ends_at ? \Carbon\Carbon::parse($r->current_period_ends_at) : null;

        $daysLeft = null;
        // Conta dias-calendário restantes (baseado no dia, não em segundos).
        // Ver comentário em EnsureSubscriptionActive para explicação completa.
        if ($r->subscription_status === 'trial' && $trialEnds) {
            $daysLeft = max(0, $now->copy()->startOfDay()->diffInDays($trialEnds->copy()->startOfDay(), false));
            if ($daysLeft === 0 && $trialEnds->greaterThan($now)) {
                $daysLeft = 1;
            }
        } elseif ($r->subscription_status === 'active' && $periodEnds) {
            $daysLeft = max(0, $now->copy()->startOfDay()->diffInDays($periodEnds->copy()->startOfDay(), false));
            if ($daysLeft === 0 && $periodEnds->greaterThan($now)) {
                $daysLeft = 1;
            }
        }

        $openInvoice = DB::table('platform_invoices')
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        return [
            'status' => $r->subscription_status,
            'method' => $r->subscription_method,
            'trial_ends_at' => $trialEnds,
            'period_ends_at' => $periodEnds,
            'days_left' => $daysLeft,
            'open_invoice' => $openInvoice,
            'suspended' => $r->subscription_status === 'suspended',
            'is_trial' => $r->subscription_status === 'trial',
            'is_active' => $r->subscription_status === 'active',
        ];
    }

    /**
     * Cria/reaproveita uma fatura PIX pendente para o restaurante.
     */
    public function createOrGetPixInvoice(string $slug): object
    {
        $r = DB::table('restaurants')->where('slug', $slug)->first();
        if (!$r) throw new \RuntimeException('Restaurante não encontrado.');

        // Se já tem fatura pendente PIX com QR válido, retorna
        $existing = DB::table('platform_invoices')
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->where('method', 'pix')
            ->whereNotNull('pix_qr_code')
            ->where(function ($q) {
                $q->whereNull('pix_expires_at')->orWhere('pix_expires_at', '>', now());
            })
            ->orderByDesc('id')
            ->first();
        if ($existing) return $existing;

        $price = PlatformSettings::float('subscription_price', 20.00);

        $invoiceId = DB::table('platform_invoices')->insertGetId([
            'restaurant_slug' => $slug,
            'amount' => $price,
            'status' => 'pending',
            'method' => 'pix',
            'due_at' => now()->addDays(3),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $invoice = DB::table('platform_invoices')->where('id', $invoiceId)->first();

        try {
            $charge = $this->mp->createPixCharge($invoice, $r);
            DB::table('platform_invoices')->where('id', $invoiceId)->update([
                'mp_payment_id' => $charge['payment_id'],
                'pix_qr_code' => $charge['qr_code'],
                'pix_qr_code_base64' => $charge['qr_code_base64'],
                'pix_ticket_url' => $charge['ticket_url'],
                'pix_expires_at' => $charge['expires_at'],
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Falha criando PIX', ['slug' => $slug, 'invoice' => $invoiceId, 'error' => $e->getMessage()]);
            DB::table('platform_invoices')->where('id', $invoiceId)->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
                'updated_at' => now(),
            ]);
            throw $e;
        }

        return DB::table('platform_invoices')->where('id', $invoiceId)->first();
    }

    /**
     * Cria/reaproveita uma fatura de CARTÃO pendente. Não faz o charge ainda —
     * apenas prepara a invoice para o Card Payment Brick coletar o token no browser
     * e chamar chargeCardToken() logo em seguida.
     */
    public function createOrGetCardInvoice(string $slug): object
    {
        $r = DB::table('restaurants')->where('slug', $slug)->first();
        if (!$r) throw new \RuntimeException('Restaurante não encontrado.');

        $existing = DB::table('platform_invoices')
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->where('method', 'credit_card')
            ->orderByDesc('id')
            ->first();
        if ($existing) return $existing;

        $price = PlatformSettings::float('subscription_price', 20.00);

        $invoiceId = DB::table('platform_invoices')->insertGetId([
            'restaurant_slug' => $slug,
            'amount' => $price,
            'status' => 'pending',
            'method' => 'credit_card',
            'due_at' => now()->addDays(3),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('platform_invoices')->where('id', $invoiceId)->first();
    }

    /**
     * Marca uma fatura como paga e reativa/estende a assinatura por 30 dias.
     */
    public function markInvoicePaid(int $invoiceId, ?array $mpPayload = null): void
    {
        $invoice = DB::table('platform_invoices')->where('id', $invoiceId)->first();
        if (!$invoice || $invoice->status === 'paid') return;

        DB::transaction(function () use ($invoice, $mpPayload) {
            DB::table('platform_invoices')->where('id', $invoice->id)->update([
                'status' => 'paid',
                'paid_at' => now(),
                'mp_payload' => $mpPayload ? json_encode($mpPayload) : null,
                'updated_at' => now(),
            ]);

            $r = DB::table('restaurants')->where('slug', $invoice->restaurant_slug)->first();
            if (!$r) return;

            // Se ainda está em trial, o pagamento passa direto pra active
            $currentEnd = $r->current_period_ends_at
                ? \Carbon\Carbon::parse($r->current_period_ends_at)
                : now();
            $newEnd = $currentEnd->isPast() ? now()->addDays(30) : $currentEnd->copy()->addDays(30);

            DB::table('restaurants')->where('slug', $r->slug)->update([
                'subscription_status' => 'active',
                'subscription_method' => 'pix',
                'current_period_ends_at' => $newEnd,
                'subscription_suspended_at' => null,
                'mp_last_payment_id' => $invoice->mp_payment_id,
                'updated_at' => now(),
            ]);
        });
    }

    public function suspend(string $slug, string $reason = 'past_due'): void
    {
        DB::table('restaurants')->where('slug', $slug)->update([
            'subscription_status' => 'suspended',
            'subscription_suspended_at' => now(),
            'accepting_orders' => false,
            'updated_at' => now(),
        ]);
        Log::info('Assinatura suspensa', ['slug' => $slug, 'reason' => $reason]);
    }

    public function cancel(string $slug): void
    {
        DB::table('restaurants')->where('slug', $slug)->update([
            'subscription_status' => 'canceled',
            'updated_at' => now(),
        ]);
    }
}
