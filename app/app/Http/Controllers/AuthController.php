<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        try {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            $remember = $request->boolean('remember');

            if (! Auth::attempt($credentials, $remember)) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Credenciais invalidas.']);
            }

            $request->session()->regenerate();

            $slug = Auth::user()?->restaurant_slug;

            if (filled($slug)) {
                return redirect()->to('/admin/'.$slug);
            }

            return redirect()->to('/');
        } catch (Throwable) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Falha de conexao com o banco. Verifique o driver PostgreSQL no Apache.']);
        }
    }

    public function register(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'restaurant_name' => ['nullable', 'string', 'max:140'],
                'restaurant_slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/'],
                'email' => ['required', 'email', 'max:190', 'unique:users,email'],
                'role' => ['required', Rule::in(['restaurant_owner', 'restaurant_staff', 'customer', 'driver'])],
                'password' => ['required', 'confirmed', 'min:8'],
            ]);

            if (in_array($validated['role'], ['restaurant_owner', 'restaurant_staff'], true) && blank($validated['restaurant_name'] ?? null)) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['restaurant_name' => 'Informe o nome do restaurante para este perfil.']);
            }

            $normalizedSlug = Str::slug($validated['restaurant_slug'] ?? ($validated['restaurant_name'] ?? ''));

            if (in_array($validated['role'], ['restaurant_owner', 'restaurant_staff'], true) && blank($normalizedSlug)) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['restaurant_slug' => 'Informe um slug valido para o restaurante.']);
            }

            if (filled($normalizedSlug) && User::query()->where('restaurant_slug', $normalizedSlug)->exists()) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['restaurant_slug' => 'Este slug ja esta em uso.']);
            }

            $user = User::create([
                'name' => $validated['name'],
                'restaurant_name' => $validated['restaurant_name'] ?? null,
                'restaurant_slug' => $normalizedSlug ?: null,
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => $validated['password'],
            ]);

            if (filled($user->restaurant_slug)) {
                DB::table('restaurants')->updateOrInsert(
                    ['slug' => $user->restaurant_slug],
                    [
                        'owner_user_id' => $user->id,
                        'name' => $validated['restaurant_name'] ?: $user->name,
                        'category' => 'Pizza',
                        'description' => '',
                        'public_url' => 'deliveryos.com/'.$user->restaurant_slug,
                        'is_public' => true,
                        'accepting_orders' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            Auth::login($user);
            $request->session()->regenerate();

            if (filled($user->restaurant_slug)) {
                return redirect()->to('/admin/'.$user->restaurant_slug);
            }

            return redirect()->to('/');
        } catch (Throwable) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Falha de conexao com o banco. Verifique o driver PostgreSQL no Apache.']);
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/');
    }
}
