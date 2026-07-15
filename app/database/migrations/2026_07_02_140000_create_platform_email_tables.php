<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tabela de templates de e-mail transacional editáveis pelo super admin
        Schema::create('platform_email_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();       // welcome, trial_ending_3d, etc
            $t->string('name', 120);               // Nome legível
            $t->string('description', 255)->nullable();
            $t->string('subject', 255);
            $t->longText('body_html');
            $t->text('variables')->nullable();     // JSON: lista de variáveis suportadas
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Log de e-mails enviados
        Schema::create('platform_email_logs', function (Blueprint $t) {
            $t->id();
            $t->string('template_key', 60)->nullable()->index();
            $t->string('to_email', 255)->index();
            $t->string('to_name', 255)->nullable();
            $t->string('subject', 255);
            $t->longText('body_html')->nullable();
            $t->string('status', 20)->default('pending')->index(); // pending|sent|failed
            $t->text('error')->nullable();
            $t->json('context')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        // Adiciona settings de SMTP nas platform_settings (se ainda não existirem)
        $now = now();
        $smtpDefaults = [
            ['key' => 'mail_enabled',      'value' => '0',            'is_encrypted' => 0],
            ['key' => 'mail_host',         'value' => '',             'is_encrypted' => 0],
            ['key' => 'mail_port',         'value' => '587',          'is_encrypted' => 0],
            ['key' => 'mail_encryption',   'value' => 'tls',          'is_encrypted' => 0],
            ['key' => 'mail_username',     'value' => '',             'is_encrypted' => 0],
            ['key' => 'mail_password',     'value' => '',             'is_encrypted' => 1],
            ['key' => 'mail_from_address', 'value' => '',             'is_encrypted' => 0],
            ['key' => 'mail_from_name',    'value' => 'DeliveryOS',   'is_encrypted' => 0],
        ];
        foreach ($smtpDefaults as $s) {
            $exists = DB::table('platform_settings')->where('key', $s['key'])->exists();
            if (!$exists) {
                DB::table('platform_settings')->insert([
                    'key' => $s['key'],
                    'value' => $s['value'],
                    'is_encrypted' => $s['is_encrypted'],
                    'updated_at' => $now,
                ]);
            }
        }

        // Seeds dos templates padrão
        $templates = [
            [
                'key' => 'welcome',
                'name' => 'Boas-vindas ao onboarding',
                'description' => 'Enviado imediatamente após o cadastro em /comece-agora',
                'subject' => 'Bem-vindo ao DeliveryOS, {{restaurant_name}}!',
                'body_html' => self::welcomeBody(),
                'variables' => json_encode(['name', 'restaurant_name', 'trial_days', 'login_url', 'admin_url']),
            ],
            [
                'key' => 'trial_ending_3d',
                'name' => 'Trial acabando em 3 dias',
                'description' => 'Enviado quando faltam 3 dias para o trial acabar',
                'subject' => 'Seu período grátis acaba em 3 dias — não perca sua loja',
                'body_html' => self::trialEndingBody(3),
                'variables' => json_encode(['name', 'restaurant_name', 'days_left', 'subscription_url']),
            ],
            [
                'key' => 'trial_ending_1d',
                'name' => 'Trial acabando amanhã',
                'description' => 'Último aviso: 1 dia para o trial acabar',
                'subject' => '⏰ Amanhã sua loja será suspensa — pague agora',
                'body_html' => self::trialEndingBody(1),
                'variables' => json_encode(['name', 'restaurant_name', 'days_left', 'subscription_url']),
            ],
            [
                'key' => 'invoice_generated',
                'name' => 'Fatura gerada com PIX',
                'description' => 'Enviado quando o sistema gera uma nova fatura mensal',
                'subject' => 'Sua fatura DeliveryOS — R$ {{amount}}',
                'body_html' => self::invoiceBody(),
                'variables' => json_encode(['name', 'restaurant_name', 'amount', 'due_at', 'pix_code', 'subscription_url']),
            ],
            [
                'key' => 'payment_confirmed',
                'name' => 'Pagamento confirmado',
                'description' => 'Enviado assim que o Mercado Pago confirma o pagamento',
                'subject' => '✅ Pagamento confirmado — sua loja segue ativa',
                'body_html' => self::paymentConfirmedBody(),
                'variables' => json_encode(['name', 'restaurant_name', 'amount', 'next_due', 'admin_url']),
            ],
            [
                'key' => 'store_suspended',
                'name' => 'Loja suspensa por falta de pagamento',
                'description' => 'Enviado quando a assinatura entra em suspended',
                'subject' => 'Sua loja foi suspensa — reative agora',
                'body_html' => self::suspendedBody(),
                'variables' => json_encode(['name', 'restaurant_name', 'subscription_url']),
            ],
        ];
        foreach ($templates as $tpl) {
            DB::table('platform_email_templates')->insert(array_merge($tpl, [
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_email_logs');
        Schema::dropIfExists('platform_email_templates');
        DB::table('platform_settings')->whereIn('key', [
            'mail_enabled', 'mail_host', 'mail_port', 'mail_encryption',
            'mail_username', 'mail_password', 'mail_from_address', 'mail_from_name',
        ])->delete();
    }

    private static function baseWrap(string $inner): string
    {
        return '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #eee;">
  <div style="background:linear-gradient(135deg,#FF5500,#FF7A2E);padding:24px;color:#fff;">
    <div style="font-size:22px;font-weight:800;">Delivery<span style="opacity:.9;">OS</span></div>
  </div>
  <div style="padding:28px 24px;color:#0F172A;font-size:15px;line-height:1.6;">
' . $inner . '
  </div>
  <div style="padding:16px 24px;background:#FAFAF8;color:#64748B;font-size:12px;text-align:center;border-top:1px solid #eee;">
    DeliveryOS — plataforma completa para o seu delivery.
  </div>
</div>';
    }

    private static function welcomeBody(): string
    {
        return self::baseWrap('
    <h2 style="margin:0 0 12px;color:#FF5500;">Bem-vindo, {{name}}! 🎉</h2>
    <p>Sua loja <strong>{{restaurant_name}}</strong> está pronta pra receber pedidos!</p>
    <p>Você tem <strong>{{trial_days}} dias grátis</strong> pra testar tudo. Sem cartão, sem compromisso.</p>
    <p style="margin:24px 0;">
      <a href="{{admin_url}}" style="background:#FF5500;color:#fff;padding:12px 24px;border-radius:100px;text-decoration:none;font-weight:700;display:inline-block;">Abrir meu painel →</a>
    </p>
    <h3 style="margin:20px 0 8px;font-size:16px;">Primeiros passos:</h3>
    <ol style="padding-left:20px;color:#334155;">
      <li>Cadastre seus produtos no cardápio</li>
      <li>Configure formas de pagamento (Mercado Pago, dinheiro, cartão)</li>
      <li>Adicione seus entregadores</li>
      <li>Compartilhe o link da sua loja: <strong>{{admin_url}}</strong></li>
    </ol>
    <p style="margin-top:24px;color:#64748B;font-size:13px;">Precisa de ajuda? Responda este e-mail.</p>
        ');
    }

    private static function trialEndingBody(int $days): string
    {
        $emoji = $days === 1 ? '⏰' : '⚠️';
        $tone = $days === 1 ? 'Sua loja será suspensa amanhã' : 'Faltam poucos dias';
        return self::baseWrap('
    <h2 style="margin:0 0 12px;color:#B45309;">' . $emoji . ' ' . $tone . '</h2>
    <p>Oi, {{name}}!</p>
    <p>Seu período grátis do <strong>{{restaurant_name}}</strong> termina em <strong>{{days_left}} dia(s)</strong>.</p>
    <p>Pra continuar recebendo pedidos, faça o pagamento da mensalidade (R$ 20,00) via PIX. Leva menos de 1 minuto.</p>
    <p style="margin:24px 0;">
      <a href="{{subscription_url}}" style="background:#FF5500;color:#fff;padding:12px 24px;border-radius:100px;text-decoration:none;font-weight:700;display:inline-block;">Pagar minha mensalidade →</a>
    </p>
    <p style="color:#64748B;font-size:13px;">Se sua loja for suspensa, seus clientes não conseguirão fazer pedidos até o pagamento ser confirmado.</p>
        ');
    }

    private static function invoiceBody(): string
    {
        return self::baseWrap('
    <h2 style="margin:0 0 12px;">Sua fatura chegou 💳</h2>
    <p>Olá, {{name}}!</p>
    <p>A mensalidade do <strong>{{restaurant_name}}</strong> foi gerada:</p>
    <div style="background:#FAFAF8;border:1px solid #eee;border-radius:8px;padding:16px;margin:16px 0;">
      <div style="display:flex;justify-content:space-between;margin-bottom:8px;"><span style="color:#64748B;">Valor</span><strong>R$ {{amount}}</strong></div>
      <div style="display:flex;justify-content:space-between;"><span style="color:#64748B;">Vencimento</span><strong>{{due_at}}</strong></div>
    </div>
    <p><strong>Código PIX Copia e Cola:</strong></p>
    <textarea readonly style="width:100%;padding:10px;font-family:monospace;font-size:11px;border:1px solid #ddd;border-radius:6px;">{{pix_code}}</textarea>
    <p style="margin:24px 0;">
      <a href="{{subscription_url}}" style="background:#FF5500;color:#fff;padding:12px 24px;border-radius:100px;text-decoration:none;font-weight:700;display:inline-block;">Ver QR Code no painel →</a>
    </p>
        ');
    }

    private static function paymentConfirmedBody(): string
    {
        return self::baseWrap('
    <h2 style="margin:0 0 12px;color:#059669;">✅ Pagamento confirmado</h2>
    <p>Oi, {{name}}!</p>
    <p>Recebemos o pagamento de <strong>R$ {{amount}}</strong> do <strong>{{restaurant_name}}</strong>.</p>
    <p>Sua assinatura foi renovada. Próximo vencimento: <strong>{{next_due}}</strong>.</p>
    <p style="margin:24px 0;">
      <a href="{{admin_url}}" style="background:#FF5500;color:#fff;padding:12px 24px;border-radius:100px;text-decoration:none;font-weight:700;display:inline-block;">Abrir meu painel →</a>
    </p>
    <p style="color:#64748B;font-size:13px;">Obrigado por continuar com o DeliveryOS!</p>
        ');
    }

    private static function suspendedBody(): string
    {
        return self::baseWrap('
    <h2 style="margin:0 0 12px;color:#DC2626;">Sua loja foi suspensa 🚫</h2>
    <p>Oi, {{name}},</p>
    <p>O <strong>{{restaurant_name}}</strong> foi suspenso por falta de pagamento. Seus clientes não conseguem mais fazer pedidos.</p>
    <p>Não se preocupe: seus dados estão seguros. Pra reativar, basta pagar a fatura pendente.</p>
    <p style="margin:24px 0;">
      <a href="{{subscription_url}}" style="background:#DC2626;color:#fff;padding:12px 24px;border-radius:100px;text-decoration:none;font-weight:700;display:inline-block;">Reativar minha loja →</a>
    </p>
        ');
    }
};
