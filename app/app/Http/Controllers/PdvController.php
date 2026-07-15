<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * PDV do salão — pedidos presenciais de mesa.
 *
 * URL base: /pdv/{slug}
 * Autenticação: sessão de garçom (waiter_sessions) via bearer token no header
 * ou cookie de PDV. Cada restaurante tem seus próprios garçons.
 */
class PdvController extends Controller
{
    // ========= Páginas HTML =========

    public function loginPage(Request $request, string $slug): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name', 'slug']);
        abort_if(! $restaurant, 404);
        return view('pdv.login', [
            'restaurantSlug' => $slug,
            'restaurantName' => (string) ($restaurant->name ?? 'Restaurante'),
        ]);
    }

    public function appPage(Request $request, string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name', 'slug']);
        abort_if(! $restaurant, 404);

        // Se for o dono do restaurante logado no painel admin (sessão web),
        // gera um token bearer temporário para o PDV — sem exigir login de garçom.
        $ownerToken = null;
        $ownerName = null;
        $user = $request->user();
        if ($user && ($user->role === 'admin' || (($user->restaurant_slug ?? null) === $slug && $user->role === 'restaurant_owner'))) {
            $ownerToken = \Illuminate\Support\Str::random(64);
            $ownerName = $user->name;
            DB::table('waiter_sessions')->insert([
                'waiter_id' => 0,
                'restaurant_slug' => $slug,
                'token_hash' => hash('sha256', 'owner:' . $ownerToken),
                'last_seen_at' => now(),
                'expires_at' => now()->addHours(12),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return view('pdv.app', [
            'restaurantSlug' => $slug,
            'restaurantName' => (string) ($restaurant->name ?? 'Restaurante'),
            'ownerToken' => $ownerToken,
            'ownerName' => $ownerName,
        ]);
    }

    // ========= API =========

    public function apiLogin(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);
        $phone = $this->normalizePhone($data['phone']);
        if ($phone === '') {
            return response()->json(['message' => 'Telefone invalido.'], 422);
        }

        $waiter = DB::table('waiters')
            ->where('restaurant_slug', $slug)
            ->where('is_active', true)
            ->get()
            ->first(function ($row) use ($phone) {
                return $phone === $this->normalizePhone($row->phone);
            });

        if (! $waiter || ! Hash::check($data['password'], $waiter->password)) {
            return response()->json(['message' => 'Credenciais invalidas.'], 422);
        }

        DB::table('waiter_sessions')->where('waiter_id', $waiter->id)->whereNull('revoked_at')->update([
            'revoked_at' => now(), 'updated_at' => now(),
        ]);

        $tokenRaw = Str::random(64);
        DB::table('waiter_sessions')->insert([
            'waiter_id' => $waiter->id,
            'restaurant_slug' => $slug,
            'token_hash' => hash('sha256', $tokenRaw),
            'last_seen_at' => now(),
            'expires_at' => now()->addDays(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'token' => $tokenRaw,
            'waiter' => ['id' => $waiter->id, 'name' => $waiter->name],
        ]);
    }

    public function apiLogout(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['ok' => true]);
        DB::table('waiter_sessions')->where('waiter_id', $waiter->id)->whereNull('revoked_at')->update([
            'revoked_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['ok' => true]);
    }

    public function apiMe(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        return response()->json(['ok' => true, 'waiter' => [
            'id' => $waiter->id,
            'name' => $waiter->name,
            'is_owner' => (bool) ($waiter->is_owner ?? false),
        ]]);
    }

    /**
     * Lista mesas com estado agregado: livre / ocupada (pedidos abertos) / pagando / com chamado.
     */
    public function apiTablesOverview(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $tables = DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->orderBy('position')->orderBy('id')
            ->get();

        // Agrega pedidos abertos por table_label.
        $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
        $ordersByTable = DB::table('orders')
            ->select('table_label', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(total) as total_sum'))
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->whereIn('status', $openStatuses)
            ->groupBy('table_label')
            ->get()
            ->keyBy('table_label');

        // Chamados pendentes por table_id.
        $callsByTable = DB::table('table_waiter_calls')
            ->select('table_id', DB::raw('COUNT(*) as n'))
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->groupBy('table_id')
            ->get()
            ->keyBy('table_id');

        $out = $tables->map(function ($t) use ($ordersByTable, $callsByTable) {
            $orders = $ordersByTable->get($t->label);
            $calls = $callsByTable->get($t->id);
            $ordersCount = $orders ? (int) $orders->orders_count : 0;
            $totalSum = $orders ? (float) $orders->total_sum : 0.0;
            $callsPending = $calls ? (int) $calls->n : 0;

            $status = 'free';
            if ($callsPending > 0) $status = 'calling';
            elseif ($ordersCount > 0) $status = 'occupied';

            return [
                'id' => (int) $t->id,
                'label' => (string) $t->label,
                'capacity' => $t->capacity ? (int) $t->capacity : null,
                'is_active' => (bool) $t->is_active,
                'orders_count' => $ordersCount,
                'total' => round($totalSum, 2),
                'calls_pending' => $callsPending,
                'status' => $status,
            ];
        });

        return response()->json([
            'ok' => true,
            'tables' => $out,
            'summary' => [
                'total_hall_today' => $this->hallRevenueToday($slug),
                'pending_calls' => $out->sum('calls_pending'),
            ],
        ]);
    }

    /**
     * Detalhe da comanda de uma mesa: todos os pedidos abertos + itens + total.
     */
    public function apiTableBill(Request $request, string $slug, int $table): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $tableRow = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $tableRow) return response()->json(['message' => 'Mesa nao encontrada.'], 404);

        $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
        $orders = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('table_label', $tableRow->label)
            ->whereIn('status', $openStatuses)
            ->orderBy('id')
            ->get()
            ->map(function ($o) {
                $items = json_decode($o->items, true);
                return [
                    'id' => (int) $o->id,
                    'order_number' => (int) $o->order_number,
                    'status' => (string) $o->status,
                    'total' => (float) $o->total,
                    'payment_method' => (string) $o->payment_method,
                    'created_at' => $o->created_at,
                    'items' => is_array($items) && isset($items['items']) ? $items['items'] : (is_array($items) ? $items : []),
                ];
            });

        $subtotal = round($orders->sum('total'), 2);

        return response()->json([
            'ok' => true,
            'table' => ['id' => (int) $tableRow->id, 'label' => (string) $tableRow->label],
            'orders' => $orders,
            'subtotal' => $subtotal,
            'total' => $subtotal, // Sem taxa de serviço (conforme escolha do dono).
        ]);
    }

    /**
     * Garçom adiciona itens à mesa (cria um novo order 'mesa').
     */
    public function apiAddItems(Request $request, string $slug, int $table): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $tableRow = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $tableRow || ! (bool) $tableRow->is_active) {
            return response()->json(['message' => 'Mesa nao encontrada ou desativada.'], 422);
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        // Carrega produtos pelo id (para pegar preço e nome).
        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $productsQuery = DB::table('products')
            ->where('restaurant_slug', $slug)
            ->whereIn('id', $productIds);
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'is_active')) {
            $productsQuery->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); });
        }
        $products = $productsQuery->get()->keyBy('id');

        $items = [];
        $subtotal = 0.0;
        foreach ($data['items'] as $it) {
            $p = $products->get((int) $it['product_id']);
            if (! $p) continue;
            $qty = max(1, (int) $it['qty']);
            $unit = (float) ($p->price ?? 0);
            $lineTotal = round($unit * $qty, 2);
            $subtotal += $lineTotal;
            $items[] = [
                'product_id' => (int) $p->id,
                'name' => (string) $p->name,
                'qty' => $qty,
                'unit_price' => $unit,
                'total' => $lineTotal,
            ];
        }
        $subtotal = round($subtotal, 2);
        if ($subtotal <= 0) return response()->json(['message' => 'Nenhum item valido.'], 422);

        $orderNumber = (int) (DB::table('orders')->where('restaurant_slug', $slug)->max('order_number') ?? 0) + 1;

        $orderId = (string) Str::uuid();
        DB::table('orders')->insert([
            'id' => $orderId,
            'restaurant_slug' => $slug,
            'order_number' => $orderNumber,
            'customer_name' => 'Mesa ' . $tableRow->label,
            'customer_phone' => '',
            'items' => json_encode(['items' => $items], JSON_UNESCAPED_UNICODE),
            'status' => 'novo',
            'order_type' => 'mesa',
            'payment_method' => 'dinheiro',
            'payment_status' => 'pending',
            'table_label' => (string) $tableRow->label,
            'notes' => 'Adicionado pelo ' . ($waiter->is_owner ? 'dono' : 'garçom') . ' ' . $waiter->name,
            'subtotal' => $subtotal,
            'delivery_fee' => 0,
            'coupon_discount' => 0,
            'total' => $subtotal,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Log: quem adicionou os itens
        $actor = $waiter->is_owner ? 'Dono' : 'Garçom';
        $this->logActivity($slug, "{$actor} {$waiter->name} adicionou pedido #{$orderNumber} na {$tableRow->label} — R$ " . number_format($subtotal, 2, ',', '.'), 'var(--blue)');

        return response()->json(['ok' => true, 'order_number' => $orderNumber, 'total' => $subtotal]);
    }

    /**
     * Fecha a comanda: marca todos os pedidos abertos da mesa como pagos+entregues.
     * Aceita apenas os métodos válidos do PDV (dinheiro, cartao_maquineta, pix).
     *
     * Regra de segurança:
     * - Garçom pode fechar em `dinheiro` ou `cartao_maquineta` (recebimento físico).
     * - `pix` só pode ser marcado manualmente pelo dono (força fechamento sem gateway).
     *   Garçom fecha PIX SÓ via apiCheckPixStatus (quando o gateway confirma o pagamento).
     */
    public function apiCloseBill(Request $request, string $slug, int $table): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $data = $request->validate([
            'payment_method' => ['required', 'in:dinheiro,cartao_maquineta,pix'],
        ]);

        // Segurança: garçom não pode marcar PIX como pago manualmente — só o dono.
        // O fluxo do garçom para PIX é: gera cobrança → cliente escaneia → gateway confirma → fecha sozinho.
        if ($data['payment_method'] === 'pix' && ! $waiter->is_owner) {
            return response()->json([
                'message' => 'Apenas o dono pode marcar PIX como pago manualmente. Aguarde a confirmação automática do gateway.',
            ], 403);
        }

        $tableRow = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $tableRow) return response()->json(['message' => 'Mesa nao encontrada.'], 404);

        $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
        $orders = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('table_label', $tableRow->label)
            ->whereIn('status', $openStatuses)
            ->get(['id', 'total']);

        $affected = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('table_label', $tableRow->label)
            ->whereIn('status', $openStatuses)
            ->update([
                'status' => 'entregue',
                'payment_status' => 'paid',
                'payment_method' => $data['payment_method'],
                'updated_at' => now(),
            ]);

        DB::table('table_waiter_calls')
            ->where('restaurant_slug', $slug)
            ->where('table_id', $tableRow->id)
            ->where('status', 'pending')
            ->update(['status' => 'acknowledged', 'acknowledged_at' => now()]);

        // Log: quem fechou a comanda, com que método, qual valor.
        $totalPaid = round((float) $orders->sum('total'), 2);
        $actor = $waiter->is_owner ? 'Dono' : 'Garçom';
        $method = $data['payment_method'];
        $this->logActivity($slug, "{$actor} {$waiter->name} fechou comanda da {$tableRow->label} — R$ " . number_format($totalPaid, 2, ',', '.') . " via {$method} ({$affected} pedidos)", 'var(--green)');

        return response()->json(['ok' => true, 'closed_orders' => $affected]);
    }

    /**
     * Gera cobrança PIX para a comanda de uma mesa.
     * Retorna { qr_code, qr_code_image, checkout_url, expires_at, intent_id, total, provider }.
     * O frontend exibe o QR na tela e faz polling em apiCheckPixStatus.
     */
    public function apiPixPayment(Request $request, string $slug, int $table): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $tableRow = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $tableRow) return response()->json(['message' => 'Mesa nao encontrada.'], 404);

        // Soma total da comanda e busca um pedido representativo (o mais recente aberto).
        $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
        $orders = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('table_label', $tableRow->label)
            ->whereIn('status', $openStatuses)
            ->orderBy('id', 'desc')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['message' => 'Nao ha pedidos abertos nesta mesa.'], 422);
        }
        $totalAmount = round((float) $orders->sum('total'), 2);
        if ($totalAmount <= 0) {
            return response()->json(['message' => 'Valor total invalido.'], 422);
        }

        // Cria um "super pedido" virtual (consolidado) só para gerar a intent PIX com o total real.
        // Usa o order mais recente como referência de external_reference.
        $representative = $orders->first();
        // Reescreve os campos para o driver (sem persistir).
        $orderStub = (object) [
            'id' => $representative->id,
            'restaurant_slug' => $slug,
            'total' => $totalAmount,
            'order_number' => (int) ($representative->order_number ?? 0),
            'customer_name' => 'Mesa ' . $tableRow->label,
            'customer_phone' => null,
            'items' => $representative->items,
        ];

        try {
            $paymentService = app(\App\Services\Payments\PaymentService::class);
            $result = $paymentService->createIntent($orderStub, 'pix');
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Falha ao gerar PIX: ' . $e->getMessage()], 500);
        }

        if (! $result->wasCreated()) {
            $data = $result->toArray();
            return response()->json([
                'ok' => false,
                'message' => $data['reason'] ?? 'Nao foi possivel gerar PIX.',
                'payment' => $data,
            ], 422);
        }

        $payment = $result->toArray();

        return response()->json([
            'ok' => true,
            'total' => $totalAmount,
            'table' => ['id' => (int) $tableRow->id, 'label' => (string) $tableRow->label],
            'intent_id' => $payment['id'] ?? null,
            'provider' => $payment['provider'] ?? null,
            'qr_code' => $payment['qr_code'] ?? null,
            'qr_code_image' => $payment['qr_code_image'] ?? null,
            'checkout_url' => $payment['checkout_url'] ?? null,
            'expires_at' => $payment['expires_at'] ?? null,
            'orders_ids' => $orders->pluck('id')->all(),
        ]);
    }

    /**
     * Verifica o status de uma intent PIX gerada (polling do frontend).
     * Se estiver paid, marca todos os pedidos da mesa como entregues+pagos.
     */
    public function apiCheckPixStatus(Request $request, string $slug, int $table, string $intent): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $intentRow = DB::table('payment_intents')
            ->where('id', $intent)
            ->where('restaurant_slug', $slug)
            ->first();
        if (! $intentRow) {
            return response()->json(['message' => 'Cobrança nao encontrada.'], 404);
        }

        $status = (string) $intentRow->status;

        // Se ainda pendente e é Mercado Pago com external_id, consulta o gateway ao vivo.
        if ($status === 'pending' && $intentRow->provider === 'mercadopago' && ! empty($intentRow->external_id)) {
            try {
                $driver = app(\App\Services\Payments\MercadoPagoDriver::class);
                if (method_exists($driver, 'fetchPaymentStatus')) {
                    $liveStatus = $driver->fetchPaymentStatus($slug, (string) $intentRow->external_id);
                    if ($liveStatus === 'approved' || $liveStatus === 'paid') {
                        DB::table('payment_intents')->where('id', $intent)->update([
                            'status' => 'paid',
                            'paid_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $status = 'paid';
                    }
                }
            } catch (\Throwable $_e) {
                // ignora, mantém pending
            }
        }

        // Se ficou pago, fecha automaticamente a comanda da mesa.
        if ($status === 'paid') {
            $tableRow = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
            if ($tableRow) {
                $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
                $totalBefore = (float) DB::table('orders')
                    ->where('restaurant_slug', $slug)
                    ->where('order_type', 'mesa')
                    ->where('table_label', $tableRow->label)
                    ->whereIn('status', $openStatuses)
                    ->sum('total');
                $affected = DB::table('orders')
                    ->where('restaurant_slug', $slug)
                    ->where('order_type', 'mesa')
                    ->where('table_label', $tableRow->label)
                    ->whereIn('status', $openStatuses)
                    ->update([
                        'status' => 'entregue',
                        'payment_status' => 'paid',
                        'payment_method' => 'pix',
                        'updated_at' => now(),
                    ]);
                DB::table('table_waiter_calls')
                    ->where('restaurant_slug', $slug)
                    ->where('table_id', $tableRow->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'acknowledged', 'acknowledged_at' => now()]);

                // Log: PIX confirmado pelo gateway (não é ação humana, é o próprio gateway)
                if ($affected > 0) {
                    $this->logActivity($slug, "PIX confirmado pelo gateway na {$tableRow->label} — R$ " . number_format($totalBefore, 2, ',', '.') . " ({$affected} pedidos)", 'var(--green)');
                }
            }
        }

        return response()->json(['ok' => true, 'status' => $status]);
    }

    /**
     * Lista vendas detalhadas do caixa aberto (para a aba de Vendas do PDV).
     * Retorna cada pedido com número, hora, modo, operador, método, total, status.
     */
    public function apiCashOrders(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $session = DB::table('cash_sessions')->where('restaurant_slug', $slug)->where('status', 'open')->orderBy('opened_at', 'desc')->first();
        if (! $session) return response()->json(['ok' => true, 'orders' => []]);

        $rows = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('cash_session_id', $session->id)
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get(['id', 'order_number', 'order_type', 'receipt_channel', 'sold_by_name', 'sold_by_role',
                'customer_name', 'table_label', 'bill_number', 'payment_method', 'payment_status',
                'status', 'total', 'created_at']);

        return response()->json([
            'ok' => true,
            'orders' => $rows->map(fn ($o) => [
                'id' => (string) $o->id,
                'order_number' => (int) $o->order_number,
                'order_type' => (string) $o->order_type,
                'receipt_channel' => (string) ($o->receipt_channel ?? $o->order_type),
                'sold_by_name' => (string) ($o->sold_by_name ?? '—'),
                'sold_by_role' => (string) ($o->sold_by_role ?? ''),
                'customer_name' => (string) ($o->customer_name ?? ''),
                'table_label' => (string) ($o->table_label ?? ''),
                'bill_number' => (string) ($o->bill_number ?? ''),
                'payment_method' => (string) $o->payment_method,
                'payment_status' => (string) ($o->payment_status ?? ''),
                'status' => (string) $o->status,
                'total' => (float) $o->total,
                'created_at' => $o->created_at,
                'can_cancel' => $o->status !== 'cancelado',
            ]),
        ]);
    }

    /**
     * Cancelar pedido de mesa — APENAS DONO.
     * Garçom nunca pode cancelar. Recebe order_id e opcional cancel_reason.
     */
    public function apiCancelOrder(Request $request, string $slug, string $order): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        if (! $waiter->is_owner) {
            return response()->json(['message' => 'Apenas o dono pode cancelar pedidos.'], 403);
        }

        $data = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:200'],
        ]);

        $row = DB::table('orders')
            ->where('id', $order)
            ->where('restaurant_slug', $slug)
            ->first();
        if (! $row) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }
        if ($row->status === 'cancelado') {
            return response()->json(['message' => 'Este pedido ja foi cancelado.'], 422);
        }

        // Se já tinha sido pago e associado ao caixa, precisa estornar dos totais.
        $wasPaid = ($row->payment_status ?? '') === 'paid';
        if ($wasPaid && ! empty($row->cash_session_id)) {
            $methodCol = match ($row->payment_method) {
                'dinheiro' => 'total_cash',
                'cartao_maquineta' => 'total_card',
                'pix' => 'total_pix',
                default => 'total_other',
            };
            DB::table('cash_sessions')->where('id', $row->cash_session_id)
                ->decrement($methodCol, (float) $row->total);
            DB::table('cash_sessions')->where('id', $row->cash_session_id)
                ->decrement('total_sales', (float) $row->total);
            // Registra o cancelamento como movimentação (para auditoria).
            DB::table('cash_movements')->insert([
                'cash_session_id' => $row->cash_session_id,
                'restaurant_slug' => $slug,
                'type' => 'cancelamento',
                'method' => $row->payment_method,
                'amount' => -1 * (float) $row->total,
                'order_id' => $order,
                'reason' => $data['cancel_reason'] ?? 'Venda cancelada pelo dono',
                'actor_user_id' => $request->user()?->id,
                'actor_name' => $waiter->name,
                'actor_role' => 'owner',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('orders')->where('id', $order)->update([
            'status' => 'cancelado',
            'cancel_reason' => $data['cancel_reason'] ?? 'Cancelado pelo dono no PDV',
            'cancelled_by' => 'restaurant',
            'cancelled_at' => now(),
            'payment_status' => $wasPaid ? 'refunded' : 'cancelled',
            'updated_at' => now(),
        ]);

        $extra = $wasPaid ? ' (estornado R$ ' . number_format((float) $row->total, 2, ',', '.') . ')' : '';
        $ref = $row->table_label ? ('da ' . $row->table_label) : ('#' . $row->order_number);
        $this->logActivity($slug, "Dono {$waiter->name} cancelou venda {$ref} — R$ " . number_format((float) $row->total, 2, ',', '.') . $extra, 'var(--red)');

        return response()->json(['ok' => true, 'refunded' => $wasPaid]);
    }

    /**
     * Helper: grava atividade em restaurant_activities (mesmo padrão do addActivity do admin controller).
     * Silencioso em caso de erro (tabela pode não existir em ambientes antigos).
     */
    private function logActivity(string $slug, string $text, string $color = 'var(--green)'): void
    {
        try {
            DB::table('restaurant_activities')->insert([
                'restaurant_slug' => $slug,
                'text' => $text,
                'color' => $color,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $_e) {
            // silencioso — não bloqueia a operação
        }
    }

    // ============ CAIXA ============

    /**
     * Retorna a sessão de caixa aberta (se existir) ou null.
     */
    public function apiCashCurrent(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $session = DB::table('cash_sessions')
            ->where('restaurant_slug', $slug)
            ->where('status', 'open')
            ->orderBy('opened_at', 'desc')
            ->first();

        if (! $session) return response()->json(['ok' => true, 'session' => null]);

        return response()->json(['ok' => true, 'session' => [
            'id' => (int) $session->id,
            'opened_by' => $session->opened_by_name,
            'opened_at' => $session->opened_at,
            'initial_amount' => (float) $session->initial_amount,
            'total_sales' => (float) $session->total_sales,
            'total_cash' => (float) $session->total_cash,
            'total_card' => (float) $session->total_card,
            'total_pix' => (float) $session->total_pix,
            'total_sangria' => (float) $session->total_sangria,
            'total_reforco' => (float) $session->total_reforco,
        ]]);
    }

    /** Abre uma nova sessão de caixa (apenas dono). */
    public function apiCashOpen(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        if (! $waiter->is_owner) return response()->json(['message' => 'Apenas o dono pode abrir o caixa.'], 403);

        $data = $request->validate([
            'initial_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $alreadyOpen = DB::table('cash_sessions')
            ->where('restaurant_slug', $slug)
            ->where('status', 'open')
            ->exists();
        if ($alreadyOpen) {
            return response()->json(['message' => 'Ja existe um caixa aberto. Feche o atual antes de abrir outro.'], 422);
        }

        $id = DB::table('cash_sessions')->insertGetId([
            'restaurant_slug' => $slug,
            'opened_by_user_id' => $request->user()?->id,
            'opened_by_name' => $waiter->name,
            'initial_amount' => $data['initial_amount'],
            'total_sales' => 0, 'total_cash' => 0, 'total_card' => 0, 'total_pix' => 0,
            'total_other' => 0, 'total_sangria' => 0, 'total_reforco' => 0,
            'status' => 'open',
            'notes' => $data['notes'] ?? null,
            'opened_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->logActivity($slug, "Caixa aberto por {$waiter->name} com fundo R$ " . number_format($data['initial_amount'], 2, ',', '.'), 'var(--green)');
        return response()->json(['ok' => true, 'id' => $id]);
    }

    /** Sangria (retirar) ou reforço (colocar) dinheiro no caixa. */
    public function apiCashMovement(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $data = $request->validate([
            'type' => ['required', 'in:sangria,reforco'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        // Sangria é operação sensível — só dono.
        if ($data['type'] === 'sangria' && ! $waiter->is_owner) {
            return response()->json(['message' => 'Apenas o dono pode fazer sangria.'], 403);
        }

        $session = DB::table('cash_sessions')->where('restaurant_slug', $slug)->where('status', 'open')->orderBy('opened_at', 'desc')->first();
        if (! $session) return response()->json(['message' => 'Nao ha caixa aberto.'], 422);

        DB::table('cash_movements')->insert([
            'cash_session_id' => $session->id,
            'restaurant_slug' => $slug,
            'type' => $data['type'],
            'method' => 'dinheiro',
            'amount' => $data['amount'],
            'reason' => $data['reason'] ?? null,
            'actor_user_id' => $request->user()?->id,
            'actor_name' => $waiter->name,
            'actor_role' => $waiter->is_owner ? 'owner' : 'waiter',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $column = $data['type'] === 'sangria' ? 'total_sangria' : 'total_reforco';
        DB::table('cash_sessions')->where('id', $session->id)->increment($column, $data['amount']);

        $verb = $data['type'] === 'sangria' ? 'Sangria de' : 'Reforço de';
        $this->logActivity($slug, "{$verb} R$ " . number_format($data['amount'], 2, ',', '.') . " por {$waiter->name}", 'var(--orange)');

        return response()->json(['ok' => true]);
    }

    /** Fecha o caixa atual (apenas dono). Recebe valor conferido e gera diferença. */
    public function apiCashClose(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        if (! $waiter->is_owner) return response()->json(['message' => 'Apenas o dono pode fechar o caixa.'], 403);

        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $session = DB::table('cash_sessions')->where('restaurant_slug', $slug)->where('status', 'open')->orderBy('opened_at', 'desc')->first();
        if (! $session) return response()->json(['message' => 'Nao ha caixa aberto.'], 422);

        // Expected = fundo + vendas em dinheiro - sangrias + reforços
        $expected = (float) $session->initial_amount
            + (float) $session->total_cash
            - (float) $session->total_sangria
            + (float) $session->total_reforco;
        $difference = round((float) $data['received_amount'] - $expected, 2);

        DB::table('cash_sessions')->where('id', $session->id)->update([
            'status' => 'closed',
            'expected_amount' => $expected,
            'received_amount' => $data['received_amount'],
            'difference_amount' => $difference,
            'closed_at' => now(),
            'closed_by_user_id' => $request->user()?->id,
            'closed_by_name' => $waiter->name,
            'notes' => $data['notes'] ?? $session->notes,
            'updated_at' => now(),
        ]);

        $color = abs($difference) < 0.01 ? 'var(--green)' : ($difference > 0 ? 'var(--blue)' : 'var(--red)');
        $diffLabel = $difference == 0.0 ? 'sem diferença' : ($difference > 0 ? "sobra R$ " . number_format($difference, 2, ',', '.') : "falta R$ " . number_format(abs($difference), 2, ',', '.'));
        $this->logActivity($slug, "Caixa fechado por {$waiter->name} — Esperado R$ " . number_format($expected, 2, ',', '.') . " | {$diffLabel}", $color);

        return response()->json([
            'ok' => true,
            'expected' => $expected,
            'received' => (float) $data['received_amount'],
            'difference' => $difference,
        ]);
    }

    /**
     * Retorna extrato completo do caixa atual (movimentações + vendas).
     */
    public function apiCashSummary(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $session = DB::table('cash_sessions')->where('restaurant_slug', $slug)->where('status', 'open')->orderBy('opened_at', 'desc')->first();
        if (! $session) return response()->json(['message' => 'Nao ha caixa aberto.'], 422);

        $movements = DB::table('cash_movements')->where('cash_session_id', $session->id)->orderBy('id', 'desc')->limit(200)->get()->map(fn ($m) => [
            'id' => (int) $m->id, 'type' => $m->type, 'method' => $m->method, 'amount' => (float) $m->amount,
            'reason' => $m->reason, 'actor_name' => $m->actor_name, 'actor_role' => $m->actor_role,
            'created_at' => $m->created_at,
        ]);

        // Vendas do dia por operador
        $salesByOperator = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('cash_session_id', $session->id)
            ->where('status', '!=', 'cancelado')
            ->select('sold_by_name', DB::raw('COUNT(*) as n'), DB::raw('SUM(total) as total'))
            ->groupBy('sold_by_name')
            ->get();

        // Vendas por forma de pagamento
        $salesByMethod = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('cash_session_id', $session->id)
            ->where('status', '!=', 'cancelado')
            ->select('payment_method', DB::raw('COUNT(*) as n'), DB::raw('SUM(total) as total'))
            ->groupBy('payment_method')
            ->get();

        return response()->json([
            'ok' => true,
            'session' => [
                'id' => (int) $session->id,
                'opened_by' => $session->opened_by_name,
                'opened_at' => $session->opened_at,
                'initial_amount' => (float) $session->initial_amount,
                'total_sales' => (float) $session->total_sales,
                'total_cash' => (float) $session->total_cash,
                'total_card' => (float) $session->total_card,
                'total_pix' => (float) $session->total_pix,
                'total_sangria' => (float) $session->total_sangria,
                'total_reforco' => (float) $session->total_reforco,
                'expected' => (float) $session->initial_amount + (float) $session->total_cash - (float) $session->total_sangria + (float) $session->total_reforco,
            ],
            'movements' => $movements,
            'sales_by_operator' => $salesByOperator,
            'sales_by_method' => $salesByMethod,
        ]);
    }

    // ============ Venda direta (Balcão / Delivery / Retirada / Comanda numerada) ============

    /**
     * Cria e finaliza uma venda direta (não passa por mesa).
     * Modos: balcao | delivery | retirada | comanda_numerada
     * Pode ser paga na hora (dinheiro/cartao_maquineta/pix) ou "colocar na comanda" (pendente).
     */
    public function apiSaleCreate(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $data = $request->validate([
            'mode' => ['required', 'in:balcao,delivery,retirada,comanda_numerada'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:200'],
            'payment_method' => ['required', 'in:dinheiro,cartao_maquineta,pix,pendente'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'bill_number' => ['nullable', 'string', 'max:30'],
            'manual_discount' => ['nullable', 'numeric', 'min:0'],
            'manual_discount_reason' => ['nullable', 'string', 'max:200'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Desconto manual só dono.
        if (! empty($data['manual_discount']) && (float) $data['manual_discount'] > 0 && ! $waiter->is_owner) {
            return response()->json(['message' => 'Apenas o dono pode aplicar desconto manual.'], 403);
        }
        // PIX manual (marcar pago sem gateway) só dono.
        if ($data['payment_method'] === 'pix' && ! $waiter->is_owner) {
            return response()->json(['message' => 'Cobrança PIX no PDV: use o botão específico de PIX (gera QR). Apenas o dono pode marcar PIX manual.'], 403);
        }
        if ($data['mode'] === 'delivery' && blank($data['delivery_address'] ?? null)) {
            return response()->json(['message' => 'Endereço obrigatório para delivery.'], 422);
        }
        if ($data['mode'] === 'comanda_numerada' && blank($data['bill_number'] ?? null)) {
            return response()->json(['message' => 'Informe o número da comanda.'], 422);
        }

        // Carrega produtos
        $productIds = collect($data['items'])->pluck('product_id')->unique()->all();
        $productsQuery = DB::table('products')->where('restaurant_slug', $slug)->whereIn('id', $productIds);
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'is_active')) {
            $productsQuery->where(function ($q) { $q->where('is_active', true)->orWhereNull('is_active'); });
        }
        $products = $productsQuery->get()->keyBy('id');

        $items = [];
        $subtotal = 0.0;
        foreach ($data['items'] as $it) {
            $p = $products->get((int) $it['product_id']);
            if (! $p) continue;
            $qty = max(1, (int) $it['qty']);
            $unit = (float) ($p->price ?? 0);
            $lineTotal = round($unit * $qty, 2);
            $subtotal += $lineTotal;
            $items[] = [
                'product_id' => (int) $p->id, 'name' => (string) $p->name,
                'qty' => $qty, 'unit_price' => $unit, 'total' => $lineTotal,
                'notes' => (string) ($it['notes'] ?? ''),
            ];
        }
        $subtotal = round($subtotal, 2);
        if ($subtotal <= 0) return response()->json(['message' => 'Nenhum item valido.'], 422);

        // Cupom (aplica desconto se válido)
        $couponDiscount = 0.0;
        $couponCode = null;
        if (! empty($data['coupon_code'])) {
            $couponQ = DB::table('coupons')->where('restaurant_slug', $slug)->where('code', $data['coupon_code']);
            if (\Illuminate\Support\Facades\Schema::hasColumn('coupons', 'is_active')) {
                $couponQ->where('is_active', true);
            }
            $coupon = $couponQ->first();
            if ($coupon) {
                $percent = (float) ($coupon->discount_percent ?? 0);
                $couponDiscount = round($subtotal * ($percent / 100), 2);
                $couponCode = $coupon->code;
            }
        }

        $manualDiscount = round((float) ($data['manual_discount'] ?? 0), 2);
        $deliveryFee = $data['mode'] === 'delivery' ? round((float) ($data['delivery_fee'] ?? 0), 2) : 0.0;
        $total = max(0, round($subtotal - $couponDiscount - $manualDiscount + $deliveryFee, 2));

        // Sessão de caixa aberta (se houver)
        $session = DB::table('cash_sessions')->where('restaurant_slug', $slug)->where('status', 'open')->first();

        // Mapeia mode → order_type
        $orderTypeMap = ['balcao' => 'balcao', 'delivery' => 'delivery', 'retirada' => 'retirada', 'comanda_numerada' => 'comanda'];
        $orderType = $orderTypeMap[$data['mode']] ?? 'balcao';

        $orderNumber = (int) (DB::table('orders')->where('restaurant_slug', $slug)->max('order_number') ?? 0) + 1;
        $orderId = (string) Str::uuid();

        $isPending = $data['payment_method'] === 'pendente';
        DB::table('orders')->insert([
            'id' => $orderId,
            'restaurant_slug' => $slug,
            'order_number' => $orderNumber,
            'customer_name' => trim((string) ($data['customer_name'] ?? '')) ?: ($data['mode'] === 'balcao' ? 'Balcão' : 'Cliente'),
            'customer_phone' => (string) ($data['customer_phone'] ?? ''),
            'items' => json_encode(['items' => $items], JSON_UNESCAPED_UNICODE),
            'status' => $isPending ? 'novo' : 'entregue',
            'order_type' => $orderType,
            'payment_method' => $isPending ? 'pendente' : $data['payment_method'],
            'payment_status' => $isPending ? 'pending' : 'paid',
            'table_label' => null,
            'notes' => trim((string) ($data['notes'] ?? '')),
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'coupon_discount' => $couponDiscount,
            'coupon_code' => $couponCode,
            'manual_discount' => $manualDiscount,
            'manual_discount_reason' => $data['manual_discount_reason'] ?? null,
            'delivery_address' => $data['delivery_address'] ?? null,
            'bill_number' => $data['bill_number'] ?? null,
            'receipt_channel' => $data['mode'],
            'cash_session_id' => $session?->id,
            'sold_by_user_id' => $request->user()?->id,
            'sold_by_name' => $waiter->name,
            'sold_by_role' => $waiter->is_owner ? 'owner' : 'waiter',
            'total' => $total,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Atualiza agregados de caixa se venda foi paga (não pendente)
        if (! $isPending && $session) {
            $methodCol = match ($data['payment_method']) {
                'dinheiro' => 'total_cash',
                'cartao_maquineta' => 'total_card',
                'pix' => 'total_pix',
                default => 'total_other',
            };
            DB::table('cash_sessions')->where('id', $session->id)->increment($methodCol, $total);
            DB::table('cash_sessions')->where('id', $session->id)->increment('total_sales', $total);
            DB::table('cash_movements')->insert([
                'cash_session_id' => $session->id,
                'restaurant_slug' => $slug,
                'type' => 'venda',
                'method' => $data['payment_method'],
                'amount' => $total,
                'order_id' => $orderId,
                'actor_user_id' => $request->user()?->id,
                'actor_name' => $waiter->name,
                'actor_role' => $waiter->is_owner ? 'owner' : 'waiter',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $actor = $waiter->is_owner ? 'Dono' : 'Garçom';
        $this->logActivity($slug, "{$actor} {$waiter->name} vendeu #{$orderNumber} ({$orderType}) — R$ " . number_format($total, 2, ',', '.') . " via " . ($isPending ? 'PENDENTE' : $data['payment_method']), 'var(--green)');

        return response()->json([
            'ok' => true,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'total' => $total,
            'subtotal' => $subtotal,
            'coupon_discount' => $couponDiscount,
            'manual_discount' => $manualDiscount,
        ]);
    }

    // ============ NFC-e ============

    /**
     * Emite NFC-e manual de um pedido específico.
     * Verifica person_type do restaurante — se for CPF, não emite.
     */
    public function apiEmitNfce(Request $request, string $slug, string $order): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        // Emissão de nota fiscal é ação sensível — só dono.
        if (! $waiter->is_owner) {
            return response()->json(['message' => 'Apenas o dono pode emitir nota fiscal.'], 403);
        }

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant) abort(404);
        if (($restaurant->person_type ?? 'cnpj') === 'cpf') {
            return response()->json(['message' => 'Restaurante cadastrado como Pessoa Física (CPF). NFC-e requer CNPJ.'], 422);
        }

        $orderRow = DB::table('orders')->where('id', $order)->where('restaurant_slug', $slug)->first();
        if (! $orderRow) return response()->json(['message' => 'Pedido nao encontrado.'], 404);

        try {
            $service = app(\App\Services\FocusNfeService::class);
            $pedido = \App\Models\Pedido::query()->where('id', $orderRow->id)->first();
            $nota = $service->emitirNfce($pedido ?? $orderRow);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Falha ao emitir NFC-e: ' . $e->getMessage()], 500);
        }

        $this->logActivity($slug, "NFC-e emitida do pedido #{$orderRow->order_number} por {$waiter->name}", 'var(--blue)');
        return response()->json(['ok' => true, 'nota' => $nota]);
    }

    /**
     * Produtos ativos para o garçom adicionar (busca simples por nome/categoria).
     */
    public function apiProducts(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $q = trim((string) $request->query('q', ''));
        $query = DB::table('products')
            ->where('restaurant_slug', $slug)
            ->orderBy('category')->orderBy('name');
        if (\Illuminate\Support\Facades\Schema::hasColumn('products', 'is_active')) {
            $query->where(function ($qb) { $qb->where('is_active', true)->orWhereNull('is_active'); });
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($qb) use ($like) {
                $qb->where('name', 'like', $like)->orWhere('category', 'like', $like);
            });
        }
        $products = $query->limit(200)->get()->map(fn ($p) => [
            'id' => (int) $p->id,
            'name' => (string) $p->name,
            'category' => (string) ($p->category ?? ''),
            'price' => (float) ($p->price ?? 0),
        ]);
        return response()->json(['ok' => true, 'products' => $products]);
    }

    /**
     * Chamados pendentes agregados por mesa.
     */
    public function apiWaiterCalls(Request $request, string $slug): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);

        $calls = DB::table('table_waiter_calls')
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'ok' => true,
            'calls' => $calls->map(fn ($c) => [
                'id' => (int) $c->id,
                'table_id' => (int) $c->table_id,
                'table_label' => (string) $c->table_label,
                'reason' => (string) $c->reason,
                'created_at' => $c->created_at,
            ]),
        ]);
    }

    public function apiAckCall(Request $request, string $slug, int $call): JsonResponse
    {
        $waiter = $this->auth($request, $slug);
        if (! $waiter) return response()->json(['message' => 'Sessao expirada.'], 401);
        DB::table('table_waiter_calls')->where('id', $call)->where('restaurant_slug', $slug)
            ->update(['status' => 'acknowledged', 'acknowledged_at' => now()]);
        return response()->json(['ok' => true]);
    }

    // ========= Helpers =========

    private function auth(Request $request, string $slug): ?object
    {
        $token = trim((string) $request->bearerToken());
        if ($token === '') {
            $token = trim((string) $request->header('X-Waiter-Token', ''));
        }
        if ($token === '') $token = trim((string) $request->query('waiter_token', ''));
        if ($token === '') $token = trim((string) $request->input('waiter_token', ''));

        // Fallback: sessão do dono do painel admin (cookie web) — não precisa de token bearer.
        $user = $request->user();
        if ($token === '' && $user && ($user->role === 'admin' || (($user->restaurant_slug ?? null) === $slug && $user->role === 'restaurant_owner'))) {
            return (object) [
                'id' => 0,
                'name' => (string) ($user->name ?? 'Dono'),
                'restaurant_slug' => $slug,
                'is_owner' => true,
            ];
        }

        if ($token === '') return null;

        // 1) Tenta como token de dono (prefixo owner:)
        $ownerHash = hash('sha256', 'owner:' . $token);
        $ownerSession = DB::table('waiter_sessions')
            ->where('token_hash', $ownerHash)
            ->where('restaurant_slug', $slug)
            ->where('waiter_id', 0)
            ->whereNull('revoked_at')
            ->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
            ->first();
        if ($ownerSession) {
            DB::table('waiter_sessions')->where('id', $ownerSession->id)->update(['last_seen_at' => now(), 'updated_at' => now()]);
            return (object) [
                'id' => 0,
                'name' => (string) ($user->name ?? 'Dono'),
                'restaurant_slug' => $slug,
                'is_owner' => true,
            ];
        }

        // 2) Token de garçom normal
        $hash = hash('sha256', $token);
        $session = DB::table('waiter_sessions')
            ->where('token_hash', $hash)
            ->where('restaurant_slug', $slug)
            ->where('waiter_id', '>', 0)
            ->whereNull('revoked_at')
            ->where(function ($q) { $q->whereNull('expires_at')->orWhere('expires_at', '>', now()); })
            ->first();
        if (! $session) return null;

        $waiter = DB::table('waiters')->where('id', $session->waiter_id)->where('restaurant_slug', $slug)->where('is_active', true)->first();
        if (! $waiter) return null;

        DB::table('waiter_sessions')->where('id', $session->id)->update(['last_seen_at' => now(), 'updated_at' => now()]);
        return (object) [
            'id' => (int) $waiter->id,
            'name' => (string) $waiter->name,
            'restaurant_slug' => $slug,
            'is_owner' => false,
        ];
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if (str_starts_with((string) $digits, '55') && strlen((string) $digits) >= 12) {
            $digits = substr((string) $digits, 2);
        }
        return (string) $digits;
    }

    private function hallRevenueToday(string $slug): float
    {
        $sum = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('payment_status', 'paid')
            ->whereDate('updated_at', now()->toDateString())
            ->sum('total');
        return round((float) $sum, 2);
    }
}
