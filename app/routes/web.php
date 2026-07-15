<?php

use App\Http\Controllers\AdminRestauranteController;
use App\Http\Controllers\DeliveryTrackingController;
use App\Http\Controllers\DriverAppController;
use App\Http\Controllers\PdvController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvolutionWebhookController;
use App\Http\Controllers\NotaFiscalController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\RestaurantSubscriptionController;
use App\Http\Controllers\RestaurantSupportController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAuth;
use App\Http\Controllers\SuperAdmin\BillingController as SuperBilling;
use App\Http\Controllers\SuperAdmin\ConfigController as SuperConfig;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperDashboard;
use App\Http\Controllers\SuperAdmin\EmailController as SuperEmail;
use App\Http\Controllers\SuperAdmin\LogController as SuperLog;
use App\Http\Controllers\SuperAdmin\MercadoPagoOAuthController as SuperMpOAuth;
use App\Http\Controllers\SuperAdmin\TicketController as SuperTicket;
use App\Http\Controllers\SuperAdmin\RestauranteController as SuperRestaurante;
use App\Http\Controllers\SuperAdmin\UsuarioController as SuperUsuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');

// ═══════════════════════════════════════════════════════════════
// ONBOARDING PÚBLICO — /comece-agora
// ═══════════════════════════════════════════════════════════════
Route::get('comece-agora', [OnboardingController::class, 'show'])->name('onboarding.show');
Route::post('comece-agora', [OnboardingController::class, 'store'])->name('onboarding.store')->middleware('throttle:20,10');
Route::get('onboarding/slug', [OnboardingController::class, 'suggestSlug'])->name('onboarding.slug');

