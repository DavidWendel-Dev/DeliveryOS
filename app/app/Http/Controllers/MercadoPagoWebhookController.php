<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use App\Services\TransactionalMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhook do Mercado Pago (assinaturas / pagamentos PIX).
 * Recebe notificações de pagamento aprovado, rejeitado, reembolsado, etc.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __construct(private readonly SubscriptionService $subs) {}

    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('MP webhook received', ['payload' => $payload]);

        // MP envia notification.type + data.id
        $type = $request->input('type') ?? $request->input('topic');
        $paymentId = $request->input('data.id') ?? $request->input('id');

        if ($type !== 'payment' || !$paymentId) {
            return response()->json(['ok' => true]);
        }

        // Localiza a fatura pelo mp_payment_id
        $invoice = DB::table('platform_invoices')
            ->where('mp_payment_id', $paymentId)
            ->first();

        if (!$invoice) {
            Log::warning('MP webhook: invoice não encontrada', ['payment_id' => $paymentId]);
            return response()->json(['ok' => true]);
        }

        // Consulta o status atual no MP
        $mp = app(\App\Services\MercadoPagoPixService::class);
        $data = $mp->fetchPayment((string) $paymentId);
        if (!$data) return response()->json(['ok' => true]);

        $status = $data['status'] ?? '';

        if ($status === 'approved' && $invoice->status !== 'paid') {
            $this->subs->markInvoicePaid($invoice->id, $data);

            // Envia e-mail de pagamento confirmado
            try {
                $r = DB::table('restaurants as r')
                    ->join('users as u', 'u.id', '=', 'r.owner_user_id')
                    ->where('r.slug', $invoice->restaurant_slug)
                    ->select('u.email', 'u.name', 'r.name as restaurant_name', 'r.slug', 'r.current_period_ends_at')
                    ->first();
                if ($r && $r->email) {
                    // Re-consulta (foi atualizado pelo markInvoicePaid)
                    $updated = DB::table('restaurants')->where('slug', $r->slug)->first();
                    app(TransactionalMailer::class)->send('payment_confirmed', $r->email, $r->name, [
                        'name'            => $r->name,
                        'restaurant_name' => $r->restaurant_name,
                        'amount'          => number_format((float) $invoice->amount, 2, ',', '.'),
                        'next_due'        => $updated->current_period_ends_at ? \Carbon\Carbon::parse($updated->current_period_ends_at)->format('d/m/Y') : '',
                        'admin_url'       => url("/admin/{$r->slug}"),
                        'subscription_url'=> url("/admin/{$r->slug}/assinatura"),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Falha ao enviar payment_confirmed', ['err' => $e->getMessage()]);
            }
        } elseif (in_array($status, ['rejected', 'cancelled'])) {
            DB::table('platform_invoices')->where('id', $invoice->id)->update([
                'status' => 'failed',
                'failure_reason' => $data['status_detail'] ?? $status,
                'mp_payload' => json_encode($data),
                'updated_at' => now(),
            ]);
        } elseif ($status === 'refunded') {
            DB::table('platform_invoices')->where('id', $invoice->id)->update([
                'status' => 'refunded',
                'mp_payload' => json_encode($data),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['ok' => true]);
    }
}
