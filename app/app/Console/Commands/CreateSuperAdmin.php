<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'superadmin:create
        {--email= : E-mail do super admin}
        {--name= : Nome completo}
        {--password= : Senha (opcional, gera aleatória se omitida)}';

    protected $description = 'Cria um novo usuário com role=super_admin (bootstrap inicial do painel).';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('E-mail');
        $name = $this->option('name') ?: $this->ask('Nome');
        $password = $this->option('password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail inválido.');
            return self::FAILURE;
        }

        if (!$password) {
            $password = Str::random(14);
            $this->warn("Senha temporária gerada: {$password}");
        }

        if (strlen($password) < 8) {
            $this->error('A senha precisa ter pelo menos 8 caracteres.');
            return self::FAILURE;
        }

        $existing = DB::table('users')->where('email', $email)->first();

        if ($existing) {
            if (!$this->confirm("Usuário {$email} já existe. Promover para super_admin?", true)) {
                return self::FAILURE;
            }
            DB::table('users')->where('id', $existing->id)->update([
                'role' => 'super_admin',
                'password' => Hash::make($password),
                'name' => $name ?: $existing->name,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'updated_at' => now(),
            ]);
            $this->info("Usuário promovido para super_admin.");
        } else {
            DB::table('users')->insert([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'restaurant_slug' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->info("Super admin criado com sucesso.");
        }

        $this->line('');
        $this->line("  E-mail:  <fg=cyan>{$email}</>");
        $this->line("  Senha:   <fg=cyan>{$password}</>");
        $this->line("  URL:     <fg=cyan>".config('app.url')."/superadmin/login</>");
        $this->line('');
        $this->warn('No primeiro login será solicitado configurar o Google Authenticator.');

        return self::SUCCESS;
    }
}