// ═══════════════════════════════════════════════════════════════
// SUPER ADMIN (dono do SaaS)
// ═══════════════════════════════════════════════════════════════
Route::prefix('superadmin')->group(function () {
    // Rotas de autenticação (sem middleware superadmin)
    Route::get('login', [SuperAuth::class, 'showLogin'])->name('superadmin.login');
    Route::post('login', [SuperAuth::class, 'login'])->middleware('throttle:10,1');
    Route::post('logout', [SuperAuth::class, 'logout'])->name('superadmin.logout');

    // 2FA (usuário logado mas ainda não desafiado)
    Route::get('2fa/setup', [SuperAuth::class, 'showSetup'])->name('superadmin.2fa.setup');
    Route::post('2fa/setup', [SuperAuth::class, 'confirmSetup'])->name('superadmin.2fa.setup.confirm');
    Route::get('2fa/challenge', [SuperAuth::class, 'showChallenge'])->name('superadmin.2fa.challenge');
    Route::post('2fa/challenge', [SuperAuth::class, 'verifyChallenge'])->name('superadmin.2fa.challenge.verify');

    // Área protegida
    Route::middleware('superadmin')->group(function () {
        Route::get('/', [SuperDashboard::class, 'index'])->name('superadmin.dashboard');

        Route::get('restaurantes', [SuperRestaurante::class, 'index'])->name('superadmin.restaurantes.index');
        Route::get('restaurantes/{slug}', [SuperRestaurante::class, 'show'])->name('superadmin.restaurantes.show');
        Route::post('restaurantes/{slug}/pause', [SuperRestaurante::class, 'pause'])->name('superadmin.restaurantes.pause');
        Route::post('restaurantes/{slug}/activate', [SuperRestaurante::class, 'activate'])->name('superadmin.restaurantes.activate');
        Route::post('restaurantes/{slug}/impersonate', [SuperRestaurante::class, 'impersonate'])->name('superadmin.restaurantes.impersonate');

        Route::get('usuarios', [SuperUsuario::class, 'index'])->name('superadmin.usuarios.index');
        Route::post('usuarios/{id}/reset-password', [SuperUsuario::class, 'resetPassword'])->name('superadmin.usuarios.reset-password');

        Route::get('logs', [SuperLog::class, 'index'])->name('superadmin.logs.index');

        // Faturamento & Mercado Pago
        Route::get('faturamento', [SuperBilling::class, 'index'])->name('superadmin.billing.index');
        Route::get('faturamento/mercadopago', [SuperBilling::class, 'mercadoPago'])->name('superadmin.billing.mercadopago');
        Route::post('faturamento/mercadopago', [SuperBilling::class, 'saveMercadoPago'])->name('superadmin.billing.mercadopago.save');

        // OAuth Marketplace do Mercado Pago (dono do SaaS conecta a própria conta)
        Route::get('oauth/mercadopago/connect',    [SuperMpOAuth::class, 'connect'])->name('superadmin.oauth.mercadopago.connect');
        Route::get('oauth/mercadopago/callback',   [SuperMpOAuth::class, 'callback'])->name('superadmin.oauth.mercadopago.callback');
        Route::post('oauth/mercadopago/disconnect', [SuperMpOAuth::class, 'disconnect'])->name('superadmin.oauth.mercadopago.disconnect');

        // E-mails transacionais
        Route::get('emails/config', [SuperEmail::class, 'config'])->name('superadmin.emails.config');
        Route::post('emails/config', [SuperEmail::class, 'saveConfig'])->name('superadmin.emails.config.save');
        Route::post('emails/config/test', [SuperEmail::class, 'sendTest'])->name('superadmin.emails.config.test');
        Route::get('emails/templates', [SuperEmail::class, 'templates'])->name('superadmin.emails.templates');
        Route::get('emails/templates/{key}', [SuperEmail::class, 'editTemplate'])->name('superadmin.emails.templates.edit');
        Route::post('emails/templates/{key}', [SuperEmail::class, 'updateTemplate'])->name('superadmin.emails.templates.update');
        Route::post('emails/templates/{key}/test', [SuperEmail::class, 'testTemplate'])->name('superadmin.emails.templates.test');
        Route::get('emails/logs', [SuperEmail::class, 'logs'])->name('superadmin.emails.logs');
        Route::post('emails/logs/{id}/resend', [SuperEmail::class, 'resendLog'])->name('superadmin.emails.logs.resend');

        // Tickets de suporte
        Route::get('tickets',                    [SuperTicket::class, 'index'])->name('superadmin.tickets.index');
        Route::get('tickets/{id}',               [SuperTicket::class, 'show'])->name('superadmin.tickets.show');
        Route::post('tickets/{id}/reply',        [SuperTicket::class, 'reply'])->name('superadmin.tickets.reply');
        Route::post('tickets/{id}/status',       [SuperTicket::class, 'changeStatus'])->name('superadmin.tickets.status');
        Route::post('tickets/{id}/priority',     [SuperTicket::class, 'changePriority'])->name('superadmin.tickets.priority');

        Route::get('configuracoes', [SuperConfig::class, 'index'])->name('superadmin.config.index');
        Route::post('configuracoes/senha', [SuperConfig::class, 'updatePassword'])->name('superadmin.config.password');
        Route::post('configuracoes/recovery-codes', [SuperConfig::class, 'regenerateRecoveryCodes'])->name('superadmin.config.recovery-codes');
    });
});

// Sair da impersonação (funciona no contexto do dono do restaurante)
Route::post('impersonate/leave', [SuperRestaurante::class, 'leaveImpersonation'])->name('superadmin.impersonate.leave');

// Webhook do Mercado Pago (assinaturas) — público, sem CSRF (via bootstrap/app.php)
Route::post('/webhook/mercadopago/subscription', [MercadoPagoWebhookController::class, 'handle'])
    ->name('webhook.mercadopago.subscription');

Route::get('/loja/{slug}', [StorefrontController::class, 'show'])
    ->name('storefront.show');

Route::post('/loja/{slug}/pedido', [StorefrontController::class, 'placeOrder'])
    ->middleware('throttle:30,1')
    ->name('storefront.order.place');

Route::get('/loja/{slug}/pedido/{orderNumber}/status', [StorefrontController::class, 'orderStatus'])
    ->middleware('throttle:60,1')
    ->name('storefront.order.status');

