<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Restaurante;
use App\Services\FocusNfeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotaFiscalController extends Controller
{
    public function __construct(private readonly FocusNfeService $focusNfeService)
    {
    }

    public function emitirNfce(Request $request, string $slug, string $pedido): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        if ($blocked = $this->guardCnpjOnly($slug)) return $blocked;

        $order = Pedido::query()
            ->where('id', $pedido)
            ->where('restaurant_slug', $slug)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Pedido nao encontrado para este restaurante.'], 404);
        }

        $nota = $this->focusNfeService->emitirNfce($order);

        return response()->json([
            'ok' => true,
            'nota' => $nota,
        ]);
    }

    public function consultarNfce(Request $request, string $slug, string $ref): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        if ($blocked = $this->guardCnpjOnly($slug)) return $blocked;

        $nota = $this->focusNfeService->consultarNfce($ref);

        return response()->json([
            'ok' => true,
            'nota' => $nota,
        ]);
    }

    public function emitirNfe(Request $request, string $slug, string $pedido): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        if ($blocked = $this->guardCnpjOnly($slug)) return $blocked;

        $order = Pedido::query()
            ->where('id', $pedido)
            ->where('restaurant_slug', $slug)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Pedido nao encontrado para este restaurante.'], 404);
        }

        $nota = $this->focusNfeService->emitirNfe($order);

        return response()->json([
            'ok' => true,
            'nota' => $nota,
        ]);
    }

    public function consultarNfe(Request $request, string $slug, string $ref): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        if ($blocked = $this->guardCnpjOnly($slug)) return $blocked;

        $nota = $this->focusNfeService->consultarNfe($ref);

        return response()->json([
            'ok' => true,
            'nota' => $nota,
        ]);
    }

    public function cancelarNfce(Request $request, string $slug, string $ref): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        if ($blocked = $this->guardCnpjOnly($slug)) return $blocked;

        $nota = $this->focusNfeService->cancelarNfce($ref);

        return response()->json([
            'ok' => true,
            'nota' => $nota,
        ]);
    }

    /**
     * Retorna JsonResponse 422 se o restaurante for cadastrado como CPF
     * (Focus NFe só aceita CNPJ como emitente).
     */
    private function guardCnpjOnly(string $slug): ?JsonResponse
    {
        $restaurant = Restaurante::query()->where('slug', $slug)->first();
        if ($restaurant && ($restaurant->person_type ?? 'cnpj') === 'cpf') {
            return response()->json([
                'message' => 'Emissão de nota fiscal indisponível: o restaurante está cadastrado como Pessoa Física (CPF). Emissão de NFC-e/NF-e requer CNPJ (MEI serve).',
            ], 422);
        }
        return null;
    }

    private function authorizeRestaurant(Request $request, string $slug): void
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        $allowedRoles = ['restaurant_owner', 'restaurant_staff', 'admin'];
        if (! in_array($user->role, $allowedRoles, true)) {
            abort(403);
        }

        if ($user->role !== 'admin' && $user->restaurant_slug !== $slug) {
            abort(403);
        }

        $restaurantExists = Restaurante::query()->where('slug', $slug)->exists();
        if (! $restaurantExists) {
            abort(404);
        }
    }
}
