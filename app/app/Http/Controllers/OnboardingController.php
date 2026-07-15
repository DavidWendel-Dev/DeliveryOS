<?php

namespace App\Http\Controllers;

use App\Services\PlatformSettings;
use App\Services\TransactionalMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OnboardingController extends Controller
{
    /**
     * Página pública /comece-agora — form de cadastro.
     */
    public function show()
    {
        $trialDays = PlatformSettings::int('trial_days', 7);
        $price = PlatformSettings::float('subscription_price', 20.00);
        return view('onboarding.comece-agora', compact('trialDays', 'price'));
    }

    /**
     * Cria o dono + o restaurante em trial + faz login.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'owner_name'      => ['required', 'string', 'max:255'],
            'owner_email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_password'  => ['required', 'string', 'min:8'],
            'owner_whatsapp'  => ['required', 'string', 'max:25'],
            'restaurant_name' => ['required', 'string', 'max:255'],
            'restaurant_slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', 'unique:restaurants,slug'],
            'category'        => ['nullable', 'string', 'max:80'],
            'person_type'     => ['required', 'in:cpf,cnpj'],
            'document_number' => ['required', 'string', 'max:20'],
            'accept_terms'    => ['accepted'],
        ], [
            'owner_email.unique' => 'Este e-mail já está cadastrado. Faça login em /login.',
            'owner_whatsapp.required' => 'Informe seu WhatsApp com DDD.',
            'restaurant_slug.regex' => 'O link só pode ter letras minúsculas, números e hífen.',
            'restaurant_slug.unique' => 'Este link já está em uso. Escolha outro.',
            'person_type.required' => 'Selecione se o cadastro é como CPF ou CNPJ.',
            'person_type.in' => 'Tipo de pessoa inválido.',
            'document_number.required' => 'Informe o número do documento (CPF ou CNPJ).',
            'accept_terms.accepted' => 'Você precisa aceitar os termos.',
        ]);

        // Normaliza o WhatsApp para apenas dígitos e valida (DDD + 8 ou 9 dígitos = 10 ou 11 no total).
        $whatsappDigits = preg_replace('/\D+/', '', (string) $data['owner_whatsapp']);
        if (strlen($whatsappDigits) < 10 || strlen($whatsappDigits) > 11) {
            return back()->withInput()->withErrors([
                'owner_whatsapp' => 'WhatsApp inválido. Use o formato (DDD)99999-9999.',
            ]);
        }
        $data['owner_whatsapp'] = $whatsappDigits;

        // Normaliza o documento para apenas dígitos e valida tamanho conforme o tipo.
        $docDigits = preg_replace('/\D+/', '', (string) $data['document_number']);
        if ($data['person_type'] === 'cpf' && strlen($docDigits) !== 11) {
            return back()->withInput()->withErrors([
                'document_number' => 'CPF inválido. Informe os 11 dígitos.',
            ]);
        }
        if ($data['person_type'] === 'cnpj' && strlen($docDigits) !== 14) {
            return back()->withInput()->withErrors([
                'document_number' => 'CNPJ inválido. Informe os 14 dígitos.',
            ]);
        }

        $trialDays = PlatformSettings::int('trial_days', 7);
        $slug = $data['restaurant_slug'];

        DB::transaction(function () use ($data, $slug, $trialDays, $docDigits) {
            $userId = DB::table('users')->insertGetId([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['owner_password']),
                'whatsapp' => $data['owner_whatsapp'],
                'restaurant_name' => $data['restaurant_name'],
                'restaurant_slug' => $slug,
                'role' => 'restaurant_owner',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('restaurants')->insert([
                'owner_user_id' => $userId,
                'slug' => $slug,
                'name' => $data['restaurant_name'],
                'category' => $data['category'] ?? 'Pizza',
                'status' => 'ativo',
                'accepting_orders' => true,
                'is_public' => true,
                'person_type' => $data['person_type'],
                'cpf' => $data['person_type'] === 'cpf' ? $docDigits : null,
                'cnpj' => $data['person_type'] === 'cnpj' ? $docDigits : null,
                'subscription_status' => 'trial',
                'subscription_method' => null,
                'trial_ends_at' => now()->addDays($trialDays),
                'current_period_ends_at' => now()->addDays($trialDays),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        // Login automático
        $user = DB::table('users')->where('email', $data['owner_email'])->first();
        Auth::guard('web')->loginUsingId($user->id);

        // Envia e-mail de boas-vindas (silencioso: falha não bloqueia o cadastro)
        try {
            app(TransactionalMailer::class)->send('welcome', $user->email, $user->name, [
                'name'            => $user->name,
                'restaurant_name' => $data['restaurant_name'],
                'trial_days'      => $trialDays,
                'login_url'       => url('/login'),
                'admin_url'       => url("/admin/{$slug}"),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Falha ao enviar boas-vindas', ['err' => $e->getMessage()]);
        }

        return redirect(url("/admin/{$slug}"))->with('success', "Loja criada! Você tem {$trialDays} dias grátis para testar tudo.");
    }

    /**
     * AJAX: sugere um slug único a partir do nome do restaurante.
     */
    public function suggestSlug(Request $request)
    {
        $base = Str::slug($request->query('name', ''), '-');
        if ($base === '') return response()->json(['slug' => '']);

        $slug = $base;
        $i = 1;
        while (DB::table('restaurants')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
            if ($i > 50) { $slug = $base.'-'.Str::random(4); break; }
        }
        return response()->json(['slug' => $slug]);
    }
}