Route::post('/loja/{slug}/pedido/{orderNumber}/pagar-cartao', [StorefrontController::class, 'payCardToken'])
    ->middleware('throttle:20,1')
    ->name('storefront.order.pay.card');

Route::get('/loja/{slug}/pedido/{orderNumber}/acompanhar/{token}', [DeliveryTrackingController::class, 'show'])
    ->middleware('throttle:80,1')
    ->name('storefront.order.tracking.page');

Route::get('/loja/{slug}/pedido/{orderNumber}/acompanhar/{token}/live', [DeliveryTrackingController::class, 'live'])
    ->middleware('throttle:120,1')
    ->name('storefront.order.tracking.live');

// Cardapio pelo QR Code da mesa (dine-in)
Route::get('/loja/{slug}/mesa/{qrToken}', [StorefrontController::class, 'showTable'])
    ->middleware('throttle:120,1')
    ->name('storefront.table');

// Cliente da mesa chama garçom → notifica o admin
Route::post('/loja/{slug}/mesa/{qrToken}/chamar-garcom', [StorefrontController::class, 'callWaiter'])
    ->middleware('throttle:10,1')
    ->name('storefront.table.call-waiter');

// ===== PDV do salão (garçons) =====
Route::get('/pdv/{slug}/login', [PdvController::class, 'loginPage'])->name('pdv.login');
Route::get('/pdv/{slug}', [PdvController::class, 'appPage'])->name('pdv.app');
Route::post('/pdv/{slug}/api/login', [PdvController::class, 'apiLogin'])
    ->middleware('throttle:30,1')->name('pdv.api.login');
Route::post('/pdv/{slug}/api/logout', [PdvController::class, 'apiLogout'])->name('pdv.api.logout');
Route::get('/pdv/{slug}/api/me', [PdvController::class, 'apiMe'])->name('pdv.api.me');
Route::get('/pdv/{slug}/api/tables', [PdvController::class, 'apiTablesOverview'])
    ->middleware('throttle:120,1')->name('pdv.api.tables');
Route::get('/pdv/{slug}/api/products', [PdvController::class, 'apiProducts'])
    ->middleware('throttle:120,1')->name('pdv.api.products');
Route::get('/pdv/{slug}/api/tables/{table}/bill', [PdvController::class, 'apiTableBill'])
    ->middleware('throttle:180,1')->name('pdv.api.table.bill');
Route::post('/pdv/{slug}/api/tables/{table}/add-items', [PdvController::class, 'apiAddItems'])
    ->name('pdv.api.table.add-items');
Route::post('/pdv/{slug}/api/tables/{table}/close-bill', [PdvController::class, 'apiCloseBill'])
    ->name('pdv.api.table.close-bill');
Route::post('/pdv/{slug}/api/tables/{table}/pix', [PdvController::class, 'apiPixPayment'])
    ->name('pdv.api.table.pix');
Route::get('/pdv/{slug}/api/tables/{table}/pix/{intent}/status', [PdvController::class, 'apiCheckPixStatus'])
    ->middleware('throttle:180,1')->name('pdv.api.table.pix.status');
Route::post('/pdv/{slug}/api/orders/{order}/cancel', [PdvController::class, 'apiCancelOrder'])
    ->name('pdv.api.order.cancel');

// Caixa
Route::get('/pdv/{slug}/api/cash/current', [PdvController::class, 'apiCashCurrent'])
    ->middleware('throttle:120,1')->name('pdv.api.cash.current');
Route::post('/pdv/{slug}/api/cash/open', [PdvController::class, 'apiCashOpen'])->name('pdv.api.cash.open');
Route::post('/pdv/{slug}/api/cash/close', [PdvController::class, 'apiCashClose'])->name('pdv.api.cash.close');
Route::post('/pdv/{slug}/api/cash/movement', [PdvController::class, 'apiCashMovement'])->name('pdv.api.cash.movement');
Route::get('/pdv/{slug}/api/cash/summary', [PdvController::class, 'apiCashSummary'])
    ->middleware('throttle:60,1')->name('pdv.api.cash.summary');
