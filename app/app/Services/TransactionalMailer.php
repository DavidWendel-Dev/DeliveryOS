<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

/**
 * Envio de e-mail transacional usando SMTP configurado pelo super admin.
 * Renderiza templates gravados em platform_email_templates com variáveis {{var}}.
 * Registra tudo em platform_email_logs.
 */
class TransactionalMailer
{
    /**
     * Envia um e-mail usando o template especificado.
     *
     * @param  string  $templateKey  Ex: welcome, trial_ending_3d, invoice_generated
     * @param  string  $toEmail
     * @param  string|null  $toName
     * @param  array  $vars  Variáveis para substituir no template
     * @return array  ['ok' => bool, 'log_id' => int|null, 'error' => string|null]
     */
    public function send(string $templateKey, string $toEmail, ?string $toName, array $vars = []): array
    {
        // Kill switch global
        if (!PlatformSettings::bool('mail_enabled')) {
            return $this->logAndReturn($templateKey, $toEmail, $toName, '(envio desabilitado)', '', 'failed', 'mail_enabled=false', $vars);
        }

        $tpl = DB::table('platform_email_templates')
            ->where('key', $templateKey)
            ->where('is_active', true)
            ->first();

        if (!$tpl) {
            return $this->logAndReturn($templateKey, $toEmail, $toName, '(template não encontrado)', '', 'failed', 'template inexistente ou inativo', $vars);
        }

        $subject = $this->render($tpl->subject, $vars);
        $body    = $this->render($tpl->body_html, $vars);

        // Grava como pending
        $logId = DB::table('platform_email_logs')->insertGetId([
            'template_key' => $templateKey,
            'to_email'     => $toEmail,
            'to_name'      => $toName,
            'subject'      => $subject,
            'body_html'    => $body,
            'status'       => 'pending',
            'context'      => json_encode($vars),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        try {
            $this->dispatchSmtp($toEmail, $toName, $subject, $body);

            DB::table('platform_email_logs')->where('id', $logId)->update([
                'status'  => 'sent',
                'sent_at' => now(),
                'updated_at' => now(),
            ]);

            return ['ok' => true, 'log_id' => $logId, 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('TransactionalMailer falhou', ['template' => $templateKey, 'to' => $toEmail, 'err' => $e->getMessage()]);
            DB::table('platform_email_logs')->where('id', $logId)->update([
                'status' => 'failed',
                'error'  => mb_substr($e->getMessage(), 0, 2000),
                'updated_at' => now(),
            ]);
            return ['ok' => false, 'log_id' => $logId, 'error' => $e->getMessage()];
        }
    }

    /**
     * Envio de teste (não usa template, apenas valida SMTP).
     */
    public function sendTest(string $toEmail): array
    {
        if (!PlatformSettings::get('mail_host')) {
            return ['ok' => false, 'error' => 'Configure o servidor SMTP antes de testar.'];
        }
        try {
            $this->dispatchSmtp($toEmail, null, 'DeliveryOS — E-mail de teste ✅', '<p>Se você recebeu este e-mail, seu SMTP está configurado corretamente.</p><p>Data: ' . now()->format('d/m/Y H:i:s') . '</p>');
            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Reenvia um log existente que falhou.
     */
    public function resend(int $logId): array
    {
        $log = DB::table('platform_email_logs')->where('id', $logId)->first();
        if (!$log) return ['ok' => false, 'error' => 'Log não encontrado'];

        try {
            $this->dispatchSmtp($log->to_email, $log->to_name, $log->subject, $log->body_html ?: '');
            DB::table('platform_email_logs')->where('id', $logId)->update([
                'status'  => 'sent',
                'sent_at' => now(),
                'error'   => null,
                'updated_at' => now(),
            ]);
            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            DB::table('platform_email_logs')->where('id', $logId)->update([
                'error' => mb_substr($e->getMessage(), 0, 2000),
                'updated_at' => now(),
            ]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Substitui {{variavel}} pelo valor correspondente.
     */
    private function render(string $template, array $vars): string
    {
        foreach ($vars as $k => $v) {
            $template = str_replace('{{' . $k . '}}', (string) $v, $template);
        }
        // Remove variáveis não substituídas (evita mostrar {{foo}} no e-mail final)
        return preg_replace('/\{\{[a-zA-Z0-9_]+\}\}/', '', $template);
    }

    /**
     * Constrói transporte SMTP a partir das platform_settings e envia.
     */
    private function dispatchSmtp(string $toEmail, ?string $toName, string $subject, string $bodyHtml): void
    {
        $host = PlatformSettings::get('mail_host');
        $port = (int) PlatformSettings::get('mail_port', 587);
        $user = PlatformSettings::get('mail_username');
        $pass = PlatformSettings::get('mail_password');
        $enc  = PlatformSettings::get('mail_encryption', 'tls');
        $fromAddress = PlatformSettings::get('mail_from_address');
        $fromName    = PlatformSettings::get('mail_from_name', 'DeliveryOS');

        if (!$host || !$fromAddress) {
            throw new \RuntimeException('SMTP não configurado (mail_host ou mail_from_address vazios)');
        }

        $scheme = 'smtp';
        $userEnc = rawurlencode((string) $user);
        $passEnc = rawurlencode((string) $pass);
        $auth = $user ? "{$userEnc}:{$passEnc}@" : '';
        $tlsQuery = '';
        if ($enc === 'tls') $tlsQuery = '?encryption=tls';
        elseif ($enc === 'ssl') $tlsQuery = '?encryption=ssl';

        $dsn = "{$scheme}://{$auth}{$host}:{$port}{$tlsQuery}";
        $transport = Transport::fromDsn($dsn);
        $mailer = new Mailer($transport);

        $email = (new Email())
            ->from(sprintf('%s <%s>', $fromName, $fromAddress))
            ->to($toName ? sprintf('%s <%s>', $toName, $toEmail) : $toEmail)
            ->subject($subject)
            ->html($bodyHtml);

        $mailer->send($email);
    }

    private function logAndReturn(string $tpl, string $to, ?string $name, string $subject, string $body, string $status, string $err, array $vars): array
    {
        $id = DB::table('platform_email_logs')->insertGetId([
            'template_key' => $tpl,
            'to_email'     => $to,
            'to_name'      => $name,
            'subject'      => $subject,
            'body_html'    => $body,
            'status'       => $status,
            'error'        => $err,
            'context'      => json_encode($vars),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
        return ['ok' => false, 'log_id' => $id, 'error' => $err];
    }
}
