<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\PlatformSettings;
use App\Services\TransactionalMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailController extends Controller
{
    /** Página de configuração SMTP. */
    public function config()
    {
        $settings = [
            'mail_enabled'      => PlatformSettings::bool('mail_enabled'),
            'mail_host'         => PlatformSettings::get('mail_host', ''),
            'mail_port'         => PlatformSettings::get('mail_port', '587'),
            'mail_encryption'   => PlatformSettings::get('mail_encryption', 'tls'),
            'mail_username'     => PlatformSettings::get('mail_username', ''),
            'mail_password'     => PlatformSettings::get('mail_password', '') ? '••••••••' : '',
            'mail_from_address' => PlatformSettings::get('mail_from_address', ''),
            'mail_from_name'    => PlatformSettings::get('mail_from_name', 'DeliveryOS'),
        ];
        return view('superadmin.emails.config', compact('settings'));
    }

    /** Salva as configurações de SMTP. */
    public function saveConfig(Request $request)
    {
        $data = $request->validate([
            'mail_host'         => 'nullable|string|max:191',
            'mail_port'         => 'nullable|integer|between:1,65535',
            'mail_encryption'   => 'nullable|in:tls,ssl,none',
            'mail_username'     => 'nullable|string|max:191',
            'mail_password'     => 'nullable|string|max:255',
            'mail_from_address' => 'nullable|email:rfc|max:191',
            'mail_from_name'    => 'nullable|string|max:120',
            'mail_enabled'      => 'nullable',
        ]);

        PlatformSettings::set('mail_enabled',      $request->boolean('mail_enabled') ? '1' : '0');
        PlatformSettings::set('mail_host',         $data['mail_host'] ?? '');
        PlatformSettings::set('mail_port',         (string) ($data['mail_port'] ?? 587));
        PlatformSettings::set('mail_encryption',   $data['mail_encryption'] ?? 'tls');
        PlatformSettings::set('mail_username',     $data['mail_username'] ?? '');
        // Password: só atualiza se preenchido (para não sobrescrever quando exibe "••••••••")
        if (!empty($data['mail_password']) && $data['mail_password'] !== '••••••••') {
            PlatformSettings::set('mail_password', $data['mail_password']);
        }
        PlatformSettings::set('mail_from_address', $data['mail_from_address'] ?? '');
        PlatformSettings::set('mail_from_name',    $data['mail_from_name'] ?? 'DeliveryOS');

        return back()->with('success', 'Configurações de e-mail salvas!');
    }

    /** Dispara e-mail de teste para validar SMTP. */
    public function sendTest(Request $request, TransactionalMailer $mailer)
    {
        $data = $request->validate([
            'to' => 'required|email',
        ]);
        $r = $mailer->sendTest($data['to']);
        if ($r['ok']) {
            return back()->with('success', "E-mail de teste enviado para {$data['to']}!");
        }
        return back()->with('error', 'Falha ao enviar: ' . $r['error']);
    }

    /** Lista todos os templates. */
    public function templates()
    {
        $templates = DB::table('platform_email_templates')->orderBy('id')->get();
        return view('superadmin.emails.templates.index', compact('templates'));
    }

    /** Formulário de edição de um template. */
    public function editTemplate(string $key)
    {
        $tpl = DB::table('platform_email_templates')->where('key', $key)->first();
        if (!$tpl) abort(404);
        $variables = json_decode($tpl->variables ?? '[]', true) ?: [];
        return view('superadmin.emails.templates.edit', compact('tpl', 'variables'));
    }

    /** Salva um template. */
    public function updateTemplate(Request $request, string $key)
    {
        $tpl = DB::table('platform_email_templates')->where('key', $key)->first();
        if (!$tpl) abort(404);

        $data = $request->validate([
            'name'      => 'required|string|max:120',
            'subject'   => 'required|string|max:255',
            'body_html' => 'required|string',
            'is_active' => 'nullable',
        ]);

        DB::table('platform_email_templates')->where('key', $key)->update([
            'name'      => $data['name'],
            'subject'   => $data['subject'],
            'body_html' => $data['body_html'],
            'is_active' => $request->boolean('is_active'),
            'updated_at' => now(),
        ]);

        return redirect()->route('superadmin.emails.templates')->with('success', 'Template atualizado!');
    }

    /** Envia um teste do template específico usando dados fake. */
    public function testTemplate(Request $request, string $key, TransactionalMailer $mailer)
    {
        $data = $request->validate(['to' => 'required|email']);
        $vars = [
            'name'             => 'João Teste',
            'restaurant_name'  => 'Pizzaria Exemplo',
            'trial_days'       => 7,
            'days_left'        => 3,
            'amount'           => '20,00',
            'due_at'           => now()->addDays(3)->format('d/m/Y'),
            'next_due'         => now()->addDays(30)->format('d/m/Y'),
            'pix_code'         => '00020126410014BR.GOV.BCB.PIX0119teste@deliveryos.com...',
            'admin_url'        => url('/admin/pizzaria-exemplo'),
            'subscription_url' => url('/admin/pizzaria-exemplo/assinatura'),
            'login_url'        => url('/login'),
        ];
        $r = $mailer->send($key, $data['to'], 'Teste', $vars);
        if ($r['ok']) return back()->with('success', "Teste do template '{$key}' enviado para {$data['to']}!");
        return back()->with('error', 'Falha: ' . $r['error']);
    }

    /** Log de e-mails enviados. */
    public function logs(Request $request)
    {
        $q = DB::table('platform_email_logs')->orderByDesc('id');
        if ($s = $request->get('status')) $q->where('status', $s);
        if ($t = $request->get('template')) $q->where('template_key', $t);
        if ($e = $request->get('email')) $q->where('to_email', 'like', "%{$e}%");
        $logs = $q->paginate(30)->withQueryString();

        $stats = [
            'total'  => DB::table('platform_email_logs')->count(),
            'sent'   => DB::table('platform_email_logs')->where('status', 'sent')->count(),
            'failed' => DB::table('platform_email_logs')->where('status', 'failed')->count(),
            'today'  => DB::table('platform_email_logs')->whereDate('created_at', today())->count(),
        ];

        return view('superadmin.emails.logs', compact('logs', 'stats'));
    }

    /** Reenvia um log que falhou. */
    public function resendLog(int $id, TransactionalMailer $mailer)
    {
        $r = $mailer->resend($id);
        if ($r['ok']) return back()->with('success', 'E-mail reenviado com sucesso!');
        return back()->with('error', 'Falha: ' . $r['error']);
    }
}
