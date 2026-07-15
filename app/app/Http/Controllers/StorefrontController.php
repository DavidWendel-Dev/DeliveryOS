<?php

namespace App\Http\Controllers;

use App\Services\DeliveryTrackingService;
use App\Services\EvolutionWhatsAppService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();

        if (! $restaurant || ! (bool) $restaurant->is_public) {
            abort(404);
        }

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $hours = $this->decodeJson($advanced?->hours, $defaults['hours']);
        $delivery = $this->decodeJson($advanced?->delivery, $defaults['delivery']);
        $payments = $this->decodeJson($advanced?->payments, $defaults['payments']);
        $security = $this->decodeJson($advanced?->security, $defaults['security']);

        $availability = $this->availability($hours, (bool) $restaurant->accepting_orders);

        $products = DB::table('products')
            ->where('restaurant_slug', $slug)
            ->whereIn('status', ['active', 'promo'])
            ->orderByRaw("case when status = 'promo' then 0 else 1 end")
            ->orderByDesc('sold_count')
            ->orderBy('name')
            ->get();

        $categoryMap = [];
        $allProducts = [];

        foreach ($products as $product) {
            $normalizedCategory = trim((string) ($product->category ?: 'Geral'));
            $categoryKey = Str::slug($normalizedCategory);
            if (blank($categoryKey)) {
                $categoryKey = 'geral';
            }

            if (! isset($categoryMap[$categoryKey])) {
                $categoryMap[$categoryKey] = [
                    'id' => $categoryKey,
                    'name' => $normalizedCategory,
                    'icon' => $this->categoryIcon($normalizedCategory),
                    'products' => [],
                ];
            }

            $isPromo = $product->status === 'promo';
            $price = round((float) $product->price, 2);

            $mapped = [
                'id' => (int) $product->id,
                'name' => $product->name,
                'description' => $product->description ?: 'Sem descricao.',
                'emoji' => $product->emoji ?: '🍽️',
                'price' => $price,
                'old_price' => $isPromo ? round($price * 1.12, 2) : null,
                'status' => $product->status,
                'sold_count' => (int) $product->sold_count,
                'manage_stock' => (bool) ($product->manage_stock ?? false),
                'stock_qty' => (int) ($product->stock_qty ?? 0),
                'size_options' => $this->decodeProductOptions($product->size_options ?? null),
                'extra_options' => $this->decodeProductOptions($product->extra_options ?? null),
                'badges' => $this->productBadges($product->status, (int) $product->sold_count, Carbon::parse($product->created_at)),
            ];

            $categoryMap[$categoryKey]['products'][] = $mapped;
            $allProducts[] = $mapped;
        }

        $featured = collect($allProducts)
            ->sortByDesc(fn (array $p) => in_array('promo', $p['badges'], true) ? 2 : 0)
            ->sortByDesc('sold_count')
            ->take(4)
            ->values()
            ->all();

        $couponRows = DB::table('coupons')
            ->where('restaurant_slug', $slug)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();

        $coupons = $couponRows->map(function ($couponRow): array {
            $kind = $this->couponKind($couponRow->type_label, $couponRow->description);
            $percent = $this->extractCouponPercent($couponRow->type_label, $couponRow->description);

            return [
                'code' => Str::upper($couponRow->code),
                'title' => $couponRow->type_label ?: 'Desconto especial',
                'description' => $couponRow->description ?: 'Use o cupom na hora de fechar o pedido',
                'discount_percent' => $kind === 'free_shipping' ? 0 : $percent,
                'kind' => $kind,
            ];
        })->values()->all();

        $highlightCoupon = $coupons[0] ?? null;

        $reviewsCount = (int) DB::table('reviews')->where('restaurant_slug', $slug)->count();
        $reviewsAvg = round((float) DB::table('reviews')->where('restaurant_slug', $slug)->avg('rating'), 1);

        // Injeta a mesa quando o cliente acessou via QR Code (/loja/{slug}/mesa/{qrToken}).
        // O showTable() grava a mesa em request->attributes antes de delegar para show().
        $dineinTable = $request->attributes->get('__dinein_table');
        $tablePayload = null;
        if ($dineinTable) {
            $tablePayload = [
                'id' => (int) $dineinTable->id,
                'label' => (string) $dineinTable->label,
                'qr_token' => (string) $dineinTable->qr_token,
                'call_waiter_url' => route('storefront.table.call-waiter', ['slug' => $slug, 'qrToken' => $dineinTable->qr_token]),
            ];
        }

        return view('loja-cliente', [
            'storefront' => [
                'slug' => $slug,
                'restaurant' => [
                    'name' => $restaurant->name,
                    'category' => $restaurant->category,
                    'description' => $restaurant->description ?: '',
                    'accepting_orders' => (bool) $restaurant->accepting_orders,
                    'is_public' => (bool) $restaurant->is_public,
                    'rating' => $reviewsAvg,
                    'reviews_count' => $reviewsCount,
                ],
                'availability' => $availability,
                'delivery' => [
                    'fee' => (float) ($delivery['fee'] ?? 0),
                    'free_over' => (float) ($delivery['free_over'] ?? 0),
                    'avg_time_min' => (int) ($delivery['avg_time_min'] ?? 45),
                    'radius_km' => (float) ($delivery['radius_km'] ?? 8),
                    'allow_pickup' => (bool) ($delivery['allow_pickup'] ?? true),
                    'allow_dinein' => (bool) ($delivery['allow_dinein'] ?? false),
                    'min_order' => (float) ($delivery['min_order'] ?? 25),
                ],
                'payments' => [
                    'pix_enabled' => (bool) ($payments['pix_enabled'] ?? true),
                    'card_enabled' => (bool) ($payments['card_enabled'] ?? true),
                    'cash_enabled' => (bool) ($payments['cash_enabled'] ?? true),
                    'meal_enabled' => (bool) ($payments['meal_enabled'] ?? false),
                ],
                'security' => [
                    'customer_auth_mode' => $security['customer_auth_mode'] ?? 'optional',
                    'allow_password_reset' => (bool) ($security['allow_password_reset'] ?? true),
                ],
                'current_customer' => $this->currentCustomer($request, $slug),
                'coupon' => $highlightCoupon,
                'coupons' => $coupons,
                'featured' => $featured,
                'categories' => array_values($categoryMap),
                'table' => $tablePayload,
            ],
        ]);
    }

    /**
     * Cardápio no modo consumo local (dine-in), acessado via QR Code da mesa.
     * URL: /loja/{slug}/mesa/{qrToken}
     * Reaproveita a view loja-cliente injetando table = { id, label } no storefront.
     */
    public function showTable(Request $request, string $slug, string $qrToken): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            abort(404);
        }

        $table = DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->where('qr_token', $qrToken)
            ->first();
        if (! $table || ! (bool) $table->is_active) {
            abort(404, 'Mesa nao encontrada ou desativada.');
        }

        // Reusa toda a lógica de show() mas com flag de mesa injetada.
        $request->attributes->set('__dinein_table', $table);
        return $this->show($request, $slug);
    }

    /**
     * Cliente da mesa toca "Chamar garçom" → grava um chamado pendente
     * que aparece no painel admin com alerta sonoro.
     */
    public function callWaiter(Request $request, string $slug, string $qrToken): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $table = DB::table('restaurant_tables')
            ->where('restaurant_slug', $slug)
            ->where('qr_token', $qrToken)
            ->first();
        if (! $table || ! (bool) $table->is_active) {
            return response()->json(['message' => 'Mesa nao encontrada.'], 404);
        }

        $reason = $request->input('reason', 'generico');
        $allowedReasons = ['generico', 'pedido', 'conta', 'agua', 'ajuda'];
        if (! in_array($reason, $allowedReasons, true)) {
            $reason = 'generico';
        }

        // Evita spam: se já existe chamado pendente da MESMA mesa criado há menos de 30s, retorna o mesmo.
        $existing = DB::table('table_waiter_calls')
            ->where('restaurant_slug', $slug)
            ->where('table_id', $table->id)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subSeconds(30))
            ->first();
        if ($existing) {
            return response()->json(['ok' => true, 'call_id' => (int) $existing->id, 'deduped' => true]);
        }

        $id = DB::table('table_waiter_calls')->insertGetId([
            'restaurant_slug' => $slug,
            'table_id' => (int) $table->id,
            'table_label' => (string) $table->label,
            'reason' => $reason,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'call_id' => $id]);
    }

    public function registerCustomer(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        $phoneDigits = $this->normalizeWhatsapp((string) $validated['whatsapp']);
        if (strlen($phoneDigits) < 10) {
            return response()->json(['message' => 'WhatsApp invalido.'], 422);
        }

        $existing = DB::table('users')
            ->where('role', 'customer')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Este WhatsApp ja esta cadastrado nesta loja.'], 422);
        }

        $email = $this->customerEmail($slug, $phoneDigits);
        $userId = DB::table('users')->insertGetId([
            'name' => $validated['name'],
            'restaurant_name' => null,
            'restaurant_slug' => $slug,
            'email' => $email,
            'whatsapp' => $phoneDigits,
            'role' => 'customer',
            'password' => Hash::make($validated['password']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $customer = [
            'id' => $userId,
            'name' => $validated['name'],
            'whatsapp' => $phoneDigits,
        ];

        $this->setCurrentCustomer($request, $slug, $customer);

        return response()->json(['ok' => true, 'customer' => $customer]);
    }

    public function loginCustomer(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $validated = $request->validate([
            'whatsapp' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'max:120'],
        ]);

        $phoneDigits = $this->normalizeWhatsapp((string) $validated['whatsapp']);
        $user = DB::table('users')
            ->where('role', 'customer')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->first();

        if (! $user || ! Hash::check($validated['password'], (string) $user->password)) {
            return response()->json(['message' => 'Credenciais invalidas.'], 422);
        }

        $customer = [
            'id' => (int) $user->id,
            'name' => $user->name,
            'whatsapp' => $phoneDigits,
        ];

        $this->setCurrentCustomer($request, $slug, $customer);

        return response()->json(['ok' => true, 'customer' => $customer]);
    }

    public function logoutCustomer(Request $request, string $slug): JsonResponse
    {
        $request->session()->forget($this->customerSessionKey($slug));

        return response()->json(['ok' => true]);
    }

    public function forgotPasswordCustomer(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $validated = $request->validate([
            'whatsapp' => ['required', 'string', 'max:25'],
        ]);

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $security = $this->decodeJson($advanced?->security, $defaults['security']);
        if (! (bool) ($security['allow_password_reset'] ?? true)) {
            return response()->json(['message' => 'Recuperacao de senha desativada para esta loja.'], 422);
        }

        $phoneDigits = $this->normalizeWhatsapp((string) $validated['whatsapp']);
        $user = DB::table('users')
            ->where('role', 'customer')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->first();

        if (! $user) {
            return response()->json(['message' => 'Nao encontramos cadastro com esse WhatsApp.'], 422);
        }

        $code = (string) random_int(100000, 999999);
        DB::table('customer_password_resets')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->delete();

        DB::table('customer_password_resets')->insert([
            'restaurant_slug' => $slug,
            'whatsapp' => $phoneDigits,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'used_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sent = $this->sendWhatsappResetCode($phoneDigits, $code);

        $response = ['ok' => true, 'message' => 'Codigo enviado para seu WhatsApp.'];
        if (! $sent && config('app.debug')) {
            $response['debug_code'] = $code;
            $response['message'] = 'Ambiente local sem provedor WhatsApp configurado. Use o codigo exibido.';
        }

        return response()->json($response);
    }

    public function resetPasswordCustomer(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $validated = $request->validate([
            'whatsapp' => ['required', 'string', 'max:25'],
            'code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $security = $this->decodeJson($advanced?->security, $defaults['security']);
        if (! (bool) ($security['allow_password_reset'] ?? true)) {
            return response()->json(['message' => 'Recuperacao de senha desativada para esta loja.'], 422);
        }

        $phoneDigits = $this->normalizeWhatsapp((string) $validated['whatsapp']);
        $reset = DB::table('customer_password_resets')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (! $reset || Carbon::parse($reset->expires_at)->isPast() || ! Hash::check($validated['code'], (string) $reset->code_hash)) {
            return response()->json(['message' => 'Codigo invalido ou expirado.'], 422);
        }

        $user = DB::table('users')
            ->where('role', 'customer')
            ->where('restaurant_slug', $slug)
            ->where('whatsapp', $phoneDigits)
            ->first();

        if (! $user) {
            return response()->json(['message' => 'Cliente nao encontrado.'], 404);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => Hash::make($validated['password']),
            'updated_at' => now(),
        ]);

        DB::table('customer_password_resets')->where('id', $reset->id)->update([
            'used_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true, 'message' => 'Senha redefinida com sucesso.']);
    }

    public function myOrders(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $customer = $this->currentCustomer($request, $slug);
        if (! $customer) {
            return response()->json(['message' => 'Faca login para ver seus pedidos.'], 401);
        }

        $rows = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where(function ($query) use ($customer): void {
                $query->where('customer_phone', $customer['whatsapp'])
                    ->orWhere(function ($nested) use ($customer): void {
                        $nested->whereNull('customer_phone')->where('customer_name', $customer['name']);
                    });
            })
            ->orderByDesc('created_at')
            ->limit(20)
            ->get(['order_number', 'status', 'total', 'order_type', 'created_at']);

        $orders = $rows->map(fn (object $row): array => [
            'order_number' => (int) ($row->order_number ?? 0),
            'status' => (string) ($row->status ?? 'novo'),
            'status_label' => $this->statusLabel((string) ($row->status ?? 'novo')),
            'total' => (float) ($row->total ?? 0),
            'order_type' => (string) ($row->order_type ?? 'delivery'),
            'time' => Carbon::parse($row->created_at)->diffForHumans(),
        ])->values()->all();

        return response()->json(['ok' => true, 'orders' => $orders]);
    }

    public function orderStatus(Request $request, string $slug, int $orderNumber): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
        ]);

        $order = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_number', $orderNumber)
            ->first(['id', 'order_number', 'customer_name', 'customer_phone', 'status', 'order_type', 'total', 'payment_status', 'updated_at']);

        if (! $order) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        $currentCustomer = $this->currentCustomer($request, $slug);
        if ($currentCustomer) {
            $byPhone = filled($order->customer_phone) && (string) $order->customer_phone === (string) ($currentCustomer['whatsapp'] ?? '');
            $byName = mb_strtolower(trim((string) $order->customer_name)) === mb_strtolower(trim((string) ($currentCustomer['name'] ?? '')));
            if (! $byPhone && ! $byName) {
                return response()->json(['message' => 'Sem permissao para consultar este pedido.'], 403);
            }
        } else {
            $inputName = trim((string) ($validated['customer_name'] ?? ''));
            if ($inputName === '' || mb_strtolower($inputName) !== mb_strtolower(trim((string) $order->customer_name))) {
                return response()->json(['message' => 'Informe o nome correto do pedido para acompanhar o status.'], 422);
            }
        }

        $trackingUrl = null;
        if ((string) ($order->order_type ?? 'delivery') === 'delivery' && DB::getSchemaBuilder()->hasTable('delivery_runs')) {
            $run = DB::table('delivery_runs')
                ->where('restaurant_slug', $slug)
                ->where('order_id', (string) $order->id)
                ->first(['tracking_token', 'order_number']);

            if ($run && filled($run->tracking_token)) {
                $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
                    $slug,
                    (int) ($run->order_number ?: $orderNumber),
                    (string) $run->tracking_token
                );
            }
        }

        return response()->json([
            'ok' => true,
            'order_number' => (int) ($order->order_number ?? 0),
            'status' => (string) ($order->status ?? 'novo'),
            'status_label' => $this->statusLabel((string) ($order->status ?? 'novo')),
            'total' => (float) ($order->total ?? 0),
            'tracking_url' => $trackingUrl,
            'payment_status' => (string) ($order->payment_status ?? 'pending'),
            'updated_at' => Carbon::parse($order->updated_at)->toIso8601String(),
        ]);
    }

    /**
     * Recebe o token do cartão gerado pelo Card Payment Brick (SDK.js do MP)
     * e chama /v1/payments direto no Mercado Pago — sem redirecionar o cliente.
     * O cartão NUNCA passa pelo nosso servidor: só o token tokenizado no browser.
     */
    public function payCardToken(Request $request, string $slug, int $orderNumber): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $data = $request->validate([
            'token'             => ['required', 'string', 'max:200'],
            'payment_method_id' => ['required', 'string', 'max:60'],
            'installments'      => ['nullable', 'integer', 'min:1', 'max:24'],
            'issuer_id'         => ['nullable', 'string', 'max:60'],
            'payer_email'       => ['nullable', 'email', 'max:190'],
            'payer_id_type'     => ['nullable', 'string', 'max:20'],
            'payer_id_number'   => ['nullable', 'string', 'max:40'],
        ]);

        $order = DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->where('order_number', $orderNumber)
            ->first(['id', 'order_number', 'restaurant_slug', 'customer_name', 'customer_phone', 'status', 'payment_status', 'total']);

        if (! $order) {
            return response()->json(['message' => 'Pedido nao encontrado.'], 404);
        }

        // Autoriza: só aceita se o cliente na sessão bater com o pedido (ou telefone).
        $currentCustomer = $this->currentCustomer($request, $slug);
        if ($currentCustomer) {
            $byPhone = filled($order->customer_phone) && (string) $order->customer_phone === (string) ($currentCustomer['whatsapp'] ?? '');
            $byName = mb_strtolower(trim((string) $order->customer_name)) === mb_strtolower(trim((string) ($currentCustomer['name'] ?? '')));
            if (! $byPhone && ! $byName) {
                return response()->json(['message' => 'Sem permissao para pagar este pedido.'], 403);
            }
        }

        if (in_array((string) $order->payment_status, ['paid', 'refunded'], true)) {
            return response()->json(['ok' => true, 'status' => 'paid', 'message' => 'Pedido já pago.']);
        }

        try {
            $driver = app(\App\Services\Payments\MercadoPagoDriver::class);
            $result = $driver->chargeCardToken($order, [
                'token'             => $data['token'],
                'payment_method_id' => $data['payment_method_id'],
                'installments'      => (int) ($data['installments'] ?? 1),
                'issuer_id'         => $data['issuer_id'] ?? null,
                'payer_email'       => $data['payer_email'] ?? null,
                'payer_identification' => (! empty($data['payer_id_type']) && ! empty($data['payer_id_number']))
                    ? ['type' => $data['payer_id_type'], 'number' => $data['payer_id_number']]
                    : null,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Card charge failed.', [
                'slug' => $slug, 'order' => $orderNumber, 'error' => $e->getMessage(),
            ]);
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // Atualiza payment_intents (se existir) + orders
        DB::table('payment_intents')
            ->where('order_id', (string) $order->id)
            ->where('provider', 'mercadopago')
            ->update([
                'status' => $result['status'],
                'external_id' => $result['external_id'],
                'provider_response' => json_encode($result['raw'], JSON_UNESCAPED_UNICODE),
                'paid_at' => $result['status'] === 'paid' ? now() : null,
                'updated_at' => now(),
            ]);

        $orderUpdates = ['updated_at' => now()];
        if ($result['status'] === 'paid') {
            $orderUpdates['payment_status'] = 'paid';
            if ((string) $order->status === 'aguardando_pagamento') {
                $orderUpdates['status'] = 'novo';
            }
        } elseif (in_array($result['status'], ['failed', 'cancelled'], true)) {
            $orderUpdates['payment_status'] = $result['status'];
        }
        DB::table('orders')->where('id', $order->id)->update($orderUpdates);

        return response()->json([
            'ok' => true,
            'status' => $result['status'],
            'status_detail' => $result['status_detail'],
            'payment_id' => $result['external_id'],
        ]);
    }

    public function placeOrder(Request $request, string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first();
        if (! $restaurant || ! (bool) $restaurant->is_public) {
            return response()->json(['message' => 'Loja indisponivel.'], 404);
        }

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $hours = $this->decodeJson($advanced?->hours, $defaults['hours']);
        $delivery = $this->decodeJson($advanced?->delivery, $defaults['delivery']);
        $payments = $this->decodeJson($advanced?->payments, $defaults['payments']);
        $security = $this->decodeJson($advanced?->security, $defaults['security']);
        $availability = $this->availability($hours, (bool) $restaurant->accepting_orders);
        $authMode = (string) ($security['customer_auth_mode'] ?? 'optional');
        $currentCustomer = $this->currentCustomer($request, $slug);
        $currentCustomerPhone = $this->normalizeWhatsapp((string) ($currentCustomer['whatsapp'] ?? ''));
        $hasAuthenticatedCustomerPhone = $currentCustomer && filled($currentCustomerPhone);

        if (! $availability['is_open']) {
            return response()->json(['message' => 'Loja fechada no momento.'], 422);
        }

        if ($authMode === 'required' && ! $currentCustomer) {
            return response()->json(['message' => 'Login obrigatorio para finalizar pedido nesta loja.'], 401);
        }

        $validated = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_whatsapp' => ['nullable', 'string', 'max:25'],
            'delivery_type' => ['required', 'in:delivery,pickup,mesa'],
            'table_qr_token' => ['nullable', 'string', 'max:60'],
            'payment_timing' => ['nullable', 'in:now,later'],
            'address' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', 'in:pix,credito,dinheiro,vale'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.extras' => ['nullable', 'string', 'max:255'],
        ]);

        // Se é pedido de mesa, valida token e resolve o label.
        $tableRow = null;
        if ($validated['delivery_type'] === 'mesa') {
            if (! (bool) ($delivery['allow_dinein'] ?? false)) {
                return response()->json(['message' => 'Pedido de mesa nao esta habilitado nesta loja.'], 422);
            }
            $token = trim((string) ($validated['table_qr_token'] ?? ''));
            if ($token === '') {
                return response()->json(['message' => 'Informe o QR Code da mesa.'], 422);
            }
            $tableRow = DB::table('restaurant_tables')
                ->where('restaurant_slug', $slug)
                ->where('qr_token', $token)
                ->first();
            if (! $tableRow || ! (bool) $tableRow->is_active) {
                return response()->json(['message' => 'Mesa nao encontrada ou desativada.'], 422);
            }
        }

        $typedCustomerName = trim((string) ($validated['customer_name'] ?? ''));
        $sessionCustomerName = trim((string) ($currentCustomer['name'] ?? ''));

        if ($typedCustomerName === '' && $sessionCustomerName === '') {
            return response()->json(['message' => 'Informe seu nome para finalizar o pedido.'], 422);
        }

        if ($typedCustomerName !== '' && $currentCustomer && mb_strtolower($typedCustomerName) !== mb_strtolower($sessionCustomerName)) {
            DB::table('users')
                ->where('id', (int) $currentCustomer['id'])
                ->where('role', 'customer')
                ->where('restaurant_slug', $slug)
                ->update([
                    'name' => $typedCustomerName,
                    'updated_at' => now(),
                ]);

            $currentCustomer['name'] = $typedCustomerName;
            $this->setCurrentCustomer($request, $slug, $currentCustomer);
            $sessionCustomerName = $typedCustomerName;
        }

        $guestPhoneDigits = $this->normalizeWhatsapp((string) ($validated['customer_whatsapp'] ?? ''));
        if (! $hasAuthenticatedCustomerPhone) {
            if (blank($guestPhoneDigits)) {
                return response()->json(['message' => 'Informe seu WhatsApp para receber atualizacoes do pedido.'], 422);
            }

            if (strlen($guestPhoneDigits) < 10) {
                return response()->json(['message' => 'WhatsApp invalido. Confira o numero com DDD.'], 422);
            }
        }

        if ($validated['delivery_type'] === 'pickup' && ! (bool) ($delivery['allow_pickup'] ?? true)) {
            return response()->json(['message' => 'Retirada nao disponivel nesta loja.'], 422);
        }

        $paymentEnabledMap = [
            'pix' => (bool) ($payments['pix_enabled'] ?? true),
            'credito' => (bool) ($payments['card_enabled'] ?? true),
            'dinheiro' => (bool) ($payments['cash_enabled'] ?? true),
            'vale' => (bool) ($payments['meal_enabled'] ?? false),
        ];

        if (! ($paymentEnabledMap[$validated['payment_method']] ?? false)) {
            return response()->json(['message' => 'Forma de pagamento indisponivel.'], 422);
        }

        if ($validated['delivery_type'] === 'delivery' && blank($validated['address'] ?? null)) {
            return response()->json(['message' => 'Informe o endereco para entrega.'], 422);
        }

        $itemsPayload = collect($validated['items']);
        $productIds = $itemsPayload->pluck('product_id')->map(fn ($id) => (int) $id)->values()->all();
        $products = DB::table('products')
            ->where('restaurant_slug', $slug)
            ->whereIn('id', $productIds)
            ->whereIn('status', ['active', 'promo'])
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $normalizedItems = [];

        foreach ($itemsPayload as $item) {
            $product = $products->get((int) $item['product_id']);
            if (! $product) {
                return response()->json(['message' => 'Um dos itens selecionados nao esta mais disponivel.'], 422);
            }

            $qty = (int) $item['qty'];
            $manageStock = (bool) ($product->manage_stock ?? false);
            $stockQty = (int) ($product->stock_qty ?? 0);
            if ($manageStock && $stockQty < $qty) {
                return response()->json(['message' => "Estoque insuficiente para {$product->name}."], 422);
            }

            $unitPrice = round((float) ($item['unit_price'] ?? $product->price), 2);
            if ($unitPrice <= 0) {
                $unitPrice = (float) $product->price;
            }
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal += $lineTotal;

            $normalizedItems[] = [
                'product_id' => (int) $product->id,
                'name' => $product->name,
                'emoji' => $product->emoji ?: '🍽️',
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'extras' => (string) ($item['extras'] ?? ''),
                'fiscal_ncm' => preg_replace('/\D+/', '', (string) ($product->fiscal_ncm ?? '21069090')),
                'fiscal_cfop' => preg_replace('/\D+/', '', (string) ($product->fiscal_cfop ?? '5102')),
                'fiscal_unidade' => strtoupper(trim((string) ($product->fiscal_unidade ?? 'UN'))),
                'fiscal_icms_origem' => preg_replace('/\D+/', '', (string) ($product->fiscal_icms_origem ?? '0')),
                'fiscal_icms_cst' => preg_replace('/\D+/', '', (string) ($product->fiscal_icms_cst ?? '102')),
            ];
        }

        $deliveryFee = 0.0;
        if ($validated['delivery_type'] === 'delivery') {
            $deliveryFee = (float) ($delivery['fee'] ?? 0);
            $freeOver = (float) ($delivery['free_over'] ?? 0);
            if ($freeOver > 0 && $subtotal >= $freeOver) {
                $deliveryFee = 0;
            }
        }

        $orderCustomerName = $typedCustomerName !== '' ? $typedCustomerName : $sessionCustomerName;
        $orderCustomerPhone = $hasAuthenticatedCustomerPhone ? $currentCustomerPhone : ($guestPhoneDigits ?: null);

        $couponDiscount = 0.0;
        $appliedCoupon = null;
        if (filled($validated['coupon_code'] ?? null)) {
            $coupon = DB::table('coupons')
                ->where('restaurant_slug', $slug)
                ->where('is_active', true)
                ->whereRaw('UPPER(code) = ?', [Str::upper($validated['coupon_code'])])
                ->first();

            if ($coupon) {
                $couponLimit = $this->couponUsageLimit($coupon->usage_limit);
                if ($couponLimit !== null && (int) $coupon->uses_count >= $couponLimit) {
                    return response()->json(['message' => 'Este cupom atingiu o limite de usos.'], 422);
                }

                $expiresAt = (property_exists($coupon, 'expires_at') && filled($coupon->expires_at))
                    ? Carbon::parse((string) $coupon->expires_at)
                    : $this->couponExpirationDate($coupon->expires_text);
                if ($expiresAt && now()->greaterThan($expiresAt)) {
                    return response()->json(['message' => 'Este cupom expirou.'], 422);
                }

                $perCustomerLimitEnabled = property_exists($coupon, 'per_customer_limit')
                    ? (bool) ($coupon->per_customer_limit ?? false)
                    : false;

                if ($perCustomerLimitEnabled) {
                    $alreadyUsedByCustomer = DB::table('orders')
                        ->where('restaurant_slug', $slug)
                        ->whereRaw('UPPER(coupon_code) = ?', [Str::upper((string) $coupon->code)])
                        ->where(function ($query) use ($orderCustomerPhone, $orderCustomerName): void {
                            if (filled($orderCustomerPhone)) {
                                $query->where('customer_phone', (string) $orderCustomerPhone);
                            } else {
                                $query->where('customer_name', $orderCustomerName);
                            }
                        })
                        ->exists();

                    if ($alreadyUsedByCustomer) {
                        return response()->json(['message' => 'Este cupom ja foi usado por este cliente.'], 422);
                    }
                }

                $couponKind = $this->couponKind($coupon->type_label, $coupon->description);
                $couponPercent = $couponKind === 'free_shipping' ? 0 : $this->extractCouponPercent($coupon->type_label, $coupon->description);
                if ($couponKind === 'free_shipping' && $validated['delivery_type'] === 'delivery') {
                    $deliveryFee = 0.0;
                }

                $couponDiscount = round($subtotal * ($couponPercent / 100), 2);
                $appliedCoupon = [
                    'code' => Str::upper($coupon->code),
                    'percent' => $couponPercent,
                    'kind' => $couponKind,
                ];

                DB::table('coupons')->where('id', $coupon->id)->update([
                    'uses_count' => (int) $coupon->uses_count + 1,
                    'revenue_generated' => (float) $coupon->revenue_generated + max(0, ($subtotal + $deliveryFee - $couponDiscount)),
                    'updated_at' => now(),
                ]);
            }
        }

        $minOrder = (float) ($delivery['min_order'] ?? 0);
        if ($subtotal < $minOrder) {
            return response()->json(['message' => 'Pedido nao atingiu o valor minimo da loja.'], 422);
        }

        $total = round($subtotal + $deliveryFee - $couponDiscount, 2);

        $latestOrderNumber = (int) DB::table('orders')
            ->where('restaurant_slug', $slug)
            ->max('order_number');
        $orderNumber = $latestOrderNumber > 0 ? $latestOrderNumber + 1 : (int) config('deliveryos.orders.initial_number', 1001);
        $orderId = (string) Str::uuid();

        // Se o método exige confirmação online (PIX gateway, cartão), o pedido começa "aguardando_pagamento"
        // e só vai para "novo" quando o webhook do gateway confirmar. Pagamentos offline (dinheiro,
        // pix_manual sem gateway conectado) vão direto para "novo".
        $onlineMethods = (array) config('deliveryos.orders.online_payment_methods', []);
        $paymentMethod = (string) $validated['payment_method'];
        $requiresOnlineConfirmation = in_array($paymentMethod, $onlineMethods, true)
            && app(PaymentService::class)->hasRealGatewayFor($slug, $paymentMethod);

        // Pedido de mesa com "colocar na conta" (pagar depois no caixa) NUNCA cobra agora:
        // o cliente/garcom paga presencialmente ao fechar a comanda.
        $paymentTiming = (string) ($validated['payment_timing'] ?? 'now');
        if ($validated['delivery_type'] === 'mesa' && $paymentTiming === 'later') {
            $requiresOnlineConfirmation = false;
        }

        $initialOrderStatus = $requiresOnlineConfirmation ? 'aguardando_pagamento' : 'novo';

        DB::table('orders')->insert([
            'id' => $orderId,
            'order_number' => $orderNumber,
            'restaurant_slug' => $slug,
            'customer_name' => $orderCustomerName,
            'customer_phone' => $orderCustomerPhone,
            'delivery_address' => $validated['delivery_type'] === 'delivery' ? ($validated['address'] ?? null) : null,
            'items' => json_encode([
                'lines' => $normalizedItems,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'coupon_discount' => $couponDiscount,
                'total' => $total,
            ], JSON_UNESCAPED_UNICODE),
            'status' => $initialOrderStatus,
            'order_type' => $validated['delivery_type'] === 'mesa' ? 'mesa' : ($validated['delivery_type'] === 'pickup' ? 'retirada' : 'delivery'),
            'payment_method' => $validated['payment_method'],
            'table_label' => $tableRow ? (string) $tableRow->label : null,
            'notes' => trim((string) (($validated['address'] ?? '').' '.($validated['notes'] ?? ''))),
            'driver_name' => null,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'coupon_discount' => $couponDiscount,
            'coupon_code' => $appliedCoupon['code'] ?? null,
            'total' => $total,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($normalizedItems as $line) {
            $product = $products->get((int) $line['product_id']);
            $manageStock = (bool) ($product->manage_stock ?? false);
            $newStock = $manageStock
                ? max(0, ((int) $product->stock_qty - (int) $line['qty']))
                : (int) ($product->stock_qty ?? 0);

            DB::table('products')
                ->where('restaurant_slug', $slug)
                ->where('id', $line['product_id'])
                ->update([
                    'sold_count' => DB::raw('sold_count + '.(int) $line['qty']),
                    'revenue_total' => DB::raw('revenue_total + '.round((float) $line['line_total'], 2)),
                    'stock_qty' => $manageStock ? $newStock : DB::raw('stock_qty'),
                    'status' => $manageStock && $newStock <= 0 ? 'inactive' : ($product->status ?? 'active'),
                    'updated_at' => now(),
                ]);
        }

        $customerRowId = $this->syncCustomerStats(
            slug: $slug,
            customerName: $orderCustomerName,
            customerPhone: (string) ($orderCustomerPhone ?? ''),
            customerEmail: $currentCustomer ? $this->customerEmail($slug, (string) ($currentCustomer['whatsapp'] ?? '')) : null,
            total: $total,
        );

        // Linka o pedido ao registro em customers (para NFe/relatórios/segmentação).
        if ($customerRowId > 0) {
            DB::table('orders')->where('id', $orderId)->update([
                'cliente_id' => $customerRowId,
                'updated_at' => now(),
            ]);
        }

        // Ativity feed e WhatsApp de confirmação só disparam quando o pedido vai imediatamente para "novo".
        // Se estiver aguardando_pagamento, o webhook do gateway dispara isso após a confirmação.
        if ($initialOrderStatus === 'novo') {
            DB::table('restaurant_activities')->insert([
                'restaurant_slug' => $slug,
                'message' => "Novo pedido #{$orderNumber} recebido na loja online",
                'color' => 'var(--orange)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->sendOrderPlacedWhatsapp(
                slug: $slug,
                orderId: $orderId,
                orderNumber: $orderNumber,
                restaurantName: (string) ($restaurant->name ?? 'Restaurante'),
                customerPhone: (string) ($orderCustomerPhone ?? ''),
                items: $normalizedItems,
                orderType: $validated['delivery_type'] === 'pickup' ? 'retirada' : 'delivery',
                paymentMethod: (string) $validated['payment_method'],
                subtotal: $subtotal,
                deliveryFee: $deliveryFee,
                couponDiscount: $couponDiscount,
                total: $total,
            );
        }

        // Cria delivery_run imediatamente para pedidos de entrega, gerando tracking_url no ato.
        $trackingUrl = null;
        if ($validated['delivery_type'] === 'delivery') {
            $orderRow = DB::table('orders')->where('id', $orderId)->first();
            if ($orderRow) {
                try {
                    $run = app(DeliveryTrackingService::class)->ensureDeliveryRun($slug, $orderRow);
                    if ($run && filled($run->tracking_token)) {
                        $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
                            $slug,
                            $orderNumber,
                            (string) $run->tracking_token
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Falha ao criar delivery_run no placeOrder.', [
                        'restaurant_slug' => $slug,
                        'order_id' => $orderId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // Cria payment intent (PIX manual / MercadoPago / Stripe) quando aplicável.
        $paymentIntent = null;
        try {
            $orderForPayment = DB::table('orders')->where('id', $orderId)->first();
            if ($orderForPayment) {
                $result = app(PaymentService::class)->createIntent($orderForPayment, (string) $validated['payment_method']);
                if ($result->wasCreated()) {
                    $paymentIntent = $result->toArray();
                    $paymentIntent['method'] = (string) $validated['payment_method'];
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Falha ao criar payment intent.', [
                'restaurant_slug' => $slug,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'order_number' => $orderNumber,
            'total' => $total,
            'tracking_url' => $trackingUrl,
            'payment' => $paymentIntent,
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
            ],
            'payments' => [
                'pix_enabled' => true,
                'card_enabled' => true,
                'cash_enabled' => true,
                'meal_enabled' => false,
            ],
            'notifications' => [
                'whatsapp' => false,
            ],
            'security' => [
                'customer_auth_mode' => 'optional',
                'allow_password_reset' => true,
            ],
        ];
    }

    private function syncCustomerStats(string $slug, string $customerName, string $customerPhone, ?string $customerEmail, float $total): int
    {
        $phoneDigits = preg_replace('/\D+/', '', $customerPhone) ?? '';

        // Prioriza telefone como chave estável. Se não houver, cai para nome+slug.
        $query = DB::table('customers')->where('restaurant_slug', $slug);
        if ($phoneDigits !== '') {
            $query->where('telefone', $phoneDigits);
        } else {
            $query->where('name', $customerName)->whereNull('telefone');
        }
        $existing = $query->first();

        if (! $existing) {
            $id = DB::table('customers')->insertGetId([
                'restaurant_slug' => $slug,
                'name' => $customerName ?: 'Cliente',
                'telefone' => $phoneDigits !== '' ? $phoneDigits : null,
                'email' => $customerEmail,
                'orders_count' => 1,
                'total_spent' => $total,
                'points' => (int) floor($total),
                'segment' => 'novo',
                'last_order_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (int) $id;
        }

        $ordersCount = (int) $existing->orders_count + 1;
        $totalSpent = (float) $existing->total_spent + $total;
        $segment = $ordersCount >= 20 ? 'vip' : ($ordersCount > 1 ? 'recorrente' : 'novo');

        DB::table('customers')->where('id', $existing->id)->update([
            // Se o nome mudou (ex.: cliente estava só como "Cliente" antes), atualiza.
            'name' => $customerName !== '' ? $customerName : $existing->name,
            'telefone' => $phoneDigits !== '' ? $phoneDigits : $existing->telefone,
            'email' => $customerEmail ?: $existing->email,
            'orders_count' => $ordersCount,
            'total_spent' => $totalSpent,
            'points' => (int) floor($totalSpent),
            'segment' => $segment,
            'last_order_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $existing->id;
    }

    private function customerSessionKey(string $slug): string
    {
        return 'storefront_customer_'.$slug;
    }

    private function currentCustomer(Request $request, string $slug): ?array
    {
        $raw = $request->session()->get($this->customerSessionKey($slug));

        if (! is_array($raw)) {
            return null;
        }

        if (! isset($raw['id'], $raw['name'], $raw['whatsapp'])) {
            return null;
        }

        $id = (int) ($raw['id'] ?? 0);
        $name = trim((string) ($raw['name'] ?? ''));
        $whatsapp = $this->normalizeWhatsapp((string) ($raw['whatsapp'] ?? ''));

        if ($id <= 0 || $name === '' || $whatsapp === '') {
            return null;
        }

        return [
            'id' => $id,
            'name' => $name,
            'whatsapp' => $whatsapp,
        ];
    }

    private function setCurrentCustomer(Request $request, string $slug, array $customer): void
    {
        $request->session()->put($this->customerSessionKey($slug), [
            'id' => (int) ($customer['id'] ?? 0),
            'name' => (string) ($customer['name'] ?? ''),
            'whatsapp' => (string) ($customer['whatsapp'] ?? ''),
        ]);
    }

    private function customerEmail(string $slug, string $phoneDigits): string
    {
        $normalized = preg_replace('/\D+/', '', $phoneDigits) ?: Str::random(8);

        return $normalized.'.'.$slug.'@cliente.deliveryos.local';
    }

    private function normalizeWhatsapp(string $value): string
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

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'aguardando_pagamento' => 'Aguardando pagamento',
            'novo' => 'Recebido',
            'preparo' => 'Em preparo',
            'saiu' => 'Saiu para entrega',
            'entregue' => 'Entregue',
            'cancelado' => 'Cancelado',
            default => 'Em andamento',
        };
    }

    private function sendOrderPlacedWhatsapp(
        string $slug,
        string $orderId,
        int $orderNumber,
        string $restaurantName,
        string $customerPhone,
        array $items,
        string $orderType,
        string $paymentMethod,
        float $subtotal,
        float $deliveryFee,
        float $couponDiscount,
        float $total,
    ): void {
        $rawPhone = $this->normalizeWhatsapp($customerPhone);
        if (blank($rawPhone)) {
            return;
        }

        $defaults = $this->defaultSettings();
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $notifications = $this->decodeJson($advanced?->notifications, $defaults['notifications']);
        if (! (bool) ($notifications['whatsapp'] ?? false)) {
            return;
        }

        $alreadyNotified = DB::table('order_whatsapp_notifications')
            ->where('restaurant_slug', $slug)
            ->where('order_id', $orderId)
            ->where('order_status', 'novo')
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
                'order_id' => $orderId,
                'order_status' => 'novo',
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

        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);
        $summaryItems = collect($items)->map(fn (array $item): array => [
            'name' => (string) ($item['name'] ?? 'Item'),
            'qty' => (int) ($item['qty'] ?? 1),
        ])->values()->all();

        $result = $whats->sendOrderPlacedSummary(
            restaurantName: $restaurantName,
            orderNumber: $orderNumber,
            rawPhone: $rawPhone,
            summary: [
                'items' => $summaryItems,
                'order_type' => $orderType,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'coupon_discount' => $couponDiscount,
                'total' => $total,
            ],
            instanceName: $instance,
        );

        DB::table('order_whatsapp_notifications')->insert([
            'restaurant_slug' => $slug,
            'order_id' => $orderId,
            'order_status' => 'novo',
            'phone' => $rawPhone,
            'provider' => 'evolution',
            'sent' => (bool) ($result['sent'] ?? false),
            'failure_reason' => $result['reason'] ?? null,
            'payload' => isset($result['payload']) ? json_encode($result['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'provider_response' => isset($result['response']) ? json_encode($result['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sendWhatsappResetCode(string $phoneDigits, string $code): bool
    {
        $token = (string) env('WHATSAPP_META_TOKEN', '');
        $phoneId = (string) env('WHATSAPP_META_PHONE_ID', '');
        if (blank($token) || blank($phoneId)) {
            return false;
        }

        $to = Str::startsWith($phoneDigits, '55') ? $phoneDigits : ('55'.$phoneDigits);

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->post("https://graph.facebook.com/v20.0/{$phoneId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['body' => "Seu codigo de redefinicao DeliveryOS: {$code}. Valido por 10 minutos."],
                ]);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function decodeJson(?string $value, array $fallback): array
    {
        if (! is_string($value) || blank($value)) {
            return $fallback;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? array_replace_recursive($fallback, $decoded) : $fallback;
    }

    private function availability(array $hours, bool $acceptingOrders): array
    {
        $map = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        $dayKey = $map[now()->dayOfWeekIso - 1] ?? 'mon';
        $today = $hours[$dayKey] ?? ['enabled' => false, 'open' => '00:00', 'close' => '00:00'];

        $enabled = (bool) ($today['enabled'] ?? false);
        $openAt = (string) ($today['open'] ?? '00:00');
        $closeAt = (string) ($today['close'] ?? '00:00');
        $isOpenByHours = false;

        if ($enabled) {
            $start = Carbon::createFromFormat('H:i', $openAt);
            $end = Carbon::createFromFormat('H:i', $closeAt);
            $now = now();

            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
                if ($now->lessThan($start)) {
                    $now->addDay();
                }
            }

            $isOpenByHours = $now->between($start, $end);
        }

        $isOpen = $acceptingOrders ? true : false;

        return [
            'is_open' => $isOpen,
            'is_open_by_hours' => $isOpenByHours,
            'accepting_orders' => $acceptingOrders,
            'close_time' => $closeAt,
        ];
    }

    private function categoryIcon(string $category): string
    {
        $value = Str::lower($category);

        return match (true) {
            str_contains($value, 'pizza') => '🍕',
            str_contains($value, 'bebida') => '🥤',
            str_contains($value, 'sobremesa') => '🍰',
            str_contains($value, 'entrada') => '🥗',
            str_contains($value, 'combo') => '🎉',
            default => '🍽️',
        };
    }

    private function productBadges(string $status, int $soldCount, Carbon $createdAt): array
    {
        $badges = [];

        if ($status === 'promo') {
            $badges[] = 'promo';
        }

        if ($soldCount >= 15) {
            $badges[] = 'popular';
        }

        if ($createdAt->greaterThanOrEqualTo(now()->subDays(14))) {
            $badges[] = 'new';
        }

        return $badges;
    }

    private function extractCouponPercent(?string $typeLabel, ?string $description): int
    {
        $text = ($typeLabel ?: '').' '.($description ?: '');
        if (preg_match('/(\d{1,2})\s*%/', $text, $matches) === 1) {
            return max(0, min(95, (int) $matches[1]));
        }

        return 10;
    }

    private function couponKind(?string $typeLabel, ?string $description): string
    {
        $text = Str::lower(trim((string) $typeLabel.' '.(string) $description));
        if (str_contains($text, 'frete') && (str_contains($text, 'gratis') || str_contains($text, 'grátis'))) {
            return 'free_shipping';
        }

        return 'percent';
    }

    private function couponUsageLimit(?string $rawLimit): ?int
    {
        $limit = preg_replace('/\D+/', '', (string) ($rawLimit ?? ''));
        if ($limit === '') {
            return null;
        }

        $parsed = (int) $limit;

        return $parsed > 0 ? $parsed : null;
    }

    private function couponExpirationDate(?string $expiresText): ?Carbon
    {
        $text = trim((string) ($expiresText ?? ''));
        if ($text === '' || Str::contains(Str::lower($text), ['sem expira', 'recorrente'])) {
            return null;
        }

        if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $text, $matches) === 1) {
            try {
                return Carbon::createFromFormat('d/m/Y H:i:s', "{$matches[1]}/{$matches[2]}/{$matches[3]} 23:59:59");
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function decodeProductOptions(?string $value): array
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
}
