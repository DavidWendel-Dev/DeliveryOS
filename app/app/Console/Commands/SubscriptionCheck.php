<?php

namespace App\Console\Commands;

use App\Services\PlatformSettings;
use App\Services\SubscriptionService;
use App\Services\TransactionalMailer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Comando diário para manutenção das assinaturas:
 *  - Trials expirados sem pagamento → suspende + e-mail
 *  - Trials vencendo em 3d / 1d → envia e-mail de aviso
 *  - Assinaturas past_due com prazo de graça vencido → suspende + e-mail
 *  - Assinaturas active com período expirando em breve → cria fatura pendente + e-mail com PIX
 */
class SubscriptionCheck extends Command
{
    protected $signature = 'subscription:check {--dry : Simula sem alterar dados}';
    protected $description = 'Verifica trials/renovações e suspende inadimplentes';

    public function handle(SubscriptionService $subs, TransactionalMailer $mailer): int
    {
        $graceDays = PlatformSettings::int('grace_days_after_due', 3);
        $price = PlatformSettings::float('subscription_price', 20.00);
        $dry = (bool) $this->option('dry');
        $suspended = 0; $renewals = 0; $warnings = 0;

        // ── 1. Trials expirados
        $expiredTrials = DB::table('restaurants')
            ->where('subscription_status', 'trial')
            ->where('trial_ends_at', '<=', now()->subDay())
            ->get();

        foreach ($expiredTrials as $r) {
            $this->line("Trial expirado: /{$r->slug}");
            if (!$dry) {
                $subs->suspend($r->slug, 'trial_expired');
                $this->sendMail($mailer, $r->slug, 'store_suspended');
            }
            $suspended++;
        }

        // ── 2. Avisos de trial acabando (3 dias e 1 dia)
        foreach ([3 => 'trial_ending_3d', 1 => 'trial_ending_1d'] as $d => $tplKey) {
            $ending = DB::table('restaurants')
                ->where('subscription_status', 'trial')
                ->whereBetween('trial_ends_at', [now()->addDays($d), now()->addDays($d)->addDay()])
                ->get();
            foreach ($ending as $r) {
                $this->line("Aviso trial ({$d}d): /{$r->slug}");
                if (!$dry) $this->sendMail($mailer, $r->slug, $tplKey, ['days_left' => $d]);
                $warnings++;
            }
        }

        // ── 3. Assinaturas active vencidas + graça expirada
        $overdue = DB::table('restaurants')
            ->where('subscription_status', 'active')
            ->where('current_period_ends_at', '<=', now()->subDays($graceDays))
            ->get();

        foreach ($overdue as $r) {
            $this->line("Sem pagamento há mais de {$graceDays}d: /{$r->slug}");
            if (!$dry) {
                $subs->suspend($r->slug, 'past_due');
                $this->sendMail($mailer, $r->slug, 'store_suspended');
            }
            $suspended++;
        }

        // ── 4. Cria fatura pendente para active próximo do vencimento (3 dias antes)
        $renewing = DB::table('restaurants')
            ->where('subscription_status', 'active')
            ->whereBetween('current_period_ends_at', [now(), now()->addDays(3)])
            ->get();

        foreach ($renewing as $r) {
            $has = DB::table('platform_invoices')
                ->where('restaurant_slug', $r->slug)->where('status', 'pending')->exists();
            if ($has) continue;
            $this->line("Renovação próxima: /{$r->slug}");
            if (!$dry) {
                try {
                    $result = $subs->createOrGetPixInvoice($r->slug);
                    $renewals++;
                    // Envia e-mail com o PIX
                    $this->sendMail($mailer, $r->slug, 'invoice_generated', [
                        'amount'   => number_format($price, 2, ',', '.'),
                        'due_at'   => \Carbon\Carbon::parse($r->current_period_ends_at)->format('d/m/Y'),
                        'pix_code' => $result['pix_qr_code'] ?? '',
                    ]);
                } catch (\Throwable $e) {
                    $this->warn("Falha ao gerar PIX para /{$r->slug}: ".$e->getMessage());
                }
            }
        }

        $this->info("Concluído. Suspensos: {$suspended} | Avisos: {$warnings} | Renovações: {$renewals}".($dry ? ' (dry-run)' : ''));
        return self::SUCCESS;
    }

    /**
     * Envia e-mail para o dono do restaurante com variáveis padrão preenchidas.
     */
    private function sendMail(TransactionalMailer $mailer, string $slug, string $templateKey, array $extra = []): void
    {
        $data = DB::table('restaurants as r')
            ->join('users as u', 'u.id', '=', 'r.owner_user_id')
            ->where('r.slug', $slug)
            ->select('u.email', 'u.name', 'r.name as restaurant_name')
            ->first();

        if (!$data || !$data->email) return;

        $vars = array_merge([
            'name'             => $data->name,
            'restaurant_name'  => $data->restaurant_name,
            'admin_url'        => url("/admin/{$slug}"),
            'subscription_url' => url("/admin/{$slug}/assinatura"),
            'login_url'        => url('/login'),
        ], $extra);

        try {
            $mailer->send($templateKey, $data->email, $data->name, $vars);
        } catch (\Throwable $e) {
            $this->warn("E-mail {$templateKey} falhou para {$data->email}: ".$e->getMessage());
        }
    }
}
