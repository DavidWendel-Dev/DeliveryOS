<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Injeta o estado da assinatura ($subscriptionState) em todas as views do admin do restaurante.
 * Se o restaurante estiver suspenso, força tela de bloqueio (exceto rotas relacionadas à assinatura).
 */
class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('slug');
        if (!$slug) return $next($request);

        $r = DB::table('restaurants')->where('slug', $slug)->first();
        if (!$r) return $next($request);

        $trialEnds = $r->trial_ends_at ? \Carbon\Carbon::parse($r->trial_ends_at) : null;
        $periodEnds = $r->current_period_ends_at ? \Carbon\Carbon::parse($r->current_period_ends_at) : null;
        $daysLeft = null;

        // Conta dias-calendário restantes (baseado no dia, não em segundos):
        // Se hoje é 04/07 e o trial acaba 11/07, o usuário vê "7 dias" até virar 05/07.
        // Fórmula: diferença entre as DATAS (00:00), sem hora, com mínimo 0.
        // Ex.: cadastro em 04/07 10:26 → trial_ends 11/07 10:26. Hoje 04/07 → 11-4 = 7. Amanhã 05/07 → 11-5 = 6.
        if ($r->subscription_status === 'trial' && $trialEnds) {
            $daysLeft = max(0, now()->startOfDay()->diffInDays($trialEnds->copy()->startOfDay(), false));
            // Se ainda há qualquer segundo até o vencimento e o cálculo deu 0, mostra 1 (último dia).
            if ($daysLeft === 0 && $trialEnds->greaterThan(now())) {
                $daysLeft = 1;
            }
        } elseif ($r->subscription_status === 'active' && $periodEnds) {
            $daysLeft = max(0, now()->startOfDay()->diffInDays($periodEnds->copy()->startOfDay(), false));
            if ($daysLeft === 0 && $periodEnds->greaterThan(now())) {
                $daysLeft = 1;
            }
        }

        $state = [
            'status' => $r->subscription_status,
            'method' => $r->subscription_method,
            'trial_ends_at' => $trialEnds,
            'period_ends_at' => $periodEnds,
            'days_left' => $daysLeft,
            'is_trial' => $r->subscription_status === 'trial',
            'is_active' => $r->subscription_status === 'active',
            'is_suspended' => $r->subscription_status === 'suspended',
            'show_warning' => in_array($r->subscription_status, ['trial', 'past_due']) && ($daysLeft !== null && $daysLeft <= 3),
        ];
        View::share('subscriptionState', $state);

        // Se suspenso, força a tela de assinatura (a menos que já esteja acessando ela)
        if ($state['is_suspended']) {
            $currentRouteName = $request->route()?->getName();
            $allowed = ['restaurant.subscription', 'restaurant.subscription.pix', 'restaurant.subscription.check', 'admin.logout'];
            if (!in_array($currentRouteName, $allowed, true)) {
                return redirect()->route('restaurant.subscription', ['slug' => $slug])
                    ->with('warning', 'Sua assinatura está suspensa. Faça o pagamento para reativar sua loja.');
            }
        }

        return $next($request);
    }
}
