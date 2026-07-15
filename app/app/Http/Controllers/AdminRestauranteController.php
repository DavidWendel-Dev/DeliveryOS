<?php

namespace App\Http\Controllers;

use App\Models\Restaurante;
use App\Models\RestaurantPaymentAccount;
use App\Services\DeliveryTrackingService;
use App\Services\EvolutionWhatsAppService;
use App\Services\FiscalProductClassifierService;
use App\Services\FocusEmpresaService;
use App\Services\MapboxService;
use App\Services\PaymentConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AdminRestauranteController extends Controller
{
    public function index(Request $request, string $slug): View
    {
        $this->authorizeRestaurant($request, $slug);
        $panelData = $this->buildPanelData($slug);

        return view('admin-restaurante', [
            'restaurantSlug' => $slug,
            'panelData' => $panelData,
            'isFreshRestaurant' => ($panelData['kpis']['orders_today'] ?? 0) === 0 && ($panelData['report']['orders_month'] ?? 0) === 0,
        ]);
    }

    public function panelData(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        return response()->json([
            'ok' => true,
            'data' => $this->buildPanelData($slug),
        ]);
    }

    /**
     * Stream Server-Sent Events com atualizações do painel em quase tempo real.
     * O cliente escuta e recebe kpis + kanban + activities a cada tick.
     */
    public function stream(Request $request, string $slug): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $tick = max(2, (int) config('deliveryos.realtime.sse_tick_seconds', 4));
        $maxLifetime = max($tick, (int) config('deliveryos.realtime.sse_max_lifetime_seconds', 60));

        $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($slug, $tick, $maxLifetime): void {
            // Libera o lock da sessão para permitir outras requisições paralelas do mesmo usuário.
            if (function_exists('session_write_close')) {
                @session_write_close();
            }
            // Desabilita compressão para que o buffer possa ser flushed a cada tick.
            @ini_set('zlib.output_compression', '0');
            @ini_set('output_buffering', 'off');
            @ini_set('implicit_flush', '1');
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            @ignore_user_abort(true);
            @set_time_limit($maxLifetime + 10);

            $startedAt = time();
            $lastPayloadHash = null;

            // Envia ping inicial para o cliente confirmar a conexão.
            echo "event: ping\n";
            echo 'data: '.json_encode(['ok' => true, 'ts' => now()->toIso8601String()])."\n\n";
            if (ob_get_level() > 0) {
                @ob_flush();
            }
            @flush();

            while (! connection_aborted()) {
                if ((time() - $startedAt) >= $maxLifetime) {
                    echo "event: reconnect\n";
                    echo 'data: '.json_encode(['reason' => 'lifetime_reached'])."\n\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    @flush();
                    break;
                }

                try {
                    $payload = [
                        'kpis' => $this->buildKpis($slug),
                        'kanban' => $this->kanbanData($slug),
                        'active_rides' => $this->activeRides($slug),
                        'activities' => $this->activities($slug),
                        'ts' => now()->toIso8601String(),
                    ];
                    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $hash = md5((string) $encoded);

                    if ($hash !== $lastPayloadHash) {
                        echo "event: tick\n";
                        echo 'data: '.$encoded."\n\n";
                        if (ob_get_level() > 0) {
                            @ob_flush();
                        }
                        @flush();
                        $lastPayloadHash = $hash;
                    } else {
                        // Heartbeat comentado, mantém conexão viva sem gerar tráfego para o client.
                        echo ": keepalive\n\n";
                        if (ob_get_level() > 0) {
                            @ob_flush();
                        }
                        @flush();
                    }
                } catch (Throwable $e) {
                    Log::warning('SSE tick falhou.', ['slug' => $slug, 'error' => $e->getMessage()]);
                }

                sleep($tick);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('X-Accel-Buffering', 'no');
        $response->headers->set('Connection', 'keep-alive');

        return $response;
    }

    public function metrics(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        try {
            $kpis = $this->buildKpis($slug);

            return response()->json([
                'configured' => true,
                'revenue_today' => round((float) ($kpis['revenue_today'] ?? 0), 2),
                'orders_today' => (int) ($kpis['orders_today'] ?? 0),
                'avg_ticket' => round((float) ($kpis['avg_ticket'] ?? 0), 2),
                'weekly_total' => round((float) ($kpis['weekly_total'] ?? 0), 2),
            ]);
        } catch (Throwable $e) {
            Log::error('Falha ao consultar metricas do restaurante.', ['error' => $e->getMessage()]);

            return response()->json([
                'configured' => false,
                'error' => 'Nao foi possivel carregar metricas.',
            ], 500);
        }
    }

    public function createSimulatedOrder(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'order_type' => ['nullable', Rule::in(['delivery', 'retirada', 'mesa'])],
            'payment_method' => ['nullable', Rule::in(['pix', 'credito', 'dinheiro', 'vale'])],
            'table_label' => ['nullable', 'string', 'max:40'],
        ]);

        $products = DB::table('products')->where('restaurant_slug', $slug)->whereIn('status', ['active', 'promo'])->limit(4)->get();

        if ($products->isEmpty()) {
            return response()->json(['message' => 'Cadastre ao menos um produto ativo para simular pedidos.'], 422);
        }

        $selected = $products->take(rand(1, min(3, $products->count())));
        $items = $selected->map(fn (object $p): array => ['name' => $p->name, 'qty' => rand(1, 2), 'price' => (float) $p->price])->values();

        $total = $items->sum(fn (array $i): float => $i['qty'] * $i['price']);
        $customerName = $validated['customer_name'] ?? 'Cliente '.strtoupper(Str::random(4));
        $orderType = $validated['order_type'] ?? ['delivery', 'retirada', 'mesa'][array_rand([0, 1, 2])];
        $payment = $validated['payment_method'] ?? ['pix', 'credito', 'dinheiro', 'vale'][array_rand([0, 1, 2, 3])];
        $orderNumber = ((int) DB::table('orders')->where('restaurant_slug', $slug)->max('order_number')) + 1;

        DB::table('orders')->insert([
            'id' => (string) Str::uuid(),
            'order_number' => max($orderNumber, 1001),
            'restaurant_slug' => $slug,
            'customer_name' => $customerName,
            'items' => json_encode($items->all(), JSON_UNESCAPED_UNICODE),
            'status' => 'novo',
            'order_type' => $orderType,
            'payment_method' => $payment,
            'table_label' => $validated['table_label'] ?? ($orderType === 'mesa' ? 'Mesa '.rand(1, 12) : null),
            'total' => round($total, 2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($items as $item) {
            DB::table('products')
                ->where('restaurant_slug', $slug)
                ->where('name', $item['name'])
                ->update([
                    'sold_count' => DB::raw('sold_count + '.(int) $item['qty']),
                    'revenue_total' => DB::raw('revenue_total + '.(float) ($item['qty'] * $item['price'])),
                    'updated_at' => now(),
                ]);
        }

        $existing = DB::table('customers')->where('restaurant_slug', $slug)->where('name', $customerName)->first();
        if ($existing) {
            DB::table('customers')->where('id', $existing->id)->update([
                'orders_count' => ((int) $existing->orders_count) + 1,
                'total_spent' => (float) $existing->total_spent + $total,
                'points' => (int) $existing->points + (int) $total,
                'segment' => $this->segmentForCustomer(((int) $existing->orders_count) + 1, now()),
                'last_order_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('customers')->insert([
                'restaurant_slug' => $slug,
                'name' => $customerName,
                'orders_count' => 1,
                'total_spent' => $total,
                'points' => (int) $total,
                'segment' => 'novo',
                'last_order_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->addActivity($slug, "Novo pedido #".max($orderNumber, 1001)." recebido de {$customerName}", 'var(--orange)');

        return response()->json(['ok' => true]);
    }

    public function updateOrderStatus(Request $request, string $slug, string $order): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validStatuses = (array) config('deliveryos.orders.valid_statuses', ['novo', 'preparo', 'saiu', 'entregue', 'cancelado']);

        $validated = $request->validate([
            'status' => ['required', Rule::in($validStatuses)],
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $row = DB::table('orders')->where('id', $order)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        $currentStatus = (string) ($row->status ?? 'novo');
        $nextStatus = (string) $validated['status'];
        $orderType = (string) ($row->order_type ?? 'delivery');
        $isDeliveryOrder = $orderType === 'delivery';

        $transitions = (array) config('deliveryos.orders.transitions', []);
        $allowedTransitions = [
            'novo' => $transitions['novo'] ?? ['preparo', 'cancelado'],
            'preparo' => $isDeliveryOrder
                ? ($transitions['preparo_delivery'] ?? ['saiu', 'cancelado'])
                : ($transitions['preparo_other'] ?? ['entregue', 'cancelado']),
            'saiu' => $transitions['saiu'] ?? ['entregue', 'cancelado'],
            'entregue' => $transitions['entregue'] ?? [],
            'cancelado' => $transitions['cancelado'] ?? [],
        ];

        if ($nextStatus === $currentStatus) {
            return response()->json(['ok' => true, 'message' => 'Status ja estava atualizado.']);
        }

        if (! in_array($nextStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
            return response()->json(['message' => 'Transicao de status invalida para este pedido.'], 422);
        }

        if ($nextStatus === 'cancelado' && blank($validated['cancel_reason'] ?? null)) {
            return response()->json([
                'message' => 'Informe o motivo do cancelamento.',
                'errors' => ['cancel_reason' => ['O motivo do cancelamento é obrigatório.']],
            ], 422);
        }

        $updatePayload = [
            'status' => $nextStatus,
            'updated_at' => now(),
        ];

        if ($nextStatus === 'cancelado') {
            $updatePayload['cancel_reason'] = trim((string) $validated['cancel_reason']);
            $updatePayload['cancelled_at'] = now();
            $updatePayload['cancelled_by'] = 'restaurant';
        }

        DB::table('orders')->where('id', $order)->update($updatePayload);

        if ($orderType === 'delivery' && $nextStatus !== 'cancelado') {
            try {
                app(DeliveryTrackingService::class)->syncRunForOrderStatus($slug, $row, $nextStatus);
            } catch (Throwable $e) {
                Log::warning('Falha ao sincronizar corrida de entrega.', [
                    'restaurant_slug' => $slug,
                    'order_id' => (string) $row->id,
                    'status' => $nextStatus,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($nextStatus === 'cancelado' && Schema::hasTable('delivery_runs')) {
            DB::table('delivery_runs')->where('order_id', (string) $row->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);
        }

        $number = $row->order_number ?: mb_substr((string) $row->id, 0, 6);
        $statusText = [
            'novo' => 'marcado como novo',
            'preparo' => 'confirmado para preparo',
            'saiu' => 'saiu para entrega',
            'entregue' => 'foi entregue',
            'cancelado' => 'foi cancelado',
        ][$nextStatus] ?? 'atualizado';

        $color = [
            'novo' => 'var(--orange)',
            'preparo' => 'var(--blue)',
            'saiu' => 'var(--yellow)',
            'entregue' => 'var(--green)',
            'cancelado' => 'var(--red)',
        ][$nextStatus] ?? 'var(--blue)';

        $this->addActivity($slug, "Pedido #{$number} {$statusText}", $color);

        $this->sendTransactionalOrderWhatsappUpdate($slug, $row, $nextStatus, (string) $number);
        if ($nextStatus === 'entregue') {
            $this->sendOrderReviewWhatsappRequest($slug, $row, (string) $number);
        }

        return response()->json(['ok' => true]);
    }

    public function storeProduct(Request $request, FiscalProductClassifierService $fiscalClassifier, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:700'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:80'],
            'emoji' => ['nullable', 'string', 'max:8'],
            'status' => ['nullable', Rule::in(['active', 'promo', 'inactive'])],
            'manage_stock' => ['nullable', 'boolean'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'size_options' => ['nullable', 'array'],
            'size_options.*.label' => ['required_with:size_options', 'string', 'max:60'],
            'size_options.*.price' => ['required_with:size_options', 'numeric', 'min:0'],
            'extra_options' => ['nullable', 'array'],
            'extra_options.*.label' => ['required_with:extra_options', 'string', 'max:60'],
            'extra_options.*.price' => ['required_with:extra_options', 'numeric', 'min:0'],
        ]);

        $fiscal = $fiscalClassifier->classify(
            [
                'name' => (string) ($validated['name'] ?? ''),
                'description' => (string) ($validated['description'] ?? ''),
                'category' => (string) ($validated['category'] ?? 'Geral'),
            ],
            $this->fiscalRestaurantContext($slug)
        );

        DB::table('products')->insert([
            'restaurant_slug' => $slug,
            'category' => $validated['category'] ?? 'Geral',
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'price' => round((float) $validated['price'], 2),
            'emoji' => $validated['emoji'] ?? '🍽️',
            'status' => $validated['status'] ?? 'active',
            'size_options' => json_encode($validated['size_options'] ?? [], JSON_UNESCAPED_UNICODE),
            'extra_options' => json_encode($validated['extra_options'] ?? [], JSON_UNESCAPED_UNICODE),
            'manage_stock' => (bool) ($validated['manage_stock'] ?? false),
            'stock_qty' => (int) ($validated['stock_qty'] ?? 0),
            'fiscal_ncm' => $fiscal['fiscal_ncm'],
            'fiscal_cfop' => $fiscal['fiscal_cfop'],
            'fiscal_unidade' => $fiscal['fiscal_unidade'],
            'fiscal_icms_origem' => $fiscal['fiscal_icms_origem'],
            'fiscal_icms_cst' => $fiscal['fiscal_icms_cst'],
            'fiscal_class' => $fiscal['fiscal_class'],
            'fiscal_confidence' => $fiscal['fiscal_confidence'],
            'fiscal_source' => $fiscal['fiscal_source'],
            'fiscal_keywords' => json_encode($fiscal['fiscal_keywords'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Produto {$validated['name']} cadastrado no cardapio", 'var(--green)');

        return response()->json(['ok' => true]);
    }

    public function toggleProduct(Request $request, string $slug, int $product): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('products')->where('id', $product)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Produto nao encontrado.'], 404);
        }

        $next = $row->status === 'inactive' ? 'active' : 'inactive';

        DB::table('products')->where('id', $product)->update([
            'status' => $next,
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Produto {$row->name} agora esta ".($next === 'active' ? 'ativo' : 'pausado'), $next === 'active' ? 'var(--green)' : 'var(--red)');

        return response()->json(['ok' => true]);
    }

    public function updateProduct(Request $request, FiscalProductClassifierService $fiscalClassifier, string $slug, int $product): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('products')->where('id', $product)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Produto nao encontrado.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:700'],
            'price' => ['required', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:80'],
            'emoji' => ['nullable', 'string', 'max:8'],
            'status' => ['nullable', Rule::in(['active', 'promo', 'inactive'])],
            'manage_stock' => ['nullable', 'boolean'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'size_options' => ['nullable', 'array'],
            'size_options.*.label' => ['required_with:size_options', 'string', 'max:60'],
            'size_options.*.price' => ['required_with:size_options', 'numeric', 'min:0'],
            'extra_options' => ['nullable', 'array'],
            'extra_options.*.label' => ['required_with:extra_options', 'string', 'max:60'],
            'extra_options.*.price' => ['required_with:extra_options', 'numeric', 'min:0'],
        ]);

        $fiscal = $fiscalClassifier->classify(
            [
                'name' => (string) ($validated['name'] ?? ''),
                'description' => (string) ($validated['description'] ?? ''),
                'category' => (string) ($validated['category'] ?? 'Geral'),
            ],
            $this->fiscalRestaurantContext($slug)
        );

        DB::table('products')->where('id', $product)->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'price' => round((float) $validated['price'], 2),
            'category' => $validated['category'] ?? 'Geral',
            'emoji' => $validated['emoji'] ?? '🍽️',
            'status' => $validated['status'] ?? 'active',
            'size_options' => json_encode($validated['size_options'] ?? [], JSON_UNESCAPED_UNICODE),
            'extra_options' => json_encode($validated['extra_options'] ?? [], JSON_UNESCAPED_UNICODE),
            'manage_stock' => (bool) ($validated['manage_stock'] ?? false),
            'stock_qty' => (int) ($validated['stock_qty'] ?? 0),
            'fiscal_ncm' => $fiscal['fiscal_ncm'],
            'fiscal_cfop' => $fiscal['fiscal_cfop'],
            'fiscal_unidade' => $fiscal['fiscal_unidade'],
            'fiscal_icms_origem' => $fiscal['fiscal_icms_origem'],
            'fiscal_icms_cst' => $fiscal['fiscal_icms_cst'],
            'fiscal_class' => $fiscal['fiscal_class'],
            'fiscal_confidence' => $fiscal['fiscal_confidence'],
            'fiscal_source' => $fiscal['fiscal_source'],
            'fiscal_keywords' => json_encode($fiscal['fiscal_keywords'], JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Produto {$validated['name']} atualizado", 'var(--blue)');

        return response()->json(['ok' => true]);
    }

    public function deleteProduct(Request $request, string $slug, int $product): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('products')->where('id', $product)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Produto nao encontrado.'], 404);
        }

        DB::table('products')->where('id', $product)->delete();
        $this->addActivity($slug, "Produto {$row->name} removido do cardapio", 'var(--red)');

        return response()->json(['ok' => true]);
    }

    public function storeCoupon(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'type_label' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['required', 'date_format:Y-m-d'],
            'per_customer_limit' => ['nullable', 'boolean'],
            'color' => ['nullable', Rule::in(['orange', 'green', 'blue', 'purple'])],
        ]);

        $code = strtoupper(trim($validated['code']));
        $expiresAt = Carbon::createFromFormat('Y-m-d', (string) $validated['expires_at'])->endOfDay();

        DB::table('coupons')->insert([
            'restaurant_slug' => $slug,
            'code' => $code,
            'type_label' => $validated['type_label'] ?? 'Cupom',
            'description' => $validated['description'] ?? '',
            'usage_limit' => isset($validated['usage_limit']) ? (string) ((int) $validated['usage_limit']) : null,
            'expires_text' => $expiresAt->format('d/m/Y'),
            'expires_at' => $expiresAt,
            'per_customer_limit' => (bool) ($validated['per_customer_limit'] ?? true),
            'color' => $validated['color'] ?? 'orange',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Cupom {$code} criado", 'var(--blue)');

        return response()->json(['ok' => true]);
    }

    public function toggleCoupon(Request $request, string $slug, int $coupon): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('coupons')->where('id', $coupon)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Cupom nao encontrado.'], 404);
        }

        $next = ! (bool) $row->is_active;

        DB::table('coupons')->where('id', $coupon)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Cupom {$row->code} ".($next ? 'ativado' : 'desativado'), $next ? 'var(--green)' : 'var(--red)');

        return response()->json(['ok' => true]);
    }

    public function updateCoupon(Request $request, string $slug, int $coupon): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('coupons')->where('id', $coupon)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Cupom nao encontrado.'], 404);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'type_label' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['required', 'date_format:Y-m-d'],
            'per_customer_limit' => ['nullable', 'boolean'],
            'color' => ['nullable', Rule::in(['orange', 'green', 'blue', 'purple'])],
        ]);

        $expiresAt = Carbon::createFromFormat('Y-m-d', (string) $validated['expires_at'])->endOfDay();

        DB::table('coupons')->where('id', $coupon)->update([
            'code' => strtoupper(trim($validated['code'])),
            'type_label' => $validated['type_label'] ?? 'Cupom',
            'description' => $validated['description'] ?? '',
            'usage_limit' => isset($validated['usage_limit']) ? (string) ((int) $validated['usage_limit']) : null,
            'expires_text' => $expiresAt->format('d/m/Y'),
            'expires_at' => $expiresAt,
            'per_customer_limit' => (bool) ($validated['per_customer_limit'] ?? true),
            'color' => $validated['color'] ?? 'orange',
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Cupom {$validated['code']} atualizado", 'var(--blue)');

        return response()->json(['ok' => true]);
    }

    public function deleteCoupon(Request $request, string $slug, int $coupon): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('coupons')->where('id', $coupon)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Cupom nao encontrado.'], 404);
        }

        DB::table('coupons')->where('id', $coupon)->delete();
        $this->addActivity($slug, "Cupom {$row->code} removido", 'var(--red)');

        return response()->json(['ok' => true]);
    }

    public function storeDriver(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'vehicle' => ['required', Rule::in(['moto', 'bike'])],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        DB::table('drivers')->insert([
            'restaurant_slug' => $slug,
            'name' => $validated['name'],
            'phone' => trim($validated['phone']),
            'email' => isset($validated['email']) ? trim((string) $validated['email']) : null,
            'vehicle' => $validated['vehicle'],
            'password' => Hash::make($validated['password']),
            'is_online' => false,
            'is_busy' => false,
            'trips_today' => 0,
            'rating' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Entregador {$validated['name']} cadastrado", 'var(--purple)');

        return response()->json(['ok' => true]);
    }

    public function updateDriver(Request $request, string $slug, int $driver): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('drivers')->where('id', $driver)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Entregador nao encontrado.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'vehicle' => ['required', Rule::in(['moto', 'bike'])],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'phone' => trim($validated['phone']),
            'email' => isset($validated['email']) ? trim((string) $validated['email']) : null,
            'vehicle' => $validated['vehicle'],
            'updated_at' => now(),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        DB::table('drivers')->where('id', $driver)->update($updateData);

        $this->addActivity($slug, "Entregador {$validated['name']} atualizado", 'var(--blue)');

        return response()->json(['ok' => true]);
    }

    public function deleteDriver(Request $request, string $slug, int $driver): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('drivers')->where('id', $driver)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Entregador nao encontrado.'], 404);
        }

        DB::table('drivers')->where('id', $driver)->delete();
        $this->addActivity($slug, "Entregador {$row->name} removido", 'var(--red)');

        return response()->json(['ok' => true]);
    }

    // ============ Mesas (pedido via QR Code) ============

    /**
     * Lista todas as mesas do restaurante com URL do QR.
     */
    public function listTables(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $rows = DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $tables = $rows->map(fn ($r) => [
            'id' => (int) $r->id,
            'label' => (string) $r->label,
            'capacity' => $r->capacity !== null ? (int) $r->capacity : null,
            'qr_token' => (string) $r->qr_token,
            'is_active' => (bool) $r->is_active,
            'position' => (int) $r->position,
            'notes' => (string) ($r->notes ?? ''),
            'qr_url' => route('storefront.table', ['slug' => $slug, 'qrToken' => $r->qr_token]),
            'qr_image_url' => route('admin.restaurante.tables.qr', ['slug' => $slug, 'table' => $r->id]),
            'created_at' => $r->created_at,
        ]);

        return response()->json(['ok' => true, 'tables' => $tables]);
    }

    public function storeTable(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $exists = DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->where('label', $validated['label'])
            ->exists();
        if ($exists) {
            return response()->json(['message' => 'Ja existe uma mesa com este nome.'], 422);
        }

        $maxPos = (int) DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->max('position');

        $id = DB::table('restaurant_tables')->insertGetId([
            'restaurant_slug' => $slug,
            'label' => $validated['label'],
            'capacity' => $validated['capacity'] ?? null,
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
            'position' => $maxPos + 1,
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Mesa {$validated['label']} criada", 'var(--purple, #8b5cf6)');

        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function updateTable(Request $request, string $slug, int $table): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Se mudou o label, checa conflito com outra mesa do mesmo restaurante.
        if ($validated['label'] !== $row->label) {
            $conflict = DB::table('restaurant_tables')
                ->where('restaurant_slug', $slug)
                ->where('label', $validated['label'])
                ->where('id', '!=', $table)
                ->exists();
            if ($conflict) {
                return response()->json(['message' => 'Ja existe outra mesa com este nome.'], 422);
            }
        }

        DB::table('restaurant_tables')->where('id', $table)->update([
            'label' => $validated['label'],
            'capacity' => $validated['capacity'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? $row->is_active),
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function toggleTable(Request $request, string $slug, int $table): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        $newActive = ! (bool) $row->is_active;
        DB::table('restaurant_tables')->where('id', $table)->update([
            'is_active' => $newActive,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'is_active' => $newActive]);
    }

    public function deleteTable(Request $request, string $slug, int $table): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        DB::table('restaurant_tables')->where('id', $table)->delete();
        $this->addActivity($slug, "Mesa {$row->label} removida", 'var(--red)');

        return response()->json(['ok' => true]);
    }

    /**
     * Regera o QR token da mesa (invalida o QR antigo).
     */
    public function regenTableToken(Request $request, string $slug, int $table): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        $newToken = (string) Str::uuid();
        DB::table('restaurant_tables')->where('id', $table)->update([
            'qr_token' => $newToken,
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "QR da Mesa {$row->label} regenerado", 'var(--blue)');

        return response()->json([
            'ok' => true,
            'qr_token' => $newToken,
            'qr_url' => route('storefront.table', ['slug' => $slug, 'qrToken' => $newToken]),
        ]);
    }

    /**
     * Retorna o QR Code da mesa como imagem PNG (para download / <img>).
     */
    public function tableQrImage(Request $request, string $slug, int $table)
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            abort(404);
        }

        $url = route('storefront.table', ['slug' => $slug, 'qrToken' => $row->qr_token]);
        // endroid/qr-code v6: usa Builder para configurar tamanho/margin/logo.
        $qr = new \Endroid\QrCode\QrCode(
            data: $url,
            size: 600,
            margin: 20
        );
        $writer = new \Endroid\QrCode\Writer\PngWriter();
        $result = $writer->write($qr);

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => 'inline; filename="mesa-' . preg_replace('/[^a-z0-9\-]/i', '-', $row->label) . '.png"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Página HTML A4 pronta para imprimir com o(s) QR(s) das mesas.
     * Aceita ?ids=1,2,3 para imprimir só algumas ou nada para imprimir todas.
     */
    public function tablesPrint(Request $request, string $slug)
    {
        $this->authorizeRestaurant($request, $slug);

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        $query = DB::table('restaurant_tables')->where('restaurant_slug', $slug)->orderBy('position')->orderBy('id');
        $idsParam = trim((string) $request->query('ids', ''));
        if ($idsParam !== '') {
            $ids = array_filter(array_map('intval', explode(',', $idsParam)));
            if (! empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }
        $tables = $query->get()->map(fn ($t) => [
            'id' => (int) $t->id,
            'label' => (string) $t->label,
            'qr_url' => route('storefront.table', ['slug' => $slug, 'qrToken' => $t->qr_token]),
            'qr_image_url' => route('admin.restaurante.tables.qr', ['slug' => $slug, 'table' => $t->id]),
        ]);

        return view('admin.tables-print', [
            'restaurant' => $restaurant,
            'slug' => $slug,
            'tables' => $tables,
        ]);
    }

    // ============ /Mesas ============

    /**
     * Fecha a comanda de uma mesa: marca todos os pedidos abertos com order_type='mesa'
     * e table_label correspondente como 'entregue' (comanda paga/finalizada).
     */
    public function closeTableBill(Request $request, string $slug, int $table): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('restaurant_tables')->where('id', $table)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        $openStatuses = ['novo', 'preparo', 'aguardando_pagamento'];
        $affected = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_type', 'mesa')
            ->where('table_label', $row->label)
            ->whereIn('status', $openStatuses)
            ->update([
                'status' => 'entregue',
                'payment_status' => DB::raw("CASE WHEN payment_status IN ('paid','pago') THEN payment_status ELSE 'paid' END"),
                'updated_at' => now(),
            ]);

        $this->addActivity($slug, "Comanda da {$row->label} fechada ({$affected} pedidos)", 'var(--green)');

        return response()->json(['ok' => true, 'closed_orders' => $affected]);
    }

    /**
     * Retorna chamados de garçom pendentes (para o painel admin fazer polling).
     */
    public function waiterCalls(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $rows = DB::table('table_waiter_calls')
            ->where('restaurant_slug', $slug)
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->limit(50)
            ->get();

        return response()->json([
            'ok' => true,
            'calls' => $rows->map(fn ($c) => [
                'id' => (int) $c->id,
                'table_id' => (int) $c->table_id,
                'table_label' => (string) $c->table_label,
                'reason' => (string) $c->reason,
                'created_at' => $c->created_at,
            ]),
        ]);
    }

    public function ackWaiterCall(Request $request, string $slug, int $call): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('table_waiter_calls')->where('id', $call)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Chamado nao encontrado.'], 404);
        }

        DB::table('table_waiter_calls')->where('id', $call)->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    // ============ Garçons (PDV) ============

    public function listWaiters(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        $rows = DB::table('waiters')->where('restaurant_slug', $slug)->orderBy('name')->get();
        return response()->json(['ok' => true, 'waiters' => $rows->map(fn ($w) => [
            'id' => (int) $w->id, 'name' => (string) $w->name, 'phone' => (string) $w->phone,
            'email' => (string) ($w->email ?? ''), 'is_active' => (bool) $w->is_active,
        ])]);
    }

    public function storeWaiter(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);
        $phone = preg_replace('/\D+/', '', $v['phone']);
        $exists = DB::table('waiters')->where('restaurant_slug', $slug)->where('phone', $phone)->exists();
        if ($exists) return response()->json(['message' => 'Ja existe garçom com este telefone.'], 422);

        DB::table('waiters')->insert([
            'restaurant_slug' => $slug,
            'name' => $v['name'], 'phone' => $phone, 'email' => $v['email'] ?? null,
            'password' => Hash::make($v['password']),
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->addActivity($slug, "Garçom {$v['name']} cadastrado", 'var(--orange)');
        return response()->json(['ok' => true]);
    }

    public function updateWaiter(Request $request, string $slug, int $waiter): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        $row = DB::table('waiters')->where('id', $waiter)->where('restaurant_slug', $slug)->first();
        if (! $row) return response()->json(['message' => 'Garçom não encontrado.'], 404);
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', 'min:4', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $update = [
            'name' => $v['name'],
            'phone' => preg_replace('/\D+/', '', $v['phone']),
            'email' => $v['email'] ?? null,
            'is_active' => (bool) ($v['is_active'] ?? $row->is_active),
            'updated_at' => now(),
        ];
        if (! empty($v['password'])) $update['password'] = Hash::make($v['password']);
        DB::table('waiters')->where('id', $waiter)->update($update);
        return response()->json(['ok' => true]);
    }

    public function deleteWaiter(Request $request, string $slug, int $waiter): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);
        $row = DB::table('waiters')->where('id', $waiter)->where('restaurant_slug', $slug)->first();
        if (! $row) return response()->json(['message' => 'Garçom não encontrado.'], 404);
        DB::table('waiter_sessions')->where('waiter_id', $waiter)->delete();
        DB::table('waiters')->where('id', $waiter)->delete();
        $this->addActivity($slug, "Garçom {$row->name} removido", 'var(--red)');
        return response()->json(['ok' => true]);
    }

    // ============ /Garçons ============

    /**
     * Retorna dados completos do pedido para o modal de detalhes:
     * itens (com adicionais/tamanho), endereço, cliente, pagamento, entregador,
     * cupom, timeline (activities), notas e link de rastreamento vigente.
     */
    public function orderDetails(Request $request, string $slug, string $order): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('orders as o')
            ->leftJoin('drivers as d', 'd.id', '=', 'o.assigned_driver_id')
            ->where('o.id', $order)
            ->where('o.restaurant_slug', $slug)
            ->first([
                'o.*',
                'd.name as assigned_driver_name',
                'd.phone as assigned_driver_phone',
            ]);

        if (! $row) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        $items = [];
        $rawItems = $row->items;
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        } elseif (is_array($rawItems)) {
            $items = $rawItems;
        }

        // Normaliza os itens para o front (nome, qty, price, size, extras[]).
        $normalizedItems = array_values(array_map(static function ($item): array {
            $extras = [];
            $rawExtras = $item['extras'] ?? $item['add_ons'] ?? [];
            if (is_array($rawExtras)) {
                foreach ($rawExtras as $ex) {
                    if (is_string($ex)) {
                        $extras[] = ['name' => $ex, 'price' => null];
                    } elseif (is_array($ex)) {
                        $extras[] = [
                            'name' => (string) ($ex['name'] ?? $ex['label'] ?? ''),
                            'price' => isset($ex['price']) ? (float) $ex['price'] : null,
                        ];
                    }
                }
            }

            return [
                'name' => (string) ($item['name'] ?? $item['product'] ?? 'Item'),
                'qty' => (int) ($item['qty'] ?? $item['quantity'] ?? 1),
                'price' => isset($item['price']) ? (float) $item['price'] : null,
                'size' => $item['size'] ?? $item['size_label'] ?? null,
                'notes' => $item['notes'] ?? $item['obs'] ?? null,
                'extras' => $extras,
            ];
        }, $items));

        // Timeline: reutiliza activities gerais (não temos tabela específica por pedido).
        // Retorna também as datas dos status.
        $timeline = [
            ['status' => 'novo', 'label' => 'Pedido recebido', 'at' => $row->created_at, 'reached' => true],
        ];
        $status = (string) ($row->status ?? 'novo');
        $flow = ['novo', 'preparo', 'saiu', 'entregue'];
        $reachedIndex = array_search($status, $flow, true);
        $stageMap = [
            'preparo' => 'Confirmado / em preparo',
            'saiu' => 'Saiu para entrega',
            'entregue' => 'Entregue',
        ];
        foreach ($stageMap as $key => $label) {
            $idx = array_search($key, $flow, true);
            $reached = $reachedIndex !== false && $idx <= $reachedIndex;
            $timeline[] = ['status' => $key, 'label' => $label, 'at' => $reached ? $row->updated_at : null, 'reached' => $reached];
        }
        if ($status === 'cancelado') {
            $timeline[] = ['status' => 'cancelado', 'label' => 'Pedido cancelado', 'at' => $row->cancelled_at ?? $row->updated_at, 'reached' => true, 'reason' => $row->cancel_reason];
        }

        // Link de rastreamento vigente, se houver.
        $trackingUrl = null;
        $trackingExpiresAt = null;
        if (Schema::hasTable('delivery_runs')) {
            $run = DB::table('delivery_runs')
                ->where('order_id', (string) $row->id)
                ->orderByDesc('created_at')
                ->first(['id', 'tracking_token', 'tracking_expires_at', 'status']);
            if ($run && filled($run->tracking_token)) {
                $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
                    $slug,
                    (int) ($row->order_number ?? 0),
                    (string) $run->tracking_token
                );
                $trackingExpiresAt = $run->tracking_expires_at;
            }
        }

        // Última intent de pagamento associada.
        $payment = null;
        if (Schema::hasTable('payment_intents')) {
            $payment = DB::table('payment_intents')
                ->where('order_id', (string) $row->id)
                ->orderByDesc('created_at')
                ->first(['id', 'provider', 'status', 'amount', 'qr_code', 'qr_code_image', 'checkout_url', 'expires_at', 'paid_at']);
        }

        return response()->json([
            'ok' => true,
            'order' => [
                'id' => (string) $row->id,
                'number' => $row->order_number ?: mb_substr((string) $row->id, 0, 6),
                'status' => $status,
                'order_type' => $row->order_type ?? 'delivery',
                'table_label' => $row->table_label,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
                'cancel_reason' => $row->cancel_reason ?? null,
                'cancelled_at' => $row->cancelled_at ?? null,
                'customer' => [
                    'name' => (string) ($row->customer_name ?? ''),
                    'phone' => (string) ($row->customer_phone ?? ''),
                    'address' => (string) ($row->delivery_address ?? ''),
                ],
                'items' => $normalizedItems,
                'notes' => (string) ($row->notes ?? ''),
                'totals' => [
                    'subtotal' => isset($row->subtotal) ? (float) $row->subtotal : null,
                    'delivery_fee' => isset($row->delivery_fee) ? (float) $row->delivery_fee : null,
                    'coupon_code' => $row->coupon_code ?? null,
                    'coupon_discount' => isset($row->coupon_discount) ? (float) $row->coupon_discount : null,
                    'total' => (float) ($row->total ?? 0),
                ],
                'payment' => [
                    'method' => (string) ($row->payment_method ?? ''),
                    'status' => (string) ($row->payment_status ?? 'pending'),
                    'intent' => $payment,
                ],
                'driver' => $row->assigned_driver_name ? [
                    'name' => (string) $row->assigned_driver_name,
                    'phone' => (string) ($row->assigned_driver_phone ?? ''),
                ] : null,
                'tracking' => [
                    'url' => $trackingUrl,
                    'expires_at' => $trackingExpiresAt,
                ],
                'timeline' => $timeline,
            ],
        ]);
    }

    /**
     * Reenvia o link de rastreamento vigente por WhatsApp para o cliente do pedido.
     * Só faz sentido para pedidos de delivery com delivery_run ativo.
     */
    public function resendTrackingLink(Request $request, string $slug, string $order): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('orders')->where('id', $order)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        if ((string) ($row->order_type ?? 'delivery') !== 'delivery') {
            return response()->json(['message' => 'Pedido nao e de entrega.'], 422);
        }

        $phone = (string) ($row->customer_phone ?? '');
        if (trim($phone) === '') {
            return response()->json(['message' => 'Cliente sem WhatsApp cadastrado.'], 422);
        }

        if (! Schema::hasTable('delivery_runs')) {
            return response()->json(['message' => 'Rastreamento indisponivel.'], 422);
        }

        $run = DB::table('delivery_runs')
            ->where('order_id', (string) $row->id)
            ->orderByDesc('created_at')
            ->first(['tracking_token', 'tracking_expires_at']);

        if (! $run || blank($run->tracking_token)) {
            // Gera um novo run se não houver.
            try {
                $run = app(DeliveryTrackingService::class)->ensureDeliveryRun($slug, $row);
            } catch (Throwable $e) {
                Log::warning('Falha ao gerar delivery_run para reenvio.', [
                    'restaurant_slug' => $slug,
                    'order_id' => (string) $row->id,
                    'error' => $e->getMessage(),
                ]);
            }
            if (! $run || blank($run->tracking_token)) {
                return response()->json(['message' => 'Nao foi possivel gerar o link de rastreamento.'], 500);
            }
        }

        $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
            $slug,
            (int) ($row->order_number ?? 0),
            (string) $run->tracking_token
        );

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name']);
        $restaurantName = (string) ($restaurant->name ?? 'Restaurante');
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);
        $number = $row->order_number ?: mb_substr((string) $row->id, 0, 6);

        // Reaproveitamos o template de "saiu" que já inclui o link — mesmo que o pedido esteja em outro status,
        // o cliente entende como "acompanhe seu pedido aqui".
        $result = $whats->sendOrderStatusUpdate(
            $restaurantName,
            $number,
            'saiu',
            $phone,
            $instance,
            $trackingUrl
        );

        if (! ($result['ok'] ?? false)) {
            return response()->json([
                'message' => 'Falha ao enviar via WhatsApp.',
                'reason' => $result['reason'] ?? 'unknown',
            ], 502);
        }

        $this->addActivity($slug, "Link de rastreamento reenviado ao cliente do pedido #{$number}", 'var(--blue)');

        return response()->json([
            'ok' => true,
            'tracking_url' => $trackingUrl,
        ]);
    }

    public function deleteCustomer(Request $request, string $slug, int $customer): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $row = DB::table('customers')->where('id', $customer)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Cliente nao encontrado.'], 404);
        }

        DB::table('customers')->where('id', $customer)->delete();
        $this->addActivity($slug, "Cliente {$row->name} removido da base", 'var(--red)');

        return response()->json(['ok' => true]);
    }

    /**
     * Atribui manualmente um entregador a um pedido/corrida específica.
     * Só aceita pedidos de delivery cujo delivery_run ainda não foi aceito por outro.
     */
    public function assignDriverToOrder(Request $request, string $slug, string $order): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
        ]);

        $orderRow = DB::table('orders')->where('id', $order)->where('restaurant_slug', $slug)->first();
        if (! $orderRow) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        if ((string) ($orderRow->order_type ?? 'delivery') !== 'delivery') {
            return response()->json(['message' => 'Este pedido nao e de entrega.'], 422);
        }

        if (in_array((string) ($orderRow->status ?? 'novo'), ['entregue', 'cancelado'], true)) {
            return response()->json(['message' => 'Pedido finalizado nao aceita atribuicao.'], 422);
        }

        $driver = DB::table('drivers')->where('id', (int) $validated['driver_id'])->where('restaurant_slug', $slug)->first();
        if (! $driver) {
            return response()->json(['message' => 'Entregador invalido para esta loja.'], 422);
        }

        // Garante que existe um delivery_run e faz a associação.
        $run = app(DeliveryTrackingService::class)->ensureDeliveryRun($slug, $orderRow);
        if (! $run) {
            return response()->json(['message' => 'Nao foi possivel preparar a corrida.'], 500);
        }

        if (! in_array((string) $run->status, ['offered', 'accepted'], true)) {
            return response()->json(['message' => 'Corrida ja iniciada ou concluida.'], 422);
        }

        DB::table('delivery_runs')->where('id', $run->id)->update([
            'driver_id' => (int) $driver->id,
            'status' => 'accepted',
            'accepted_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('orders')->where('id', $order)->update([
            'driver_id' => (int) $driver->id,
            'driver_name' => (string) $driver->name,
            'assigned_driver_id' => (int) $driver->id,
            'delivery_run_id' => (string) $run->id,
            'updated_at' => now(),
        ]);

        DB::table('drivers')->where('id', (int) $driver->id)->update([
            'is_busy' => true,
            'updated_at' => now(),
        ]);

        $number = $orderRow->order_number ?: mb_substr((string) $orderRow->id, 0, 6);
        $this->addActivity($slug, "Entregador {$driver->name} atribuido ao pedido #{$number}", 'var(--blue)');

        return response()->json([
            'ok' => true,
            'driver' => [
                'id' => (int) $driver->id,
                'name' => (string) $driver->name,
                'phone' => (string) ($driver->phone ?? ''),
            ],
        ]);
    }

    public function saveSettings(Request $request, FocusEmpresaService $focusEmpresaService, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $section = (string) $request->input('section', 'general');

        if (! in_array($section, ['general', 'hours', 'delivery', 'payments', 'notifications', 'appearance', 'security', 'fiscal'], true)) {
            return response()->json(['message' => 'Secao de configuracao invalida.'], 422);
        }

        if ($section === 'general') {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:160'],
                'category' => ['nullable', 'string', 'max:80'],
                'description' => ['nullable', 'string', 'max:1000'],
                'person_type' => ['nullable', 'in:cpf,cnpj'],
                'cnpj' => ['nullable', 'string', 'max:30'],
                'cpf' => ['nullable', 'string', 'max:20'],
                'phone' => ['nullable', 'string', 'max:40'],
                'address' => ['nullable', 'string', 'max:255'],
                'instagram' => ['nullable', 'string', 'max:120'],
                'url' => ['nullable', 'string', 'max:255'],
                'is_public' => ['nullable', 'boolean'],
                'accepting_orders' => ['nullable', 'boolean'],
            ]);

            // Normaliza documento conforme o person_type escolhido; se person_type não foi
            // enviado, mantemos o que já existir no banco (sem forçar valor).
            $personType = $validated['person_type'] ?? null;
            $cnpjDigits = preg_replace('/\D+/', '', (string) ($validated['cnpj'] ?? ''));
            $cpfDigits = preg_replace('/\D+/', '', (string) ($validated['cpf'] ?? ''));

            if ($personType === 'cnpj' && $cnpjDigits !== '' && strlen($cnpjDigits) !== 14) {
                return response()->json([
                    'message' => 'CNPJ invalido. Informe os 14 digitos.',
                    'errors' => ['cnpj' => ['CNPJ deve conter 14 dígitos.']],
                ], 422);
            }
            if ($personType === 'cpf' && $cpfDigits !== '' && strlen($cpfDigits) !== 11) {
                return response()->json([
                    'message' => 'CPF invalido. Informe os 11 digitos.',
                    'errors' => ['cpf' => ['CPF deve conter 11 dígitos.']],
                ], 422);
            }

            $update = [
                'owner_user_id' => $request->user()->id,
                'name' => $validated['name'],
                'category' => $validated['category'] ?? 'Pizza',
                'description' => $validated['description'] ?? '',
                'phone' => $validated['phone'] ?? '',
                'address' => $validated['address'] ?? '',
                'instagram' => $validated['instagram'] ?? '',
                'public_url' => $validated['url'] ?? 'deliveryos.com/'.$slug,
                'is_public' => (bool) ($validated['is_public'] ?? true),
                'accepting_orders' => (bool) ($validated['accepting_orders'] ?? true),
                'updated_at' => now(),
                'created_at' => now(),
            ];

            // Se o tipo de pessoa foi informado, atualiza o par (person_type, cnpj/cpf) de forma coerente:
            // quando é cpf, o cnpj é limpado; quando é cnpj, o cpf é limpado.
            if ($personType !== null) {
                $update['person_type'] = $personType;
                if ($personType === 'cpf') {
                    $update['cpf'] = $cpfDigits !== '' ? $cpfDigits : null;
                    $update['cnpj'] = null;
                } else {
                    $update['cnpj'] = $cnpjDigits !== '' ? $cnpjDigits : null;
                    $update['cpf'] = null;
                }
            } else {
                // Sem person_type explícito: mantém compatibilidade antiga (apenas cnpj se veio).
                $update['cnpj'] = $cnpjDigits !== '' ? $cnpjDigits : ($validated['cnpj'] ?? '');
            }

            DB::table('restaurants')->updateOrInsert(
                ['slug' => $slug],
                $update
            );
        }

        if ($section === 'fiscal') {
            // Bloqueia emissão fiscal para pessoas físicas (Focus NFe exige CNPJ como emitente).
            $currentRestaurant = DB::table('restaurants')->where('slug', $slug)->first();
            if ($currentRestaurant && ($currentRestaurant->person_type ?? 'cnpj') === 'cpf') {
                return response()->json([
                    'message' => 'Emissão de NFC-e/NF-e indisponível para cadastro como Pessoa Física. Regularize seu MEI e altere o tipo de cadastro na aba Geral para prosseguir.',
                ], 422);
            }

            $validated = $request->validate([
                'cnpj' => ['required', 'string', 'max:30'],
                'razao_social' => ['required', 'string', 'max:180'],
                'nome_fantasia' => ['nullable', 'string', 'max:180'],
                'email' => ['nullable', 'email', 'max:255'],
                'inscricao_estadual' => ['nullable', 'string', 'max:32'],
                'inscricao_municipal' => ['nullable', 'string', 'max:32'],
                'regime_tributario' => ['required', Rule::in([1, 2, 3, 4])],
                'fiscal_logradouro' => ['required', 'string', 'max:255'],
                'fiscal_numero' => ['required', 'string', 'max:20'],
                'fiscal_complemento' => ['nullable', 'string', 'max:255'],
                'fiscal_bairro' => ['required', 'string', 'max:120'],
                'fiscal_municipio' => ['required', 'string', 'max:120'],
                'fiscal_uf' => ['required', 'string', 'size:2'],
                'fiscal_cep' => ['required', 'string', 'max:10'],
                'csc' => ['nullable', 'string', 'max:255'],
                'csc_id_homologacao' => ['nullable', 'string', 'max:10'],
                'certificado_a1_path' => ['nullable', 'string', 'max:255'],
                'certificado' => ['nullable', 'string', 'max:3000000'],
                'certificado_nome' => ['nullable', 'string', 'max:120'],
                'senha_certificado' => ['nullable', 'string', 'max:120'],
            ]);

            $cnpjDigits = preg_replace('/\D+/', '', (string) ($validated['cnpj'] ?? ''));
            if (strlen((string) $cnpjDigits) !== 14) {
                return response()->json([
                    'message' => 'CNPJ invalido. Informe os 14 digitos.',
                    'errors' => ['cnpj' => ['CNPJ deve conter 14 dígitos.']],
                ], 422);
            }

            $cepDigits = preg_replace('/\D+/', '', (string) ($validated['fiscal_cep'] ?? ''));
            if (strlen((string) $cepDigits) !== 8) {
                return response()->json([
                    'message' => 'CEP fiscal invalido. Informe os 8 digitos.',
                    'errors' => ['fiscal_cep' => ['CEP deve conter 8 dígitos.']],
                ], 422);
            }

            $certificatePath = (string) ($validated['certificado_a1_path'] ?? '');
            $base64 = trim((string) ($validated['certificado'] ?? ''));
            $originalName = trim((string) ($validated['certificado_nome'] ?? ''));
            $certificatePassword = trim((string) ($validated['senha_certificado'] ?? ''));

            if ($base64 !== '') {
                if (str_contains($base64, ',')) {
                    $base64 = (string) Str::after($base64, ',');
                }

                $binary = base64_decode($base64, true);
                if ($binary === false) {
                    return response()->json([
                        'message' => 'Arquivo de certificado invalido.',
                        'errors' => ['certificado_a1_base64' => ['Não foi possível processar o certificado.']],
                    ], 422);
                }

                if (strlen($binary) > 2_000_000) {
                    return response()->json([
                        'message' => 'Certificado muito grande.',
                        'errors' => ['certificado_a1_base64' => ['Tamanho máximo de 2MB para o certificado.']],
                    ], 422);
                }

                $safeName = Str::slug(pathinfo($originalName ?: 'certificado_a1', PATHINFO_FILENAME));
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                if (! in_array($ext, ['pfx', 'p12'], true)) {
                    $ext = 'pfx';
                }

                $fileName = trim($safeName) !== '' ? $safeName : 'certificado_a1';
                $relativePath = 'certificados/'.$slug.'/'.$fileName.'-'.now()->format('YmdHis').'.'.$ext;
                Storage::disk('local')->put($relativePath, $binary);
                $certificatePath = $relativePath;
            }

            $existingRestaurant = DB::table('restaurants')->where('slug', $slug)->first();
            $fallbackName = $request->user()->restaurant_name ?: $request->user()->name ?: Str::headline(str_replace('-', ' ', $slug));
            $encryptedCertificatePassword = $certificatePassword !== ''
                ? Crypt::encryptString($certificatePassword)
                : (string) ($existingRestaurant?->certificado_a1_password ?? '');

            $restaurantName = (string) ($existingRestaurant?->name ?? $fallbackName);
            $razaoSocial = trim((string) ($validated['razao_social'] ?? ''));
            $nomeFantasia = trim((string) ($validated['nome_fantasia'] ?? ''));
            $logradouroFiscal = trim((string) ($validated['fiscal_logradouro'] ?? ''));
            $numeroFiscal = trim((string) ($validated['fiscal_numero'] ?? ''));
            $complementoFiscal = trim((string) ($validated['fiscal_complemento'] ?? ''));
            $bairroFiscal = trim((string) ($validated['fiscal_bairro'] ?? ''));
            $municipioFiscal = trim((string) ($validated['fiscal_municipio'] ?? ''));
            $ufFiscal = Str::upper(trim((string) ($validated['fiscal_uf'] ?? '')));
            $emailFiscal = trim((string) ($validated['email'] ?? ''));
            $cscIdHomologacao = preg_replace('/\D+/', '', (string) ($validated['csc_id_homologacao'] ?? ''));
            $regimeTributario = (int) ($validated['regime_tributario'] ?? 1);

            DB::table('restaurants')->where('slug', $slug)->update([
                'focus_sync_status' => 'pendente',
                'focus_sync_message' => 'Sincronizacao com Focus em andamento...',
                'updated_at' => now(),
            ]);

            DB::table('restaurants')->updateOrInsert(
                ['slug' => $slug],
                [
                    'owner_user_id' => $request->user()->id,
                    'name' => $restaurantName,
                    'razao_social' => $razaoSocial !== '' ? $razaoSocial : $restaurantName,
                    'nome_fantasia' => $nomeFantasia !== '' ? $nomeFantasia : $restaurantName,
                    'category' => $existingRestaurant?->category ?? 'Pizza',
                    'description' => $existingRestaurant?->description ?? '',
                    'public_url' => $existingRestaurant?->public_url ?? ('deliveryos.com/'.$slug),
                    'is_public' => isset($existingRestaurant?->is_public) ? (bool) $existingRestaurant?->is_public : true,
                    'accepting_orders' => isset($existingRestaurant?->accepting_orders) ? (bool) $existingRestaurant?->accepting_orders : true,
                    'cnpj' => $cnpjDigits,
                    'email' => $emailFiscal,
                    'inscricao_estadual' => trim((string) ($validated['inscricao_estadual'] ?? '')),
                    'inscricao_municipal' => trim((string) ($validated['inscricao_municipal'] ?? '')),
                    'regime_tributario' => $regimeTributario,
                    'fiscal_logradouro' => $logradouroFiscal,
                    'fiscal_numero' => $numeroFiscal,
                    'fiscal_complemento' => $complementoFiscal,
                    'fiscal_bairro' => $bairroFiscal,
                    'fiscal_municipio' => $municipioFiscal,
                    'fiscal_uf' => $ufFiscal,
                    'fiscal_cep' => $cepDigits,
                    'csc' => trim((string) ($validated['csc'] ?? '')),
                    'csc_id_homologacao' => $cscIdHomologacao !== '' ? $cscIdHomologacao : null,
                    'certificado_a1_path' => $certificatePath,
                    'certificado_a1_password' => $encryptedCertificatePassword,
                    'focus_sync_status' => 'pendente',
                    'focus_sync_message' => 'Sincronizacao com Focus em andamento...',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $restaurantModel = Restaurante::query()->where('slug', $slug)->first();
            if (! $restaurantModel) {
                return response()->json(['message' => 'Restaurante nao encontrado para sincronizacao fiscal.'], 404);
            }

            $syncOptions = [
                'certificado_base64' => $base64,
                'senha_certificado' => $certificatePassword,
            ];

            if ($syncOptions['certificado_base64'] === '' && filled($restaurantModel->certificado_a1_path)) {
                try {
                    if (Storage::disk('local')->exists((string) $restaurantModel->certificado_a1_path)) {
                        $syncOptions['certificado_base64'] = base64_encode(
                            (string) Storage::disk('local')->get((string) $restaurantModel->certificado_a1_path)
                        );
                    }
                } catch (Throwable) {
                    $syncOptions['certificado_base64'] = '';
                }
            }

            if ($syncOptions['senha_certificado'] === '' && filled($restaurantModel->certificado_a1_password)) {
                try {
                    $syncOptions['senha_certificado'] = Crypt::decryptString((string) $restaurantModel->certificado_a1_password);
                } catch (Throwable) {
                    $syncOptions['senha_certificado'] = '';
                }
            }

            try {
                $syncResult = $focusEmpresaService->syncEmpresa($restaurantModel, $syncOptions);

                DB::table('restaurants')->where('slug', $slug)->update([
                    'focus_empresa_id' => (int) ($syncResult['empresa_id'] ?? 0) ?: null,
                    'focus_client_app_id' => (int) ($syncResult['client_app_id'] ?? 0) ?: null,
                    'focus_sync_status' => 'sincronizado',
                    'focus_sync_message' => 'Empresa sincronizada com sucesso na Focus NFe.',
                    'focus_last_synced_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (Throwable $e) {
                $errorMessage = mb_substr($e->getMessage(), 0, 1200);

                DB::table('restaurants')->where('slug', $slug)->update([
                    'focus_sync_status' => 'erro',
                    'focus_sync_message' => $errorMessage,
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'message' => 'Dados fiscais salvos, mas a sincronizacao com Focus falhou.',
                    'errors' => ['focus_sync' => [$errorMessage]],
                ], 422);
            }
        }

        if (! in_array($section, ['general', 'fiscal'], true)) {
            $rules = match ($section) {
                'hours' => [
                    'hours' => ['required', 'array'],
                    'hours.*.enabled' => ['nullable', 'boolean'],
                    'hours.*.open' => ['nullable', 'date_format:H:i'],
                    'hours.*.close' => ['nullable', 'date_format:H:i'],
                ],
                'delivery' => [
                    'radius_km' => ['nullable', 'numeric', 'min:0'],
                    'fee' => ['nullable', 'numeric', 'min:0'],
                    'free_over' => ['nullable', 'numeric', 'min:0'],
                    'min_order' => ['nullable', 'numeric', 'min:0'],
                    'avg_time_min' => ['nullable', 'integer', 'min:0'],
                    'allow_pickup' => ['nullable', 'boolean'],
                    'allow_dinein' => ['nullable', 'boolean'],
                ],
                'payments' => [
                    'pix_enabled' => ['nullable', 'boolean'],
                    'card_enabled' => ['nullable', 'boolean'],
                    'cash_enabled' => ['nullable', 'boolean'],
                    'meal_enabled' => ['nullable', 'boolean'],
                    'pix_key' => ['nullable', 'string', 'max:160'],
                ],
                'notifications' => [
                    'sound' => ['nullable', 'boolean'],
                    'whatsapp' => ['nullable', 'boolean'],
                    'email' => ['nullable', 'boolean'],
                ],
                'appearance' => [
                    'primary_color' => ['nullable', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
                    'secondary_color' => ['nullable', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
                    'theme' => ['nullable', Rule::in(['moderno', 'minimal', 'classico'])],
                    'banner_url' => ['nullable', 'url', 'max:255'],
                ],
                'security' => [
                    'critical_confirm' => ['nullable', 'boolean'],
                    'session_auto_expire' => ['nullable', 'boolean'],
                    'session_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
                    'customer_auth_mode' => ['nullable', Rule::in(['guest', 'optional', 'required'])],
                    'allow_password_reset' => ['nullable', 'boolean'],
                ],
                default => [],
            };

            $validatedSection = $request->validate($rules);

            $current = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();

            $payload = [
                'restaurant_slug' => $slug,
                'hours' => $section === 'hours' ? json_encode($validatedSection['hours'] ?? [], JSON_UNESCAPED_UNICODE) : ($current->hours ?? json_encode($this->defaultSettings()['hours'])),
                'delivery' => $section === 'delivery' ? json_encode($validatedSection, JSON_UNESCAPED_UNICODE) : ($current->delivery ?? json_encode($this->defaultSettings()['delivery'])),
                'payments' => $section === 'payments' ? json_encode($validatedSection, JSON_UNESCAPED_UNICODE) : ($current->payments ?? json_encode($this->defaultSettings()['payments'])),
                'notifications' => $section === 'notifications' ? json_encode($validatedSection, JSON_UNESCAPED_UNICODE) : ($current->notifications ?? json_encode($this->defaultSettings()['notifications'])),
                'appearance' => $section === 'appearance' ? json_encode($validatedSection, JSON_UNESCAPED_UNICODE) : ($current->appearance ?? json_encode($this->defaultSettings()['appearance'])),
                'security' => $section === 'security' ? json_encode($validatedSection, JSON_UNESCAPED_UNICODE) : ($current->security ?? json_encode($this->defaultSettings()['security'])),
                'updated_at' => now(),
                'created_at' => now(),
            ];

            DB::table('restaurant_settings')->updateOrInsert(
                ['restaurant_slug' => $slug],
                $payload,
            );
        }

        $this->addActivity($slug, 'Configuracoes do restaurante atualizadas', 'var(--green)');

        return response()->json(['ok' => true]);
    }

    public function replyReview(Request $request, string $slug, int $review): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:1000'],
        ]);

        $row = DB::table('reviews')->where('id', $review)->where('restaurant_slug', $slug)->first();
        if (! $row) {
            return response()->json(['message' => 'Avaliacao nao encontrada.'], 404);
        }

        DB::table('reviews')->where('id', $review)->update([
            'reply_text' => $validated['reply'],
            'replied_at' => now(),
            'needs_attention' => false,
            'updated_at' => now(),
        ]);

        $this->addActivity($slug, "Resposta enviada para avaliacao de {$row->customer_name}", 'var(--blue)');

        return response()->json(['ok' => true]);
    }

    public function setStoreStatus(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $validated = $request->validate([
            'is_open' => ['required', 'boolean'],
        ]);

        $existing = DB::table('restaurants')->where('slug', $slug)->first();

        if ($existing) {
            DB::table('restaurants')->where('slug', $slug)->update([
                'accepting_orders' => (bool) $validated['is_open'],
                'updated_at' => now(),
            ]);
        } else {
            DB::table('restaurants')->insert([
                'slug' => $slug,
                'owner_user_id' => $request->user()->id,
                'name' => $request->user()->restaurant_name ?: $request->user()->name ?: 'Meu Restaurante',
                'category' => 'Pizza',
                'description' => '',
                'public_url' => 'deliveryos.com/'.$slug,
                'is_public' => true,
                'accepting_orders' => (bool) $validated['is_open'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $message = (bool) $validated['is_open']
            ? 'Loja aberta para novos pedidos'
            : 'Loja fechada para novos pedidos';

        $this->addActivity($slug, $message, (bool) $validated['is_open'] ? 'var(--green)' : 'var(--red)');

        return response()->json([
            'ok' => true,
            'accepting_orders' => (bool) $validated['is_open'],
        ]);
    }

    public function whatsappStatus(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        /** @var EvolutionWhatsAppService $service */
        $service = app(EvolutionWhatsAppService::class);
        $instance = $service->instanceNameForRestaurant($slug);

        if (! $service->configured()) {
            return response()->json([
                'ok' => true,
                'configured' => false,
                'instance' => $instance,
                'connected' => false,
                'state' => 'not_configured',
            ]);
        }

        $state = $service->connectionState($instance);

        return response()->json([
            'ok' => true,
            'configured' => true,
            'instance' => $instance,
            'connected' => (bool) ($state['connected'] ?? false),
            'state' => (string) ($state['state'] ?? 'unknown'),
            'reason' => $state['reason'] ?? null,
        ]);
    }

    public function whatsappConnect(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        /** @var EvolutionWhatsAppService $service */
        $service = app(EvolutionWhatsAppService::class);
        $instance = $service->instanceNameForRestaurant($slug);

        if (! $service->configured()) {
            return response()->json(['message' => 'Evolution API nao configurada.'], 422);
        }

        $ensure = $service->ensureInstance($instance);
        if (! ($ensure['ok'] ?? false)) {
            return response()->json(['message' => 'Nao foi possivel preparar instancia WhatsApp.'], 422);
        }

        $dynamicWebhookUrl = rtrim((string) $request->getSchemeAndHttpHost(), '/').'/webhooks/evolution/whatsapp';
        $webhook = $service->ensureInboundWebhook($instance, $dynamicWebhookUrl);
        if (! ($webhook['ok'] ?? false)) {
            $this->addActivity($slug, 'Webhook inbound do WhatsApp nao configurado. Avaliacoes por resposta podem falhar.', 'var(--yellow)');
        }

        $qr = $service->connectQrCode($instance);
        if (! ($qr['ok'] ?? false)) {
            return response()->json(['message' => 'Nao foi possivel gerar QR Code no momento.'], 422);
        }

        return response()->json([
            'ok' => true,
            'instance' => $instance,
            'connected' => (bool) ($qr['connected'] ?? false),
            'state' => (string) ($qr['state'] ?? 'unknown'),
            'qr_code' => $qr['qr_code'] ?? null,
            'webhook_configured' => (bool) ($webhook['ok'] ?? false),
        ]);
    }

    public function whatsappDisconnect(Request $request, string $slug): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        /** @var EvolutionWhatsAppService $service */
        $service = app(EvolutionWhatsAppService::class);
        $instance = $service->instanceNameForRestaurant($slug);

        if (! $service->configured()) {
            return response()->json(['message' => 'Evolution API nao configurada.'], 422);
        }

        $result = $service->disconnect($instance);
        if (! ($result['ok'] ?? false)) {
            return response()->json(['message' => 'Nao foi possivel desconectar WhatsApp.'], 422);
        }

        return response()->json(['ok' => true]);
    }

    public function connectPaymentProvider(Request $request, PaymentConnectionService $paymentConnectionService, string $slug, string $provider): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        try {
            $payload = $paymentConnectionService->buildConnectPayload($provider, $slug, (int) $request->user()->id);

            RestaurantPaymentAccount::query()->updateOrCreate(
                ['restaurant_slug' => $slug, 'provider' => (string) $payload['provider']],
                ['status' => 'connecting', 'last_error' => null, 'updated_at' => now()]
            );

            return response()->json([
                'ok' => true,
                'provider' => $payload['provider'],
                'redirect_url' => $payload['redirect_url'],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Nao foi possivel iniciar conexao com gateway.',
                'errors' => ['payment_provider' => [$e->getMessage()]],
            ], 422);
        }
    }

    public function paymentProviderCallback(Request $request, PaymentConnectionService $paymentConnectionService, string $slug, string $provider): RedirectResponse
    {
        $this->authorizeRestaurant($request, $slug);

        $code = trim((string) $request->query('code', ''));
        $state = trim((string) $request->query('state', ''));
        $error = trim((string) $request->query('error', ''));
        $errorDescription = trim((string) $request->query('error_description', ''));

        $providerKey = $this->normalizePaymentProvider($provider);
        $redirectBase = route('admin.restaurante', ['slug' => $slug]);

        if ($error !== '') {
            RestaurantPaymentAccount::query()->updateOrCreate(
                ['restaurant_slug' => $slug, 'provider' => $providerKey],
                [
                    'status' => 'error',
                    'last_error' => $errorDescription !== '' ? $errorDescription : $error,
                    'updated_at' => now(),
                ]
            );

            return redirect()->to($redirectBase.'?payment_oauth=error&provider='.$providerKey);
        }

        if ($code === '' || $state === '') {
            return redirect()->to($redirectBase.'?payment_oauth=error&provider='.$providerKey);
        }

        try {
            $result = $paymentConnectionService->exchangeCallback($providerKey, $slug, $code, $state);
            $paymentConnectionService->persistConnection($slug, $result);

            return redirect()->to($redirectBase.'?payment_oauth=ok&provider='.$providerKey);
        } catch (Throwable $e) {
            RestaurantPaymentAccount::query()->updateOrCreate(
                ['restaurant_slug' => $slug, 'provider' => $providerKey],
                ['status' => 'error', 'last_error' => mb_substr($e->getMessage(), 0, 1200), 'updated_at' => now()]
            );

            return redirect()->to($redirectBase.'?payment_oauth=error&provider='.$providerKey);
        }
    }

    public function disconnectPaymentProvider(Request $request, PaymentConnectionService $paymentConnectionService, string $slug, string $provider): JsonResponse
    {
        $this->authorizeRestaurant($request, $slug);

        try {
            $paymentConnectionService->disconnect($slug, $provider);

            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Nao foi possivel desconectar gateway.',
                'errors' => ['payment_provider' => [$e->getMessage()]],
            ], 422);
        }
    }

    private function buildPanelData(string $slug): array
    {
        try {
            return [
                'kpis' => $this->buildKpis($slug),
                'weekly_bars' => $this->weeklyBars($slug),
                'top_products' => $this->topProducts($slug),
                'activities' => $this->activities($slug),
                'payment' => $this->paymentDistribution($slug),
                'kanban' => $this->kanbanData($slug),
                'active_rides' => $this->activeRides($slug),
                'order_type_counts' => $this->orderTypeCounts($slug),
                'categories' => $this->menuCategories($slug),
                'products' => $this->products($slug),
                'coupons' => $this->coupons($slug),
                'customers' => $this->customers($slug),
                'customer_stats' => $this->customerStats($slug),
                'drivers' => $this->drivers($slug),
                'reviews' => $this->reviews($slug),
                'review_summary' => $this->reviewSummary($slug),
                'report' => $this->reportData($slug),
                'settings' => $this->settings($slug),
            ];
        } catch (Throwable $e) {
            Log::error('Falha ao montar painel dinamico.', ['error' => $e->getMessage()]);

            return [
                'kpis' => $this->emptyKpis(),
                'weekly_bars' => [],
                'top_products' => [],
                'activities' => [],
                'payment' => ['pix' => 0, 'credit' => 0, 'cash' => 0, 'meal' => 0, 'total' => 0],
                'kanban' => ['novo' => [], 'preparo' => [], 'saiu' => [], 'entregue' => []],
                'order_type_counts' => ['delivery' => 0, 'retirada' => 0, 'mesa' => 0],
                'categories' => [],
                'products' => [],
                'coupons' => [],
                'customers' => [],
                'customer_stats' => ['vip' => 0, 'recorrentes' => 0, 'inativos' => 0],
                'drivers' => [],
                'reviews' => [],
                'review_summary' => ['average' => 0, 'count' => 0, 'dist' => ['5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0], 'food' => 0, 'delivery' => 0, 'packaging' => 0, 'service' => 0],
                'report' => [
                    'revenue_month' => 0,
                    'orders_month' => 0,
                    'customers_month' => 0,
                    'ticket_month' => 0,
                    'sales_daily' => [],
                    'sales_daily_dates' => [],
                    'sales_daily_avg' => 0,
                    'peak_hour' => null,
                    'peak_hour_today' => null,
                    'hourly' => [],
                    'hourly_today' => [],
                    'status_counts_month' => ['novo' => 0, 'preparo' => 0, 'saiu' => 0, 'entregue' => 0],
                    'type_counts_month' => ['delivery' => 0, 'retirada' => 0, 'mesa' => 0],
                    'payment_monthly' => ['pix' => ['qty' => 0, 'total' => 0], 'credito' => ['qty' => 0, 'total' => 0], 'dinheiro' => ['qty' => 0, 'total' => 0], 'vale' => ['qty' => 0, 'total' => 0]],
                    'weekday_revenue' => [],
                ],
                'settings' => [],
            ];
        }
    }

    private function buildKpis(string $slug): array
    {
        $today = now()->startOfDay();
        $yesterday = now()->subDay()->startOfDay();
        $weekStart = now()->startOfWeek();

        $todayOrders = DB::table('orders')->where('restaurant_slug', $slug)->where('created_at', '>=', $today)->get();
        $yesterdayOrders = DB::table('orders')->where('restaurant_slug', $slug)->whereBetween('created_at', [$yesterday, $today])->get();
        $weekOrders = DB::table('orders')->where('restaurant_slug', $slug)->where('created_at', '>=', $weekStart)->get();

        $avgRating = (float) DB::table('reviews')->where('restaurant_slug', $slug)->avg('rating');

        return [
            'revenue_today' => (float) $todayOrders->sum('total'),
            'revenue_yesterday' => (float) $yesterdayOrders->sum('total'),
            'orders_today' => $todayOrders->count(),
            'orders_in_progress' => $todayOrders->whereIn('status', ['novo', 'preparo', 'saiu'])->count(),
            'avg_ticket' => $todayOrders->count() > 0 ? (float) ($todayOrders->sum('total') / $todayOrders->count()) : 0,
            'avg_rating' => $avgRating > 0 ? round($avgRating, 1) : 0,
            'reviews_month' => DB::table('reviews')->where('restaurant_slug', $slug)->where('created_at', '>=', now()->startOfMonth())->count(),
            'weekly_total' => (float) $weekOrders->sum('total'),
        ];
    }

    private function weeklyBars(string $slug): array
    {
        $start = now()->startOfWeek();
        $rows = DB::table('orders')
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $start)
            ->where('status', '!=', 'cancelado')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('day');

        $labels = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sab', 'Dom'];
        $today = now()->toDateString();
        $bars = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $bars[] = [
                'label' => $labels[$i],
                'date' => $day,
                'total' => (float) ($rows[$day]->total ?? 0),
                'is_today' => $day === $today,
            ];
        }

        return $bars;
    }

    private function topProducts(string $slug): array
    {
        return DB::table('products')->where('restaurant_slug', $slug)->orderByDesc('sold_count')->limit(4)->get(['id', 'name', 'emoji', 'sold_count', 'revenue_total'])
            ->map(fn (object $p): array => ['id' => $p->id, 'name' => $p->name, 'emoji' => $p->emoji ?: '🍽️', 'qty' => (int) $p->sold_count, 'revenue' => (float) $p->revenue_total])->all();
    }

    private function activities(string $slug): array
    {
        return DB::table('restaurant_activities')->where('restaurant_slug', $slug)->orderByDesc('created_at')->limit(8)->get(['message', 'color', 'created_at'])
            ->map(fn (object $a): array => ['message' => $a->message, 'color' => $a->color ?: 'var(--blue)', 'time' => Carbon::parse($a->created_at)->diffForHumans()])->all();
    }

    private function paymentDistribution(string $slug): array
    {
        $rows = DB::table('orders')->selectRaw('payment_method, SUM(total) as total')->where('restaurant_slug', $slug)->whereDate('created_at', today())->groupBy('payment_method')->get();
        $total = (float) $rows->sum('total');
        $value = fn (string $m): float => (float) ($rows->firstWhere('payment_method', $m)->total ?? 0);

        return [
            'pix' => $total > 0 ? (int) round(($value('pix') / $total) * 100) : 0,
            'credit' => $total > 0 ? (int) round(($value('credito') / $total) * 100) : 0,
            'cash' => $total > 0 ? (int) round(($value('dinheiro') / $total) * 100) : 0,
            'meal' => $total > 0 ? (int) round(($value('vale') / $total) * 100) : 0,
            'total' => $total,
        ];
    }

    private function kanbanData(string $slug): array
    {
        $orders = DB::table('orders as o')
            ->leftJoin('drivers as d', 'd.id', '=', 'o.assigned_driver_id')
            ->where('o.restaurant_slug', $slug)
            ->where('o.status', '!=', 'aguardando_pagamento')
            ->orderByDesc('o.created_at')
            ->limit(80)
            ->get([
                'o.id', 'o.order_number', 'o.customer_name', 'o.customer_phone', 'o.items', 'o.status',
                'o.total', 'o.order_type', 'o.table_label', 'o.created_at', 'o.assigned_driver_id',
                'o.cancel_reason', 'o.cancelled_at',
                'd.name as assigned_driver_name',
            ]);

        $map = ['novo' => [], 'preparo' => [], 'saiu' => [], 'entregue' => [], 'cancelado' => []];
        foreach ($orders as $order) {
            if (! in_array($order->status, ['novo', 'preparo', 'saiu', 'entregue', 'cancelado'], true)) {
                continue; // aguardando_pagamento ou qualquer outro status não vai para o kanban
            }
            $status = $order->status;
            $map[$status][] = [
                'id' => $order->id,
                'number' => $order->order_number ?: mb_substr((string) $order->id, 0, 6),
                'time' => Carbon::parse($order->created_at)->diffForHumans(),
                'items' => $this->orderItemsToText($order->items),
                'total' => (float) $order->total,
                'type' => $order->order_type ?: 'delivery',
                'table_label' => $order->table_label,
                'customer' => $order->customer_name,
                'customer_phone' => (string) ($order->customer_phone ?? ''),
                'assigned_driver_id' => $order->assigned_driver_id !== null ? (int) $order->assigned_driver_id : null,
                'assigned_driver_name' => $order->assigned_driver_name,
                'cancel_reason' => $order->cancel_reason,
                'cancelled_at' => $order->cancelled_at,
            ];
        }

        return $map;
    }

    private function orderTypeCounts(string $slug): array
    {
        $rows = DB::table('orders')
            ->selectRaw('order_type, COUNT(*) as qty')
            ->where('restaurant_slug', $slug)
            ->where('status', '!=', 'aguardando_pagamento')
            ->whereIn('status', ['novo', 'preparo', 'saiu', 'entregue', 'cancelado'])
            ->groupBy('order_type')
            ->get();

        return [
            'delivery' => (int) ($rows->firstWhere('order_type', 'delivery')->qty ?? 0),
            'retirada' => (int) ($rows->firstWhere('order_type', 'retirada')->qty ?? 0),
            'mesa' => (int) ($rows->firstWhere('order_type', 'mesa')->qty ?? 0),
        ];
    }

    private function menuCategories(string $slug): array
    {
        $rows = DB::table('products')->selectRaw('category, COUNT(*) as qty')->where('restaurant_slug', $slug)->groupBy('category')->orderBy('category')->get();
        $categories = $rows->map(fn (object $r): array => ['name' => $r->category ?: 'Sem categoria', 'qty' => (int) $r->qty])->values()->all();
        array_unshift($categories, ['name' => 'Todos', 'qty' => (int) $rows->sum('qty')]);

        return $categories;
    }

    private function products(string $slug): array
    {
        return DB::table('products')->where('restaurant_slug', $slug)->orderByDesc('updated_at')->limit(40)->get()
            ->map(fn (object $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'price' => (float) $p->price,
                'status' => $p->status,
                'emoji' => $p->emoji ?: '🍽️',
                'category' => $p->category,
                'manage_stock' => (bool) ($p->manage_stock ?? false),
                'stock_qty' => (int) ($p->stock_qty ?? 0),
                'fiscal_ncm' => (string) ($p->fiscal_ncm ?? ''),
                'fiscal_cfop' => (string) ($p->fiscal_cfop ?? ''),
                'fiscal_unidade' => (string) ($p->fiscal_unidade ?? 'UN'),
                'fiscal_icms_origem' => (string) ($p->fiscal_icms_origem ?? '0'),
                'fiscal_icms_cst' => (string) ($p->fiscal_icms_cst ?? '102'),
                'fiscal_class' => (string) ($p->fiscal_class ?? 'default_food'),
                'fiscal_confidence' => (float) ($p->fiscal_confidence ?? 0),
                'fiscal_source' => (string) ($p->fiscal_source ?? 'auto_keywords_v1'),
                'size_options' => $this->decodeOptionList($p->size_options ?? null),
                'extra_options' => $this->decodeOptionList($p->extra_options ?? null),
            ])->all();
    }

    private function decodeOptionList(?string $value): array
    {
        if (! is_string($value) || blank($value)) {
            return [];
        }

        $decoded = json_decode($value, true);
        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($row) => is_array($row) && filled($row['label'] ?? null))
            ->map(fn (array $row): array => [
                'label' => (string) ($row['label'] ?? ''),
                'price' => round((float) ($row['price'] ?? 0), 2),
            ])
            ->values()
            ->all();
    }

    private function coupons(string $slug): array
    {
        return DB::table('coupons')->where('restaurant_slug', $slug)->orderByDesc('created_at')->limit(20)->get()
            ->map(fn (object $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'type_label' => $c->type_label,
                'description' => $c->description,
                'uses' => (int) $c->uses_count,
                'revenue' => (float) $c->revenue_generated,
                'usage_limit' => $c->usage_limit,
                'expires_text' => (property_exists($c, 'expires_at') && filled($c->expires_at)) ? Carbon::parse((string) $c->expires_at)->format('d/m/Y') : ($c->expires_text ?: ''),
                'expires_at' => (property_exists($c, 'expires_at') && filled($c->expires_at)) ? Carbon::parse((string) $c->expires_at)->format('Y-m-d') : null,
                'per_customer_limit' => property_exists($c, 'per_customer_limit') ? (bool) ($c->per_customer_limit ?? false) : false,
                'color' => $c->color ?: 'orange',
                'active' => (bool) $c->is_active,
            ])->all();
    }

    private function customers(string $slug): array
    {
        return DB::table('customers')->where('restaurant_slug', $slug)->orderByDesc('total_spent')->limit(300)->get()
            ->map(fn (object $c): array => ['id' => $c->id, 'name' => $c->name, 'phone' => (string) ($c->telefone ?? ''), 'email' => (string) ($c->email ?? ''), 'orders' => (int) $c->orders_count, 'total_spent' => (float) $c->total_spent, 'points' => (int) $c->points, 'segment' => $c->segment, 'last_order' => $c->last_order_at ? Carbon::parse($c->last_order_at)->diffForHumans() : 'Sem pedidos'])->all();
    }

    private function customerStats(string $slug): array
    {
        $rows = DB::table('customers')->selectRaw('segment, COUNT(*) as qty')->where('restaurant_slug', $slug)->groupBy('segment')->get();

        return [
            'vip' => (int) ($rows->firstWhere('segment', 'vip')->qty ?? 0),
            'recorrentes' => (int) ($rows->firstWhere('segment', 'recorrente')->qty ?? 0),
            'inativos' => (int) ($rows->firstWhere('segment', 'inativo')->qty ?? 0),
        ];
    }

    private function drivers(string $slug): array
    {
        return DB::table('drivers')->where('restaurant_slug', $slug)->orderByDesc('is_online')->orderBy('name')->get()
            ->map(fn (object $d): array => ['id' => $d->id, 'name' => $d->name, 'phone' => $d->phone, 'email' => $d->email, 'vehicle' => $d->vehicle, 'is_online' => (bool) $d->is_online, 'is_busy' => (bool) $d->is_busy, 'trips_today' => (int) $d->trips_today, 'rating' => (float) $d->rating])->all();
    }

    private function activeRides(string $slug): array
    {
        if (! Schema::hasTable('delivery_runs')) {
            return [];
        }

        $runs = DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->leftJoin('drivers as drv', 'drv.id', '=', 'run.driver_id')
            ->where('run.restaurant_slug', $slug)
            ->whereIn('run.status', ['accepted', 'in_transit'])
            ->orderByDesc('run.updated_at')
            ->limit(8)
            ->get([
                'run.id',
                'run.order_number',
                'run.status',
                'run.customer_address',
                'run.customer_latitude',
                'run.customer_longitude',
                'run.tracking_token',
                'run.last_location_at',
                'drv.name as driver_name',
                'ord.status as order_status',
            ]);

        /** @var DeliveryTrackingService $tracking */
        $tracking = app(DeliveryTrackingService::class);
        /** @var MapboxService $mapbox */
        $mapbox = app(MapboxService::class);

        return $runs->map(function (object $run) use ($slug, $tracking, $mapbox): array {
            $latest = $tracking->latestLocation((string) $run->id);
            $distanceKm = null;
            $etaMinutes = null;

            if (
                $latest
                && $run->customer_latitude !== null
                && $run->customer_longitude !== null
            ) {
                $distanceKm = $tracking->distanceKm(
                    (float) $latest->latitude,
                    (float) $latest->longitude,
                    (float) $run->customer_latitude,
                    (float) $run->customer_longitude,
                );

                $etaMinutes = $mapbox->estimateEtaMinutes(
                    (float) $latest->latitude,
                    (float) $latest->longitude,
                    (float) $run->customer_latitude,
                    (float) $run->customer_longitude,
                );
            }

            return [
                'run_id' => (string) $run->id,
                'order_number' => (int) ($run->order_number ?? 0),
                'order_status' => (string) ($run->order_status ?? 'saiu'),
                'run_status' => (string) ($run->status ?? 'in_transit'),
                'driver_name' => (string) ($run->driver_name ?? 'Motoboy'),
                'customer_address' => (string) ($run->customer_address ?? ''),
                'distance_km' => $distanceKm,
                'eta_minutes' => $etaMinutes,
                'tracking_url' => filled($run->tracking_token)
                    ? $tracking->trackingUrl($slug, (int) ($run->order_number ?? 0), (string) $run->tracking_token)
                    : null,
                'latest_location' => $latest ? [
                    'latitude' => (float) $latest->latitude,
                    'longitude' => (float) $latest->longitude,
                    'recorded_at' => (string) $latest->recorded_at,
                ] : null,
                'last_location_at' => (string) ($run->last_location_at ?? ''),
            ];
        })->values()->all();
    }

    private function reviews(string $slug): array
    {
        return DB::table('reviews')->where('restaurant_slug', $slug)->orderByDesc('created_at')->limit(20)->get()
            ->map(fn (object $r): array => ['id' => $r->id, 'name' => $r->customer_name, 'rating' => (int) $r->rating, 'comment' => $r->comment, 'time' => Carbon::parse($r->created_at)->diffForHumans(), 'urgent' => (bool) $r->needs_attention, 'reply' => $r->reply_text, 'replied_at' => $r->replied_at ? Carbon::parse($r->replied_at)->diffForHumans() : null])->all();
    }

    private function reviewSummary(string $slug): array
    {
        $reviews = DB::table('reviews')->where('restaurant_slug', $slug)->get();
        $count = $reviews->count();
        $dist = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $qty = $reviews->where('rating', $star)->count();
            $dist[(string) $star] = $count > 0 ? (int) round(($qty / $count) * 100) : 0;
        }

        return [
            'average' => $count > 0 ? round((float) $reviews->avg('rating'), 1) : 0,
            'count' => $count,
            'dist' => $dist,
            'food' => $count > 0 ? round((float) $reviews->avg('food_score'), 1) : 0,
            'delivery' => $count > 0 ? round((float) $reviews->avg('delivery_score'), 1) : 0,
            'packaging' => $count > 0 ? round((float) $reviews->avg('packaging_score'), 1) : 0,
            'service' => $count > 0 ? round((float) $reviews->avg('service_score'), 1) : 0,
        ];
    }

    private function reportData(string $slug): array
    {
        $start = now()->startOfMonth();
        $orders = DB::table('orders')->where('restaurant_slug', $slug)->where('created_at', '>=', $start)->get();
        $revenue = (float) $orders->sum('total');
        $ordersCount = $orders->count();

        $customersMonth = DB::table('customers')->where('restaurant_slug', $slug)->where('updated_at', '>=', $start)->count();

        $dailyStart = now()->subDays(29)->startOfDay();
        $dailyRows = DB::table('orders')
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $dailyStart)
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at) asc')
            ->get()
            ->keyBy('day');

        $salesDaily = [];
        $salesDailyDates = [];
        for ($i = 0; $i < 30; $i++) {
            $dayDate = $dailyStart->copy()->addDays($i);
            $day = $dayDate->toDateString();
            $salesDaily[] = (float) ($dailyRows[$day]->total ?? 0);
            $salesDailyDates[] = $dayDate->format('d/m');
        }

        $salesDailyAvg = count($salesDaily) > 0 ? (float) (array_sum($salesDaily) / count($salesDaily)) : 0;

        $hourlyRows = DB::table('orders')
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as qty')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', now()->subDays(30)->startOfDay())
            ->groupByRaw('HOUR(created_at)')
            ->get()
            ->keyBy('hour');

        $hours = $hourlyRows->keys()->map(fn ($hour): int => (int) $hour)->sort()->values()->all();
        if (empty($hours)) {
            $hours = range(0, 23);
        }

        $hourly = [];
        foreach ($hours as $hour) {
            $hourly[] = ['hour' => $hour, 'qty' => (int) ($hourlyRows[$hour]->qty ?? 0)];
        }

        $hourlyTodayRows = DB::table('orders')
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as qty')
            ->where('restaurant_slug', $slug)
            ->whereDate('created_at', today())
            ->groupByRaw('HOUR(created_at)')
            ->get()
            ->keyBy('hour');

        $hourlyToday = [];
        foreach (range(0, 23) as $hour) {
            $hourlyToday[] = ['hour' => $hour, 'qty' => (int) ($hourlyTodayRows[$hour]->qty ?? 0)];
        }

        $peak = collect($hourly)
            ->filter(fn (array $row): bool => (int) ($row['qty'] ?? 0) > 0)
            ->sortByDesc('qty')
            ->first();

        $peakToday = collect($hourlyToday)
            ->filter(fn (array $row): bool => (int) ($row['qty'] ?? 0) > 0)
            ->sortByDesc('qty')
            ->first();

        $statusRows = DB::table('orders')
            ->selectRaw('status, COUNT(*) as qty')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $start)
            ->groupBy('status')
            ->get();

        $typeRows = DB::table('orders')
            ->selectRaw('order_type, COUNT(*) as qty')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $start)
            ->groupBy('order_type')
            ->get();

        $paymentRows = DB::table('orders')
            ->selectRaw('payment_method, COUNT(*) as qty, SUM(total) as total')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $start)
            ->groupBy('payment_method')
            ->get();

        $weekdayRows = DB::table('orders')
            ->selectRaw('DAYOFWEEK(created_at) as dow, SUM(total) as total')
            ->where('restaurant_slug', $slug)
            ->where('created_at', '>=', $dailyStart)
            ->groupByRaw('DAYOFWEEK(created_at)')
            ->get()
            ->keyBy('dow');

        $weekdayMap = [2 => 'Seg', 3 => 'Ter', 4 => 'Qua', 5 => 'Qui', 6 => 'Sex', 7 => 'Sab', 1 => 'Dom'];
        $weekdayRevenue = [];
        foreach ($weekdayMap as $dow => $label) {
            $weekdayRevenue[] = [
                'label' => $label,
                'total' => (float) ($weekdayRows[$dow]->total ?? 0),
            ];
        }

        $statusCounts = [
            'novo' => (int) ($statusRows->firstWhere('status', 'novo')->qty ?? 0),
            'preparo' => (int) ($statusRows->firstWhere('status', 'preparo')->qty ?? 0),
            'saiu' => (int) ($statusRows->firstWhere('status', 'saiu')->qty ?? 0),
            'entregue' => (int) ($statusRows->firstWhere('status', 'entregue')->qty ?? 0),
        ];

        $typeCounts = [
            'delivery' => (int) ($typeRows->firstWhere('order_type', 'delivery')->qty ?? 0),
            'retirada' => (int) ($typeRows->firstWhere('order_type', 'retirada')->qty ?? 0),
            'mesa' => (int) ($typeRows->firstWhere('order_type', 'mesa')->qty ?? 0),
        ];

        $paymentMonthly = [
            'pix' => [
                'qty' => (int) ($paymentRows->firstWhere('payment_method', 'pix')->qty ?? 0),
                'total' => (float) ($paymentRows->firstWhere('payment_method', 'pix')->total ?? 0),
            ],
            'credito' => [
                'qty' => (int) ($paymentRows->firstWhere('payment_method', 'credito')->qty ?? 0),
                'total' => (float) ($paymentRows->firstWhere('payment_method', 'credito')->total ?? 0),
            ],
            'dinheiro' => [
                'qty' => (int) ($paymentRows->firstWhere('payment_method', 'dinheiro')->qty ?? 0),
                'total' => (float) ($paymentRows->firstWhere('payment_method', 'dinheiro')->total ?? 0),
            ],
            'vale' => [
                'qty' => (int) ($paymentRows->firstWhere('payment_method', 'vale')->qty ?? 0),
                'total' => (float) ($paymentRows->firstWhere('payment_method', 'vale')->total ?? 0),
            ],
        ];

        return [
            'revenue_month' => $revenue,
            'orders_month' => $ordersCount,
            'customers_month' => $customersMonth,
            'ticket_month' => $ordersCount > 0 ? round($revenue / $ordersCount, 2) : 0,
            'sales_daily' => $salesDaily,
            'sales_daily_dates' => $salesDailyDates,
            'sales_daily_avg' => $salesDailyAvg,
            'hourly' => $hourly,
            'hourly_today' => $hourlyToday,
            'peak_hour' => $peak['hour'] ?? null,
            'peak_hour_today' => $peakToday['hour'] ?? null,
            'status_counts_month' => $statusCounts,
            'type_counts_month' => $typeCounts,
            'payment_monthly' => $paymentMonthly,
            'weekday_revenue' => $weekdayRevenue,
        ];
    }

    private function settings(string $slug): array
    {
        $defaults = $this->defaultSettings();
        $row = DB::table('restaurants')->where('slug', $slug)->first();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();

        if (! $row) {
            $restaurantUser = DB::table('users')
                ->where('restaurant_slug', $slug)
                ->orderByRaw("case when role = 'restaurant_owner' then 0 else 1 end")
                ->first();

            $fallbackName = $restaurantUser?->restaurant_name
                ?? $restaurantUser?->name
                ?? Str::headline(str_replace('-', ' ', $slug));

            return array_merge([
                'name' => $fallbackName,
                'category' => 'Pizza',
                'description' => '',
                'person_type' => 'cnpj',
                'cnpj' => '',
                'cpf' => '',
                'phone' => '',
                'address' => '',
                'instagram' => '',
                'url' => "deliveryos.com/{$slug}",
                'is_public' => true,
                'accepting_orders' => true,
                'fiscal' => $defaults['fiscal'],
            ], $defaults);
        }

        $payments = $this->decodeSettingsJson($advanced?->payments, $defaults['payments']);
        $payments['integrations'] = $this->paymentIntegrationStatus($slug);

        $deliverySettings = $this->decodeSettingsJson($advanced?->delivery, $defaults['delivery']);
        $deliverySettings['driver_app_download_url'] = route('driver.download', ['slug' => $slug]);

        return array_merge([
            'name' => $row->name,
            'category' => $row->category,
            'description' => $row->description,
            'person_type' => (string) ($row->person_type ?? 'cnpj'),
            'cnpj' => $row->cnpj,
            'cpf' => (string) ($row->cpf ?? ''),
            'phone' => $row->phone,
            'address' => $row->address,
            'instagram' => $row->instagram,
            'url' => $row->public_url,
            'is_public' => (bool) $row->is_public,
            'accepting_orders' => (bool) $row->accepting_orders,
                'fiscal' => [
                    'cnpj' => (string) ($row->cnpj ?? ''),
                    'razao_social' => (string) ($row->razao_social ?? ''),
                    'nome_fantasia' => (string) ($row->nome_fantasia ?? ''),
                    'email' => (string) ($row->email ?? ''),
                    'inscricao_estadual' => (string) ($row->inscricao_estadual ?? ''),
                    'inscricao_municipal' => (string) ($row->inscricao_municipal ?? ''),
                    'regime_tributario' => (int) ($row->regime_tributario ?? 1),
                    'fiscal_logradouro' => (string) ($row->fiscal_logradouro ?? ''),
                    'fiscal_numero' => (string) ($row->fiscal_numero ?? ''),
                    'fiscal_complemento' => (string) ($row->fiscal_complemento ?? ''),
                    'fiscal_bairro' => (string) ($row->fiscal_bairro ?? ''),
                    'fiscal_municipio' => (string) ($row->fiscal_municipio ?? ''),
                    'fiscal_uf' => (string) ($row->fiscal_uf ?? ''),
                    'fiscal_cep' => (string) ($row->fiscal_cep ?? ''),
                    'csc' => (string) ($row->csc ?? ''),
                    'csc_id_homologacao' => (string) ($row->csc_id_homologacao ?? ''),
                    'certificado_a1_path' => (string) ($row->certificado_a1_path ?? ''),
                    'certificado_a1_password_set' => ! blank((string) ($row->certificado_a1_password ?? '')),
                    'focus_empresa_id' => (int) ($row->focus_empresa_id ?? 0),
                    'focus_sync_status' => (string) ($row->focus_sync_status ?? 'nao_sincronizado'),
                    'focus_sync_message' => (string) ($row->focus_sync_message ?? ''),
                    'focus_last_synced_at' => (string) ($row->focus_last_synced_at ?? ''),
                ],
            ], [
            'hours' => $this->decodeSettingsJson($advanced?->hours, $defaults['hours']),
            'delivery' => $deliverySettings,
            'payments' => $payments,
            'notifications' => $this->decodeSettingsJson($advanced?->notifications, $defaults['notifications']),
            'appearance' => $this->decodeSettingsJson($advanced?->appearance, $defaults['appearance']),
            'security' => $this->decodeSettingsJson($advanced?->security, $defaults['security']),
        ]);
    }

    private function defaultSettings(): array
    {
        return [
            'hours' => [
                'mon' => ['enabled' => true, 'open' => '11:00', 'close' => '23:00'],
                'tue' => ['enabled' => true, 'open' => '11:00', 'close' => '23:00'],
                'wed' => ['enabled' => true, 'open' => '11:00', 'close' => '23:00'],
                'thu' => ['enabled' => true, 'open' => '11:00', 'close' => '23:00'],
                'fri' => ['enabled' => true, 'open' => '11:00', 'close' => '23:59'],
                'sat' => ['enabled' => true, 'open' => '11:00', 'close' => '23:59'],
                'sun' => ['enabled' => true, 'open' => '11:00', 'close' => '22:00'],
            ],
            'delivery' => [
                'radius_km' => 8,
                'fee' => 6,
                'free_over' => 80,
                'min_order' => 25,
                'avg_time_min' => 45,
                'allow_pickup' => true,
                'allow_dinein' => false,
                'driver_app_download_url' => '',
            ],
            'payments' => [
                'pix_enabled' => true,
                'card_enabled' => true,
                'cash_enabled' => true,
                'meal_enabled' => false,
                'pix_key' => '',
                'integrations' => [
                    'mercadopago' => [
                        'provider' => 'mercadopago',
                        'status' => 'disconnected',
                        'connected' => false,
                        'account_id' => null,
                        'account_email' => null,
                        'last_error' => null,
                        'connected_at' => null,
                        'updated_at' => null,
                    ],
                    'stripe' => [
                        'provider' => 'stripe',
                        'status' => 'disconnected',
                        'connected' => false,
                        'account_id' => null,
                        'account_email' => null,
                        'last_error' => null,
                        'connected_at' => null,
                        'updated_at' => null,
                    ],
                ],
            ],
            'notifications' => [
                'sound' => true,
                'whatsapp' => false,
                'email' => true,
            ],
            'appearance' => [
                'primary_color' => '#FF5500',
                'secondary_color' => '#FFE500',
                'theme' => 'moderno',
                'banner_url' => '',
            ],
            'security' => [
                'critical_confirm' => true,
                'session_auto_expire' => true,
                'session_minutes' => 120,
                'customer_auth_mode' => 'optional',
                'allow_password_reset' => true,
            ],
            'fiscal' => [
                'cnpj' => '',
                'razao_social' => '',
                'nome_fantasia' => '',
                'email' => '',
                'inscricao_estadual' => '',
                'inscricao_municipal' => '',
                'regime_tributario' => 1,
                'fiscal_logradouro' => '',
                'fiscal_numero' => '',
                'fiscal_complemento' => '',
                'fiscal_bairro' => '',
                'fiscal_municipio' => '',
                'fiscal_uf' => '',
                'fiscal_cep' => '',
                'csc' => '',
                'csc_id_homologacao' => '',
                'certificado_a1_path' => '',
                'certificado_a1_password_set' => false,
                'focus_empresa_id' => 0,
                'focus_sync_status' => 'nao_sincronizado',
                'focus_sync_message' => '',
                'focus_last_synced_at' => '',
            ],
        ];
    }

    private function decodeSettingsJson(?string $value, array $fallback): array
    {
        if (! is_string($value) || blank($value)) {
            return $fallback;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? array_replace_recursive($fallback, $decoded) : $fallback;
    }

    private function orderItemsToText(mixed $items): string
    {
        if (! is_string($items) || blank($items)) {
            return 'Sem itens';
        }

        $decoded = json_decode($items, true);
        if (! is_array($decoded)) {
            return 'Sem itens';
        }

        if (isset($decoded['lines']) && is_array($decoded['lines'])) {
            $decoded = $decoded['lines'];
        }

        $lines = collect($decoded)->map(function ($item): ?string {
            if (! is_array($item)) {
                return null;
            }

            return ((int) ($item['qty'] ?? 1)).'x '.((string) ($item['name'] ?? 'Item'));
        })->filter()->take(3)->values();

        return $lines->isNotEmpty() ? $lines->implode(' | ') : 'Sem itens';
    }

    private function addActivity(string $slug, string $message, string $color): void
    {
        DB::table('restaurant_activities')->insert([
            'restaurant_slug' => $slug,
            'message' => $message,
            'color' => $color,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sendTransactionalOrderWhatsappUpdate(string $slug, object $orderRow, string $status, string $orderNumber): void
    {
        if (! in_array($status, ['preparo', 'saiu', 'entregue', 'cancelado'], true)) {
            return;
        }

        $rawPhone = $this->normalizeWhatsappPhone((string) ($orderRow->customer_phone ?? ''));
        if (blank($rawPhone)) {
            return;
        }

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $notifications = $this->decodeSettingsJson($advanced?->notifications, $defaults['notifications']);
        if (! (bool) ($notifications['whatsapp'] ?? false)) {
            return;
        }

        $alreadyNotified = DB::table('order_whatsapp_notifications')
            ->where('restaurant_slug', $slug)
            ->where('order_id', (string) $orderRow->id)
            ->where('order_status', $status)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $maxPerHour = max(10, (int) config('services.evolution_whatsapp.max_messages_per_hour', 120));
        $sentLastHour = DB::table('order_whatsapp_notifications')
            ->where('restaurant_slug', $slug)
            ->where('sent', true)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($sentLastHour >= $maxPerHour) {
            DB::table('order_whatsapp_notifications')->insert([
                'restaurant_slug' => $slug,
                'order_id' => (string) $orderRow->id,
                'order_status' => $status,
                'phone' => $rawPhone,
                'provider' => 'evolution',
                'sent' => false,
                'failure_reason' => 'hourly_limit_reached',
                'payload' => null,
                'provider_response' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->addActivity($slug, 'WhatsApp bloqueado temporariamente por limite anti-spam.', 'var(--red)');

            return;
        }

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name']);
        $restaurantName = (string) ($restaurant->name ?? 'Restaurante');

        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);
        $trackingUrl = null;
        if ($status === 'saiu' && (string) ($orderRow->order_type ?? 'delivery') === 'delivery' && Schema::hasTable('delivery_runs')) {
            $run = DB::table('delivery_runs')
                ->where('restaurant_slug', $slug)
                ->where('order_id', (string) $orderRow->id)
                ->first(['tracking_token', 'order_number']);

            if ($run && filled($run->tracking_token)) {
                $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
                    $slug,
                    (int) ($run->order_number ?: (int) $orderNumber),
                    (string) $run->tracking_token
                );
            }
        }

        $result = $whats->sendOrderStatusUpdate(
            $restaurantName,
            $orderNumber,
            $status,
            $rawPhone,
            $instance,
            $trackingUrl,
            $status === 'cancelado' ? (string) ($orderRow->cancel_reason ?? '') : null
        );

        DB::table('order_whatsapp_notifications')->insert([
            'restaurant_slug' => $slug,
            'order_id' => (string) $orderRow->id,
            'order_status' => $status,
            'phone' => $rawPhone,
            'provider' => 'evolution',
            'sent' => (bool) ($result['sent'] ?? false),
            'failure_reason' => $result['reason'] ?? null,
            'payload' => isset($result['payload']) ? json_encode($result['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'provider_response' => isset($result['response']) ? json_encode($result['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! (bool) ($result['sent'] ?? false)) {
            Log::warning('Falha ao enviar WhatsApp transacional via Evolution.', [
                'restaurant_slug' => $slug,
                'order_id' => (string) $orderRow->id,
                'status' => $status,
                'reason' => $result['reason'] ?? 'unknown',
            ]);

            return;
        }

        $this->addActivity($slug, "WhatsApp enviado para pedido #{$orderNumber} ({$status})", 'var(--green)');
    }

    private function sendOrderReviewWhatsappRequest(string $slug, object $orderRow, string $orderNumber): void
    {
        $rawPhone = $this->normalizeWhatsappPhone((string) ($orderRow->customer_phone ?? ''));
        if (blank($rawPhone)) {
            return;
        }

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $notifications = $this->decodeSettingsJson($advanced?->notifications, $defaults['notifications']);
        if (! (bool) ($notifications['whatsapp'] ?? false)) {
            return;
        }

        $alreadyRequested = DB::table('order_whatsapp_notifications')
            ->where('restaurant_slug', $slug)
            ->where('order_id', (string) $orderRow->id)
            ->where('order_status', 'review_request')
            ->exists();

        if ($alreadyRequested) {
            return;
        }

        $maxPerHour = max(10, (int) config('services.evolution_whatsapp.max_messages_per_hour', 120));
        $sentLastHour = DB::table('order_whatsapp_notifications')
            ->where('restaurant_slug', $slug)
            ->where('sent', true)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($sentLastHour >= $maxPerHour) {
            DB::table('order_whatsapp_notifications')->insert([
                'restaurant_slug' => $slug,
                'order_id' => (string) $orderRow->id,
                'order_status' => 'review_request',
                'phone' => $rawPhone,
                'provider' => 'evolution',
                'sent' => false,
                'failure_reason' => 'hourly_limit_reached',
                'payload' => null,
                'provider_response' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name']);
        $restaurantName = (string) ($restaurant->name ?? 'Restaurante');

        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);
        $result = $whats->sendReviewRequest($restaurantName, $orderNumber, $rawPhone, $instance);

        DB::table('order_whatsapp_notifications')->insert([
            'restaurant_slug' => $slug,
            'order_id' => (string) $orderRow->id,
            'order_status' => 'review_request',
            'phone' => $rawPhone,
            'provider' => 'evolution',
            'sent' => (bool) ($result['sent'] ?? false),
            'failure_reason' => $result['reason'] ?? null,
            'payload' => isset($result['payload']) ? json_encode($result['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'provider_response' => isset($result['response']) ? json_encode($result['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! (bool) ($result['sent'] ?? false)) {
            return;
        }

        $existingFlow = DB::table('order_whatsapp_review_flows')
            ->where('order_id', (string) $orderRow->id)
            ->where('phone', $rawPhone)
            ->first(['id']);

        $flowPayload = [
            'restaurant_slug' => $slug,
            'order_number' => (int) $orderNumber,
            'instance_name' => $instance,
            'customer_name' => (string) ($orderRow->customer_name ?? 'Cliente'),
            'status' => 'awaiting_rating',
            'rating' => null,
            'comment' => null,
            'review_id' => null,
            'requested_at' => now(),
            'rated_at' => null,
            'completed_at' => null,
            'expires_at' => now()->addDay(),
            'updated_at' => now(),
        ];

        if ($existingFlow) {
            DB::table('order_whatsapp_review_flows')
                ->where('id', $existingFlow->id)
                ->update($flowPayload);
        } else {
            DB::table('order_whatsapp_review_flows')->insert(array_merge($flowPayload, [
                'order_id' => (string) $orderRow->id,
                'phone' => $rawPhone,
                'created_at' => now(),
            ]));
        }

        $this->addActivity($slug, "Solicitacao de avaliacao enviada para pedido #{$orderNumber}", 'var(--blue)');
    }

    private function normalizeWhatsappPhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        if (blank($digits)) {
            return '';
        }

        if (Str::startsWith($digits, '55')) {
            $digits = (string) substr($digits, 2);
        }

        if (strlen($digits) === 10) {
            $digits = substr($digits, 0, 2).'9'.substr($digits, 2);
        }

        if (strlen($digits) < 10 || strlen($digits) > 11) {
            return '';
        }

        return $digits;
    }

    private function segmentForCustomer(int $ordersCount, Carbon $lastOrderAt): string
    {
        if ($ordersCount >= 20) {
            return 'vip';
        }

        if ($lastOrderAt->diffInDays(now()) > 30) {
            return 'inativo';
        }

        return $ordersCount > 1 ? 'recorrente' : 'novo';
    }

    private function authorizeRestaurant(Request $request, string $slug): void
    {
        abort_unless($request->user()?->restaurant_slug === $slug, 403);

        $this->ensureRestaurantRecord($request, $slug);
    }

    private function ensureRestaurantRecord(Request $request, string $slug): void
    {
        $user = $request->user();
        if (! $user) {
            return;
        }

        $name = $user->restaurant_name ?: $user->name ?: Str::headline(str_replace('-', ' ', $slug));

        $existing = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $existing) {
            DB::table('restaurants')->insert([
                'slug' => $slug,
                'owner_user_id' => $user->id,
                'name' => $name,
                'category' => 'Pizza',
                'description' => '',
                'public_url' => 'deliveryos.com/'.$slug,
                'is_public' => true,
                'accepting_orders' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        if (blank($existing->name)) {
            DB::table('restaurants')->where('slug', $slug)->update([
                'name' => $name,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @return array{regime_tributario:int,fiscal_uf:string,destino_uf:null}
     */
    private function fiscalRestaurantContext(string $slug): array
    {
        $row = DB::table('restaurants')
            ->where('slug', $slug)
            ->first(['regime_tributario', 'fiscal_uf']);

        return [
            'regime_tributario' => (int) ($row->regime_tributario ?? 1),
            'fiscal_uf' => Str::upper((string) ($row->fiscal_uf ?? '')),
            'destino_uf' => null,
        ];
    }

    /**
     * @return array{mercadopago:array<string,mixed>,stripe:array<string,mixed>}
     */
    private function paymentIntegrationStatus(string $slug): array
    {
        if (! Schema::hasTable('restaurant_payment_accounts')) {
            return [
                'mercadopago' => [
                    'provider' => 'mercadopago',
                    'status' => 'disconnected',
                    'connected' => false,
                    'account_id' => null,
                    'account_email' => null,
                    'last_error' => null,
                    'connected_at' => null,
                    'updated_at' => null,
                ],
                'stripe' => [
                    'provider' => 'stripe',
                    'status' => 'disconnected',
                    'connected' => false,
                    'account_id' => null,
                    'account_email' => null,
                    'last_error' => null,
                    'connected_at' => null,
                    'updated_at' => null,
                ],
            ];
        }

        return app(PaymentConnectionService::class)->statuses($slug);
    }

    private function normalizePaymentProvider(string $provider): string
    {
        $value = Str::lower(trim($provider));
        if (in_array($value, ['mp', 'mercadopago', 'mercado_pago'], true)) {
            return 'mercadopago';
        }
        if ($value === 'stripe') {
            return 'stripe';
        }

        throw new \InvalidArgumentException('Gateway de pagamento invalido.');
    }

    private function emptyKpis(): array
    {
        return [
            'revenue_today' => 0,
            'revenue_yesterday' => 0,
            'orders_today' => 0,
            'orders_in_progress' => 0,
            'avg_ticket' => 0,
            'avg_rating' => 0,
            'reviews_month' => 0,
            'weekly_total' => 0,
        ];
    }
}
