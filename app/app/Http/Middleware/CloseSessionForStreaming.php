<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Fecha o session writer antes de responder, permitindo requisições paralelas
 * (importante para SSE, senão o PHP mantém lock e o cliente não consegue
 * abrir outras rotas em paralelo).
 */
class CloseSessionForStreaming
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->hasSession()) {
            $request->session()->save();
        }

        return $response;
    }
}