Route::get('/pdv/{slug}/api/cash/orders', [PdvController::class, 'apiCashOrders'])
    ->middleware('throttle:60,1')->name('pdv.api.cash.orders');

// Venda direta (balcão/delivery/retirada/comanda numerada)
Route::post('/pdv/{slug}/api/sales', [PdvController::class, 'apiSaleCreate'])->name('pdv.api.sales.create');

// NFC-e manual
Route::post('/pdv/{slug}/api/orders/{order}/nfce', [PdvController::class, 'apiEmitNfce'])->name('pdv.api.order.nfce');
Route::get('/pdv/{slug}/api/waiter-calls', [PdvController::class, 'apiWaiterCalls'])
    ->middleware('throttle:180,1')->name('pdv.api.waiter-calls');
Route::post('/pdv/{slug}/api/waiter-calls/{call}/ack', [PdvController::class, 'apiAckCall'])
    ->name('pdv.api.waiter-calls.ack');

Route::post('/loja/{slug}/auth/cadastro', [StorefrontController::class, 'registerCustomer'])
    ->middleware('throttle:20,1')
    ->name('storefront.auth.register');

Route::post('/loja/{slug}/auth/login', [StorefrontController::class, 'loginCustomer'])
    ->middleware('throttle:30,1')
    ->name('storefront.auth.login');

Route::post('/loja/{slug}/auth/logout', [StorefrontController::class, 'logoutCustomer'])
    ->name('storefront.auth.logout');

Route::post('/loja/{slug}/auth/esqueci-senha', [StorefrontController::class, 'forgotPasswordCustomer'])
    ->middleware('throttle:10,1')
    ->name('storefront.auth.forgot-password');

Route::post('/loja/{slug}/auth/redefinir-senha', [StorefrontController::class, 'resetPasswordCustomer'])
    ->middleware('throttle:10,1')
    ->name('storefront.auth.reset-password');

Route::get('/loja/{slug}/meus-pedidos', [StorefrontController::class, 'myOrders'])
    ->middleware('throttle:30,1')
    ->name('storefront.orders.mine');

Route::post('/webhooks/evolution/whatsapp', [EvolutionWebhookController::class, 'receive'])
    ->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class])
    ->name('webhooks.evolution.whatsapp');

Route::post('/webhooks/mercadopago', [\App\Http\Controllers\PaymentWebhookController::class, 'mercadopago'])
    ->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class])
    ->name('webhooks.mercadopago');

Route::post('/webhooks/stripe', [\App\Http\Controllers\PaymentWebhookController::class, 'stripe'])
    ->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class])
    ->name('webhooks.stripe');

Route::get('/driver/{slug}/download', [DriverAppController::class, 'downloadPage'])
    ->name('driver.download');

Route::get('/driver/{slug}/app', [DriverAppController::class, 'appPage'])
    ->name('driver.app');

Route::get('/driver/{slug}/manifest.webmanifest', [DriverAppController::class, 'manifest'])
    ->name('driver.manifest');

Route::get('/driver/{slug}/sw.js', [DriverAppController::class, 'serviceWorker'])
    ->name('driver.sw');

Route::post('/driver/{slug}/api/login', [DriverAppController::class, 'apiLogin'])
    ->middleware('throttle:20,1')
    ->name('driver.api.login');

Route::post('/driver/{slug}/api/logout', [DriverAppController::class, 'apiLogout'])
    ->name('driver.api.logout');

Route::get('/driver/{slug}/api/me', [DriverAppController::class, 'apiMe'])
    ->name('driver.api.me');

Route::post('/driver/{slug}/api/profile-photo', [DriverAppController::class, 'apiUploadProfilePhoto'])
    ->middleware('throttle:20,1')
    ->name('driver.api.profile-photo');

Route::patch('/driver/{slug}/api/availability', [DriverAppController::class, 'apiSetAvailability'])
    ->name('driver.api.availability');

Route::get('/driver/{slug}/api/runs/available', [DriverAppController::class, 'apiAvailableRuns'])
    ->name('driver.api.runs.available');

Route::get('/driver/{slug}/api/runs/current', [DriverAppController::class, 'apiCurrentRun'])
    ->name('driver.api.runs.current');

Route::get('/driver/{slug}/api/history', [DriverAppController::class, 'apiHistory'])
    ->name('driver.api.history');

Route::get('/driver/{slug}/api/earnings', [DriverAppController::class, 'apiEarnings'])
    ->name('driver.api.earnings');

Route::post('/driver/{slug}/api/runs/{runId}/accept', [DriverAppController::class, 'apiAcceptRun'])
    ->name('driver.api.runs.accept');

Route::post('/driver/{slug}/api/runs/{runId}/start', [DriverAppController::class, 'apiStartRun'])
    ->name('driver.api.runs.start');

Route::post('/driver/{slug}/api/runs/{runId}/location', [DriverAppController::class, 'apiRunLocation'])
    ->middleware('throttle:240,1')
    ->name('driver.api.runs.location');

Route::post('/driver/{slug}/api/runs/{runId}/complete', [DriverAppController::class, 'apiCompleteRun'])
    ->name('driver.api.runs.complete');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('register');
Route::post('/cadastro', [AuthController::class, 'register'])->middleware('guest')->name('register.store');

Route::middleware(['auth', 'subscription'])->group(function (): void {
    Route::get('/admin/{slug}', [AdminRestauranteController::class, 'index'])
        ->name('admin.restaurante');

    // Assinatura da plataforma DeliveryOS (R$ 20/mês)
    Route::get('/admin/{slug}/assinatura', [RestaurantSubscriptionController::class, 'show'])
        ->name('restaurant.subscription');
    Route::post('/admin/{slug}/assinatura/pix', [RestaurantSubscriptionController::class, 'generatePix'])
        ->name('restaurant.subscription.pix');
    Route::post('/admin/{slug}/assinatura/cartao/preparar', [RestaurantSubscriptionController::class, 'prepareCard'])
        ->name('restaurant.subscription.card.prepare');
    Route::post('/admin/{slug}/assinatura/cartao/pagar', [RestaurantSubscriptionController::class, 'payCardToken'])
        ->name('restaurant.subscription.card.pay');
    Route::post('/admin/{slug}/assinatura/verificar', [RestaurantSubscriptionController::class, 'checkPayment'])
        ->name('restaurant.subscription.check');

    // Central de suporte do restaurante (tickets)
    Route::get('/admin/{slug}/support/tickets',              [RestaurantSupportController::class, 'index'])->name('restaurant.support.index');
    Route::post('/admin/{slug}/support/tickets',             [RestaurantSupportController::class, 'store'])->name('restaurant.support.store');
    Route::get('/admin/{slug}/support/tickets/{id}',         [RestaurantSupportController::class, 'show'])->name('restaurant.support.show');
    Route::post('/admin/{slug}/support/tickets/{id}/reply',  [RestaurantSupportController::class, 'reply'])->name('restaurant.support.reply');
    Route::post('/admin/{slug}/support/tickets/{id}/status', [RestaurantSupportController::class, 'changeStatus'])->name('restaurant.support.status');

    Route::get('/admin/{slug}/panel-data', [AdminRestauranteController::class, 'panelData'])
        ->name('admin.restaurante.panel-data');

    Route::get('/admin/{slug}/stream', [AdminRestauranteController::class, 'stream'])
        ->name('admin.restaurante.stream')
        ->withoutMiddleware(['throttle']);

    Route::get('/admin/{slug}/metrics', [AdminRestauranteController::class, 'metrics'])
        ->name('admin.restaurante.metrics');

    Route::post('/admin/{slug}/orders/simulate', [AdminRestauranteController::class, 'createSimulatedOrder'])
        ->name('admin.restaurante.orders.simulate');

    Route::patch('/admin/{slug}/orders/{order}/status', [AdminRestauranteController::class, 'updateOrderStatus'])
        ->name('admin.restaurante.orders.status');

    Route::patch('/admin/{slug}/orders/{order}/assign-driver', [AdminRestauranteController::class, 'assignDriverToOrder'])
        ->name('admin.restaurante.orders.assign-driver');

    Route::get('/admin/{slug}/orders/{order}/details', [AdminRestauranteController::class, 'orderDetails'])
        ->name('admin.restaurante.orders.details');

    Route::post('/admin/{slug}/orders/{order}/resend-tracking', [AdminRestauranteController::class, 'resendTrackingLink'])
        ->name('admin.restaurante.orders.resend-tracking');

    Route::post('/admin/{slug}/products', [AdminRestauranteController::class, 'storeProduct'])
        ->name('admin.restaurante.products.store');

    Route::put('/admin/{slug}/products/{product}', [AdminRestauranteController::class, 'updateProduct'])
        ->name('admin.restaurante.products.update');

    Route::patch('/admin/{slug}/products/{product}/toggle', [AdminRestauranteController::class, 'toggleProduct'])
        ->name('admin.restaurante.products.toggle');

    Route::delete('/admin/{slug}/products/{product}', [AdminRestauranteController::class, 'deleteProduct'])
        ->name('admin.restaurante.products.delete');

    Route::post('/admin/{slug}/coupons', [AdminRestauranteController::class, 'storeCoupon'])
        ->name('admin.restaurante.coupons.store');

    Route::put('/admin/{slug}/coupons/{coupon}', [AdminRestauranteController::class, 'updateCoupon'])
        ->name('admin.restaurante.coupons.update');

    Route::patch('/admin/{slug}/coupons/{coupon}/toggle', [AdminRestauranteController::class, 'toggleCoupon'])
        ->name('admin.restaurante.coupons.toggle');

    Route::delete('/admin/{slug}/coupons/{coupon}', [AdminRestauranteController::class, 'deleteCoupon'])
        ->name('admin.restaurante.coupons.delete');

    Route::post('/admin/{slug}/drivers', [AdminRestauranteController::class, 'storeDriver'])
        ->name('admin.restaurante.drivers.store');

    Route::put('/admin/{slug}/drivers/{driver}', [AdminRestauranteController::class, 'updateDriver'])
        ->name('admin.restaurante.drivers.update');

    Route::delete('/admin/{slug}/drivers/{driver}', [AdminRestauranteController::class, 'deleteDriver'])
        ->name('admin.restaurante.drivers.delete');

    Route::delete('/admin/{slug}/customers/{customer}', [AdminRestauranteController::class, 'deleteCustomer'])
        ->name('admin.restaurante.customers.delete');

    // Mesas (pedido via QR Code)
    Route::get('/admin/{slug}/tables', [AdminRestauranteController::class, 'listTables'])
        ->name('admin.restaurante.tables.list');
    Route::post('/admin/{slug}/tables', [AdminRestauranteController::class, 'storeTable'])
        ->name('admin.restaurante.tables.store');
    Route::put('/admin/{slug}/tables/{table}', [AdminRestauranteController::class, 'updateTable'])
        ->name('admin.restaurante.tables.update');
    Route::patch('/admin/{slug}/tables/{table}/toggle', [AdminRestauranteController::class, 'toggleTable'])
        ->name('admin.restaurante.tables.toggle');
    Route::delete('/admin/{slug}/tables/{table}', [AdminRestauranteController::class, 'deleteTable'])
        ->name('admin.restaurante.tables.delete');
    Route::post('/admin/{slug}/tables/{table}/regen-token', [AdminRestauranteController::class, 'regenTableToken'])
        ->name('admin.restaurante.tables.regen');
    Route::get('/admin/{slug}/tables/{table}/qr.png', [AdminRestauranteController::class, 'tableQrImage'])
        ->name('admin.restaurante.tables.qr');
    Route::get('/admin/{slug}/tables/print', [AdminRestauranteController::class, 'tablesPrint'])
        ->name('admin.restaurante.tables.print');
    // Comanda: fechar todos os pedidos abertos de uma mesa
    Route::post('/admin/{slug}/tables/{table}/close-bill', [AdminRestauranteController::class, 'closeTableBill'])
        ->name('admin.restaurante.tables.close-bill');
    // Chamados de garçom pendentes
    Route::get('/admin/{slug}/waiter-calls', [AdminRestauranteController::class, 'waiterCalls'])
        ->name('admin.restaurante.waiter-calls');
    Route::post('/admin/{slug}/waiter-calls/{call}/ack', [AdminRestauranteController::class, 'ackWaiterCall'])
        ->name('admin.restaurante.waiter-calls.ack');

    // Garçons (PDV)
    Route::get('/admin/{slug}/waiters', [AdminRestauranteController::class, 'listWaiters'])
        ->name('admin.restaurante.waiters.list');
    Route::post('/admin/{slug}/waiters', [AdminRestauranteController::class, 'storeWaiter'])
        ->name('admin.restaurante.waiters.store');
    Route::put('/admin/{slug}/waiters/{waiter}', [AdminRestauranteController::class, 'updateWaiter'])
        ->name('admin.restaurante.waiters.update');
    Route::delete('/admin/{slug}/waiters/{waiter}', [AdminRestauranteController::class, 'deleteWaiter'])
        ->name('admin.restaurante.waiters.delete');

    Route::put('/admin/{slug}/settings', [AdminRestauranteController::class, 'saveSettings'])
        ->name('admin.restaurante.settings.save');

    Route::post('/admin/{slug}/reviews/{review}/reply', [AdminRestauranteController::class, 'replyReview'])
        ->name('admin.restaurante.reviews.reply');

    Route::patch('/admin/{slug}/store-status', [AdminRestauranteController::class, 'setStoreStatus'])
        ->name('admin.restaurante.store-status');

    Route::get('/admin/{slug}/whatsapp/status', [AdminRestauranteController::class, 'whatsappStatus'])
        ->name('admin.restaurante.whatsapp.status');

    Route::post('/admin/{slug}/whatsapp/connect', [AdminRestauranteController::class, 'whatsappConnect'])
        ->name('admin.restaurante.whatsapp.connect');

    Route::post('/admin/{slug}/whatsapp/disconnect', [AdminRestauranteController::class, 'whatsappDisconnect'])
        ->name('admin.restaurante.whatsapp.disconnect');

    Route::post('/admin/{slug}/payments/{provider}/connect', [AdminRestauranteController::class, 'connectPaymentProvider'])
        ->name('admin.restaurante.payments.connect');

    Route::get('/admin/{slug}/payments/{provider}/callback', [AdminRestauranteController::class, 'paymentProviderCallback'])
        ->name('admin.restaurante.payments.callback');

    Route::post('/admin/{slug}/payments/{provider}/disconnect', [AdminRestauranteController::class, 'disconnectPaymentProvider'])
        ->name('admin.restaurante.payments.disconnect');

    Route::post('/admin/{slug}/fiscal/nfce/{pedido}/emitir', [NotaFiscalController::class, 'emitirNfce'])
        ->name('admin.restaurante.fiscal.nfce.emitir');

    Route::get('/admin/{slug}/fiscal/nfce/{ref}', [NotaFiscalController::class, 'consultarNfce'])
        ->name('admin.restaurante.fiscal.nfce.consultar');

    Route::post('/admin/{slug}/fiscal/nfce/{ref}/cancelar', [NotaFiscalController::class, 'cancelarNfce'])
        ->name('admin.restaurante.fiscal.nfce.cancelar');

    Route::post('/admin/{slug}/fiscal/nfe/{pedido}/emitir', [NotaFiscalController::class, 'emitirNfe'])
        ->name('admin.restaurante.fiscal.nfe.emitir');

    Route::get('/admin/{slug}/fiscal/nfe/{ref}', [NotaFiscalController::class, 'consultarNfe'])
        ->name('admin.restaurante.fiscal.nfe.consultar');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
