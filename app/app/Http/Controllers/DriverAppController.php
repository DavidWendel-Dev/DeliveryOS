<?php

namespace App\Http\Controllers;

use App\Services\DeliveryTrackingService;
use App\Services\EvolutionWhatsAppService;
use App\Services\MapboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DriverAppController extends Controller
{
    /**
     * Calcula o ganho estimado do motoboy respeitando as regras de config/deliveryos.php.
     */
    private function estimateEarning(float $deliveryFee): float
    {
        $share = (float) config('deliveryos.driver.earning_share', 0.90);
        $floor = (float) config('deliveryos.driver.earning_floor', 6.50);

        return round(max($floor, $deliveryFee * $share), 2);
    }

    public function downloadPage(string $slug): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name', 'slug']);
        abort_if(! $restaurant, 404);

        return view('driver-download', [
            'restaurantSlug' => $slug,
            'restaurantName' => (string) ($restaurant->name ?? 'Restaurante'),
            'driverAppUrl' => route('driver.app', ['slug' => $slug]),
        ]);
    }

    public function appPage(string $slug): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name', 'slug']);
        abort_if(! $restaurant, 404);

        return view('driver-pwa', [
            'restaurantSlug' => $slug,
            'restaurantName' => (string) ($restaurant->name ?? 'Restaurante'),
            'manifestUrl' => route('driver.manifest', ['slug' => $slug]),
            'swUrl' => route('driver.sw', ['slug' => $slug]),
            'apiBase' => route('driver.api.me', ['slug' => $slug]),
            'mapboxToken' => (string) config('services.mapbox.access_token', ''),
            'enableServiceWorker' => ! app()->environment('local'),
        ]);
    }

    public function manifest(string $slug): JsonResponse
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name']);
        $displayName = trim((string) ($restaurant->name ?? 'DeliveryOS Driver'));
        $shortName = mb_substr($displayName, 0, 12);

        return response()->json([
            'name' => $displayName.' — Motoboy',
            'short_name' => $shortName,
            'start_url' => route('driver.app', ['slug' => $slug]),
            'scope' => route('driver.app', ['slug' => $slug]),
            'display' => 'standalone',
            'background_color' => '#0b1220',
            'theme_color' => '#f97316',
            'icons' => [
                [
                    'src' => 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><rect width="128" height="128" rx="24" fill="#f97316"/><text x="64" y="79" text-anchor="middle" font-size="64">🛵</text></svg>'),
                    'sizes' => '192x192',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
            ],
        ]);
    }

    public function serviceWorker(string $slug)
    {
        $content = "const CACHE='driver-{$slug}-v4';self.addEventListener('install',e=>{self.skipWaiting();});self.addEventListener('activate',e=>{e.waitUntil(self.clients.claim());});self.addEventListener('fetch',e=>{if(e.request.method!=='GET')return;e.respondWith(fetch(e.request).catch(()=>caches.match(e.request)));});";

        return response($content, 200, [
            'Content-Type' => 'application/javascript',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function apiLogin(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $normalizedInputPhone = $this->normalizePhone((string) $validated['phone']);
        if ($normalizedInputPhone === '') {
            return response()->json(['message' => 'Telefone invalido.'], 422);
        }

        $driver = DB::table('drivers')
            ->where('restaurant_slug', $slug)
            ->get()
            ->first(function ($row) use ($normalizedInputPhone): bool {
                $phone = $this->normalizePhone((string) ($row->phone ?? ''));

                return $phone !== '' && $phone === $normalizedInputPhone;
            });

        if (! $driver || ! Hash::check((string) $validated['password'], (string) ($driver->password ?? ''))) {
            return response()->json(['message' => 'Credenciais invalidas do entregador.'], 422);
        }

        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        DB::table('driver_sessions')
            ->where('driver_id', (int) $driver->id)
            ->where('restaurant_slug', $slug)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);

        DB::table('driver_sessions')->insert([
            'driver_id' => (int) $driver->id,
            'restaurant_slug' => $slug,
            'token_hash' => $tokenHash,
            'last_seen_at' => now(),
            'expires_at' => now()->addDays(14),
            'revoked_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'token' => $plainToken,
            'driver' => [
                'id' => (int) $driver->id,
                'name' => (string) $driver->name,
                'phone' => (string) $driver->phone,
                'vehicle' => (string) $driver->vehicle,
                'profile_photo_url' => $this->driverProfilePhotoUrl((string) ($driver->profile_photo_path ?? '')),
            ],
        ]);
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        if ($digits === '') {
            return '';
        }

        if (Str::startsWith($digits, '55') && strlen($digits) >= 12) {
            $digits = (string) substr($digits, 2);
        }

        if (strlen($digits) === 10) {
            $digits = substr($digits, 0, 2).'9'.substr($digits, 2);
        }

        if (strlen($digits) < 10) {
            return '';
        }

        if (strlen($digits) > 11) {
            $digits = substr($digits, -11);
        }

        return $digits;
    }

    public function apiLogout(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        DB::table('driver_sessions')->where('id', (int) $auth['session']->id)->update([
            'revoked_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('drivers')->where('id', (int) $auth['driver']->id)->update([
            'is_online' => false,
            'is_busy' => false,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function apiMe(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        return response()->json([
            'ok' => true,
            'driver' => [
                'id' => (int) $auth['driver']->id,
                'name' => (string) $auth['driver']->name,
                'phone' => (string) $auth['driver']->phone,
                'vehicle' => (string) $auth['driver']->vehicle,
                'profile_photo_url' => $this->driverProfilePhotoUrl((string) ($auth['driver']->profile_photo_path ?? '')),
                'is_online' => (bool) $auth['driver']->is_online,
                'is_busy' => (bool) $auth['driver']->is_busy,
                'trips_today' => (int) $auth['driver']->trips_today,
            ],
        ]);
    }

    public function apiUploadProfilePhoto(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $driverId = (int) $auth['driver']->id;
        $currentPath = (string) ($auth['driver']->profile_photo_path ?? '');

        $path = $validated['photo']->store("driver-profiles/{$slug}", 'public');

        DB::table('drivers')->where('id', $driverId)->update([
            'profile_photo_path' => $path,
            'updated_at' => now(),
        ]);

        if ($currentPath !== '' && $currentPath !== $path && Storage::disk('public')->exists($currentPath)) {
            Storage::disk('public')->delete($currentPath);
        }

        return response()->json([
            'ok' => true,
            'profile_photo_url' => $this->driverProfilePhotoUrl($path),
        ]);
    }

    public function apiSetAvailability(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $validated = $request->validate([
            'is_online' => ['required', 'boolean'],
        ]);

        $driver = $auth['driver'];
        $driverId = (int) $driver->id;
        $nextOnline = (bool) $validated['is_online'];

        if (! $nextOnline && (bool) ($driver->is_busy ?? false)) {
            return response()->json(['message' => 'Finalize a corrida atual antes de ficar offline.'], 422);
        }

        DB::table('drivers')->where('id', $driverId)->update([
            'is_online' => $nextOnline,
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'is_online' => $nextOnline,
        ]);
    }

    public function apiAvailableRuns(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        if (! (bool) ($auth['driver']->is_online ?? false)) {
            return response()->json([
                'ok' => true,
                'runs' => [],
            ]);
        }

        $driverId = (int) $auth['driver']->id;
        $rows = DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->leftJoin('restaurants as res', 'res.slug', '=', 'run.restaurant_slug')
            ->where('run.restaurant_slug', $slug)
            ->where('run.status', 'offered')
            ->whereNull('run.driver_id')
            // Se o admin atribuiu manualmente, só o driver escolhido vê a oferta.
            ->where(function ($q) use ($driverId): void {
                $q->whereNull('ord.assigned_driver_id')
                    ->orWhere('ord.assigned_driver_id', $driverId);
            })
            ->orderBy('run.created_at')
            ->limit(20)
            ->get([
                'run.id',
                'run.order_number',
                'run.customer_address',
                'run.customer_latitude',
                'run.customer_longitude',
                'run.created_at',
                'ord.total',
                'ord.delivery_fee',
                'ord.customer_name',
                'ord.customer_phone',
                'res.name as restaurant_name',
            ]);

        return response()->json([
            'ok' => true,
            'runs' => $rows->map(fn (object $run): array => [
                'id' => (string) $run->id,
                'order_number' => (int) ($run->order_number ?? 0),
                'customer_name' => (string) ($run->customer_name ?? 'Cliente'),
                'customer_address' => (string) ($run->customer_address ?? ''),
                'customer_latitude' => $run->customer_latitude !== null ? (float) $run->customer_latitude : null,
                'customer_longitude' => $run->customer_longitude !== null ? (float) $run->customer_longitude : null,
                'total' => (float) ($run->total ?? 0),
                'restaurant_name' => (string) ($run->restaurant_name ?? 'Restaurante'),
                'offer_expires_at' => Carbon::parse((string) $run->created_at)->addSeconds((int) config('deliveryos.driver.offer_ttl_seconds', 120))->toIso8601String(),
                'estimated_earning' => $this->estimateEarning((float) ($run->delivery_fee ?? 0)),
            ])->values(),
        ]);
    }

    public function apiCurrentRun(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;
        $run = DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->leftJoin('restaurants as res', 'res.slug', '=', 'run.restaurant_slug')
            ->where('run.restaurant_slug', $slug)
            ->where('run.driver_id', $driverId)
            ->whereIn('run.status', ['accepted', 'in_transit'])
            ->orderByDesc('run.updated_at')
            ->first([
                'run.id',
                'run.order_number',
                'run.status',
                'run.customer_address',
                'run.customer_latitude',
                'run.customer_longitude',
                'run.started_at',
                'run.accepted_at',
                'ord.total',
                'ord.delivery_fee',
                'ord.customer_name',
                'ord.customer_phone',
                'res.name as restaurant_name',
            ]);

        if (! $run) {
            return response()->json(['ok' => true, 'run' => null]);
        }

        $latestLocation = app(DeliveryTrackingService::class)->latestLocation((string) $run->id);
        $distanceKm = null;
        $etaMinutes = null;

        if ($latestLocation && $run->customer_latitude !== null && $run->customer_longitude !== null) {
            $tracking = app(DeliveryTrackingService::class);
            $distanceKm = $tracking->distanceKm(
                (float) $latestLocation->latitude,
                (float) $latestLocation->longitude,
                (float) $run->customer_latitude,
                (float) $run->customer_longitude,
            );

            $etaMinutes = app(MapboxService::class)->estimateEtaMinutes(
                (float) $latestLocation->latitude,
                (float) $latestLocation->longitude,
                (float) $run->customer_latitude,
                (float) $run->customer_longitude,
            );
        }

        return response()->json([
            'ok' => true,
            'run' => [
                'id' => (string) $run->id,
                'order_number' => (int) ($run->order_number ?? 0),
                'status' => (string) $run->status,
                'customer_name' => (string) ($run->customer_name ?? 'Cliente'),
                'customer_phone' => (string) ($run->customer_phone ?? ''),
                'restaurant_name' => (string) ($run->restaurant_name ?? 'Restaurante'),
                'customer_address' => (string) ($run->customer_address ?? ''),
                'customer_latitude' => $run->customer_latitude !== null ? (float) $run->customer_latitude : null,
                'customer_longitude' => $run->customer_longitude !== null ? (float) $run->customer_longitude : null,
                'accepted_at' => (string) ($run->accepted_at ?? ''),
                'started_at' => (string) ($run->started_at ?? ''),
                'total' => (float) ($run->total ?? 0),
                'estimated_earning' => $this->estimateEarning((float) ($run->delivery_fee ?? 0)),
                'distance_km' => $distanceKm,
                'eta_minutes' => $etaMinutes,
                'latest_location' => $latestLocation ? [
                    'latitude' => (float) $latestLocation->latitude,
                    'longitude' => (float) $latestLocation->longitude,
                    'recorded_at' => (string) $latestLocation->recorded_at,
                ] : null,
            ],
        ]);
    }

    public function apiHistory(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;

        $rows = DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->leftJoin('restaurants as res', 'res.slug', '=', 'run.restaurant_slug')
            ->where('run.restaurant_slug', $slug)
            ->where('run.driver_id', $driverId)
            ->where('run.status', 'completed')
            ->orderByDesc('run.completed_at')
            ->limit(80)
            ->get([
                'run.id',
                'run.order_number',
                'run.completed_at',
                'run.accepted_at',
                'run.started_at',
                'run.customer_address',
                'run.customer_latitude',
                'run.customer_longitude',
                'ord.customer_name',
                'ord.delivery_fee',
                'ord.total',
                'res.name as restaurant_name',
            ]);

        $tracking = app(DeliveryTrackingService::class);

        return response()->json([
            'ok' => true,
            'items' => $rows->map(function (object $row) use ($tracking): array {
                $points = DB::table('driver_location_points')
                    ->where('delivery_run_id', (string) $row->id)
                    ->orderBy('recorded_at')
                    ->get(['latitude', 'longitude', 'recorded_at']);

                $distance = 0.0;
                $prev = null;
                foreach ($points as $point) {
                    if ($prev) {
                        $distance += $tracking->distanceKm(
                            (float) $prev->latitude,
                            (float) $prev->longitude,
                            (float) $point->latitude,
                            (float) $point->longitude,
                        );
                    }
                    $prev = $point;
                }

                $start = filled($row->started_at) ? Carbon::parse((string) $row->started_at) : null;
                $end = filled($row->completed_at) ? Carbon::parse((string) $row->completed_at) : null;
                $durationMin = ($start && $end && $end->greaterThan($start)) ? $start->diffInMinutes($end) : null;

                return [
                    'run_id' => (string) $row->id,
                    'order_number' => (int) ($row->order_number ?? 0),
                    'restaurant_name' => (string) ($row->restaurant_name ?? 'Restaurante'),
                    'customer_name' => (string) ($row->customer_name ?? 'Cliente'),
                    'customer_address' => (string) ($row->customer_address ?? ''),
                    'completed_at' => (string) ($row->completed_at ?? ''),
                    'time_human' => filled($row->completed_at) ? Carbon::parse((string) $row->completed_at)->diffForHumans() : 'agora',
                    'distance_km' => round($distance, 2),
                    'duration_min' => $durationMin,
                    'earning' => $this->estimateEarning((float) ($row->delivery_fee ?? 0)),
                    'total' => (float) ($row->total ?? 0),
                ];
            })->values(),
        ]);
    }

    public function apiEarnings(Request $request, string $slug): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;

        $completedToday = DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->where('run.restaurant_slug', $slug)
            ->where('run.driver_id', $driverId)
            ->where('run.status', 'completed')
            ->whereDate('run.completed_at', today())
            ->get(['ord.delivery_fee']);

        $todayEarning = round((float) $completedToday->sum(fn ($r) => $this->estimateEarning((float) ($r->delivery_fee ?? 0))), 2);

        $daily = [];
        $labels = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = today()->subDays($i);
            $labels[] = $day->locale('pt_BR')->shortDayName;
            $rows = DB::table('delivery_runs as run')
                ->join('orders as ord', 'ord.id', '=', 'run.order_id')
                ->where('run.restaurant_slug', $slug)
                ->where('run.driver_id', $driverId)
                ->where('run.status', 'completed')
                ->whereDate('run.completed_at', $day)
                ->get(['ord.delivery_fee']);

            $daily[] = round((float) $rows->sum(fn ($r) => $this->estimateEarning((float) ($r->delivery_fee ?? 0))), 2);
        }

        $weekTotal = round((float) array_sum($daily), 2);

        return response()->json([
            'ok' => true,
            'today' => [
                'earning' => $todayEarning,
                'rides' => (int) $completedToday->count(),
            ],
            'week' => [
                'labels' => $labels,
                'values' => $daily,
                'total' => $weekTotal,
            ],
            'available_balance' => $weekTotal,
        ]);
    }

    public function apiAcceptRun(Request $request, string $slug, string $runId): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;
        if (! (bool) ($auth['driver']->is_online ?? false)) {
            return response()->json(['message' => 'Fique online para aceitar corridas.'], 422);
        }

        $updated = DB::table('delivery_runs')
            ->where('id', $runId)
            ->where('restaurant_slug', $slug)
            ->where('status', 'offered')
            ->whereNull('driver_id')
            ->update([
                'driver_id' => $driverId,
                'status' => 'accepted',
                'accepted_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return response()->json(['message' => 'Corrida indisponivel para aceite.'], 422);
        }

        $run = DB::table('delivery_runs')->where('id', $runId)->first(['order_id', 'order_number']);
        if ($run) {
            DB::table('orders')->where('id', (string) $run->order_id)->update([
                'driver_id' => $driverId,
                'driver_name' => (string) $auth['driver']->name,
                'delivery_run_id' => $runId,
                'updated_at' => now(),
            ]);
        }

        DB::table('drivers')->where('id', $driverId)->update([
            'is_online' => true,
            'is_busy' => true,
            'updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function apiStartRun(Request $request, string $slug, string $runId): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;

        $run = DB::table('delivery_runs')
            ->where('id', $runId)
            ->where('restaurant_slug', $slug)
            ->where('driver_id', $driverId)
            ->first(['id', 'status', 'order_id']);

        if (! $run || ! in_array((string) $run->status, ['accepted', 'in_transit'], true)) {
            return response()->json(['message' => 'Corrida nao pode ser iniciada.'], 422);
        }

        DB::table('delivery_runs')->where('id', $runId)->update([
            'status' => 'in_transit',
            'started_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('orders')->where('id', (string) $run->order_id)->update([
            'status' => 'saiu',
            'updated_at' => now(),
        ]);

        $orderRow = DB::table('orders')
            ->where('id', (string) $run->order_id)
            ->first(['id', 'restaurant_slug', 'order_number', 'customer_phone', 'order_type', 'status']);
        if ($orderRow) {
            $this->sendDriverTriggeredOrderWhatsapp(
                slug: $slug,
                orderRow: $orderRow,
                status: 'saiu'
            );
        }

        return response()->json(['ok' => true]);
    }

    public function apiRunLocation(Request $request, string $slug, string $runId): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0', 'max:240'],
            'heading' => ['nullable', 'integer', 'min:0', 'max:360'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $driverId = (int) $auth['driver']->id;

        $run = DB::table('delivery_runs')
            ->where('id', $runId)
            ->where('restaurant_slug', $slug)
            ->where('driver_id', $driverId)
            ->first(['id', 'status', 'customer_latitude', 'customer_longitude', 'customer_address']);

        if (! $run || ! in_array((string) $run->status, ['accepted', 'in_transit'], true)) {
            return response()->json(['message' => 'Corrida nao esta ativa para localizacao.'], 422);
        }

        DB::table('driver_location_points')->insert([
            'delivery_run_id' => $runId,
            'driver_id' => $driverId,
            'restaurant_slug' => $slug,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'speed_kmh' => isset($validated['speed_kmh']) ? (float) $validated['speed_kmh'] : null,
            'heading' => isset($validated['heading']) ? (int) $validated['heading'] : null,
            'accuracy_m' => isset($validated['accuracy_m']) ? (float) $validated['accuracy_m'] : null,
            'recorded_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('delivery_runs')->where('id', $runId)->update([
            'status' => 'in_transit',
            'started_at' => DB::raw('COALESCE(started_at, NOW())'),
            'last_location_at' => now(),
            'updated_at' => now(),
        ]);

        $distanceKm = null;
        $etaMinutes = null;
        $targetLatitude = $run->customer_latitude !== null ? (float) $run->customer_latitude : null;
        $targetLongitude = $run->customer_longitude !== null ? (float) $run->customer_longitude : null;

        if (($targetLatitude === null || $targetLongitude === null) && filled($run->customer_address)) {
            $coords = app(MapboxService::class)->geocodeAddress((string) $run->customer_address);
            $targetLatitude = $coords['latitude'] ?? null;
            $targetLongitude = $coords['longitude'] ?? null;

            if ($targetLatitude !== null && $targetLongitude !== null) {
                DB::table('delivery_runs')->where('id', $runId)->update([
                    'customer_latitude' => $targetLatitude,
                    'customer_longitude' => $targetLongitude,
                    'updated_at' => now(),
                ]);
            }
        }

        if ($targetLatitude !== null && $targetLongitude !== null) {
            $tracking = app(DeliveryTrackingService::class);
            $distanceKm = $tracking->distanceKm(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) $targetLatitude,
                (float) $targetLongitude,
            );

            $etaMinutes = app(MapboxService::class)->estimateEtaMinutes(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) $targetLatitude,
                (float) $targetLongitude,
            );
        }

        return response()->json([
            'ok' => true,
            'distance_km' => $distanceKm,
            'eta_minutes' => $etaMinutes,
        ]);
    }

    public function apiCompleteRun(Request $request, string $slug, string $runId): JsonResponse
    {
        $auth = $this->authenticateDriver($request, $slug);
        if (! $auth) {
            return response()->json(['message' => 'Nao autorizado.'], 401);
        }

        $driverId = (int) $auth['driver']->id;

        $run = DB::table('delivery_runs')
            ->where('id', $runId)
            ->where('restaurant_slug', $slug)
            ->where('driver_id', $driverId)
            ->first(['id', 'status', 'order_id']);

        if (! $run || ! in_array((string) $run->status, ['accepted', 'in_transit'], true)) {
            return response()->json(['message' => 'Corrida nao pode ser finalizada.'], 422);
        }

        DB::table('delivery_runs')->where('id', $runId)->update([
            'status' => 'completed',
            'completed_at' => now(),
            'tracking_expires_at' => now()->addHours((int) config('deliveryos.tracking.link_post_delivery_hours', 6)),
            'updated_at' => now(),
        ]);

        DB::table('orders')->where('id', (string) $run->order_id)->update([
            'status' => 'entregue',
            'updated_at' => now(),
        ]);

        DB::table('drivers')->where('id', $driverId)->update([
            'is_online' => (bool) config('deliveryos.driver.keep_online_after_run', true),
            'is_busy' => false,
            'trips_today' => DB::raw('trips_today + 1'),
            'updated_at' => now(),
        ]);

        $orderRow = DB::table('orders')
            ->where('id', (string) $run->order_id)
            ->first(['id', 'restaurant_slug', 'order_number', 'customer_phone', 'order_type', 'status', 'customer_name']);
        if ($orderRow) {
            $this->sendDriverTriggeredOrderWhatsapp(
                slug: $slug,
                orderRow: $orderRow,
                status: 'entregue'
            );

            $this->sendDriverTriggeredReviewRequest(
                slug: $slug,
                orderRow: $orderRow
            );
        }

        return response()->json(['ok' => true]);
    }

    private function sendDriverTriggeredOrderWhatsapp(string $slug, object $orderRow, string $status): void
    {
        $rawPhone = preg_replace('/\D+/', '', (string) ($orderRow->customer_phone ?? '')) ?: '';
        if ($rawPhone === '' || ! in_array($status, ['saiu', 'entregue'], true)) {
            return;
        }

        $defaults = [
            'notifications' => [
                'whatsapp' => false,
            ],
        ];
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $notifications = is_string($advanced?->notifications)
            ? (json_decode($advanced->notifications, true) ?: [])
            : [];
        $whatsappEnabled = (bool) (($notifications['whatsapp'] ?? $defaults['notifications']['whatsapp']) ?: false);
        if (! $whatsappEnabled) {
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

        $restaurantName = (string) (DB::table('restaurants')->where('slug', $slug)->value('name') ?: 'Restaurante');
        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);

        $trackingUrl = null;
        if ($status === 'saiu' && (string) ($orderRow->order_type ?? 'delivery') === 'delivery') {
            $run = DB::table('delivery_runs')
                ->where('restaurant_slug', $slug)
                ->where('order_id', (string) $orderRow->id)
                ->first(['tracking_token', 'order_number']);
            if ($run && filled($run->tracking_token)) {
                $trackingUrl = app(DeliveryTrackingService::class)->trackingUrl(
                    $slug,
                    (int) ($run->order_number ?: (int) ($orderRow->order_number ?? 0)),
                    (string) $run->tracking_token
                );
            }
        }

        $result = $whats->sendOrderStatusUpdate(
            restaurantName: $restaurantName,
            orderNumber: (int) ($orderRow->order_number ?? 0),
            status: $status,
            rawPhone: $rawPhone,
            instanceName: $instance,
            trackingUrl: $trackingUrl,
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
    }

    private function sendDriverTriggeredReviewRequest(string $slug, object $orderRow): void
    {
        $rawPhone = preg_replace('/\D+/', '', (string) ($orderRow->customer_phone ?? '')) ?: '';
        if ($rawPhone === '') {
            return;
        }

        $defaults = [
            'notifications' => [
                'whatsapp' => false,
            ],
        ];
        $advanced = DB::table('restaurant_settings')->where('restaurant_slug', $slug)->first();
        $notifications = is_string($advanced?->notifications)
            ? (json_decode($advanced->notifications, true) ?: [])
            : [];
        $whatsappEnabled = (bool) (($notifications['whatsapp'] ?? $defaults['notifications']['whatsapp']) ?: false);
        if (! $whatsappEnabled) {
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

        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);
        $instance = $whats->instanceNameForRestaurant($slug);
        $restaurantName = (string) (DB::table('restaurants')->where('slug', $slug)->value('name') ?: 'Restaurante');
        $orderNumber = (int) ($orderRow->order_number ?? 0);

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

        try {
            DB::table('order_whatsapp_review_flows')->updateOrInsert(
                [
                    'order_id' => (string) $orderRow->id,
                    'phone' => $rawPhone,
                ],
                [
                    'restaurant_slug' => $slug,
                    'order_number' => $orderNumber,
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
                    'created_at' => now(),
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Falha ao registrar flow de avaliacao via motoboy.', [
                'restaurant_slug' => $slug,
                'order_id' => (string) $orderRow->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array{driver:object,session:object}|null
     */
    private function authenticateDriver(Request $request, string $slug): ?array
    {
        $token = trim((string) ($request->bearerToken() ?? ''));
        if ($token === '') {
            $token = trim((string) ($request->header('X-Driver-Token') ?? ''));
        }
        if ($token === '') {
            $token = trim((string) ($request->input('driver_token') ?? ''));
        }

        if ($token === '') {
            return null;
        }

        $tokenHash = hash('sha256', $token);

        $session = DB::table('driver_sessions')
            ->where('restaurant_slug', $slug)
            ->where('token_hash', $tokenHash)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return null;
        }

        $driver = DB::table('drivers')
            ->where('id', (int) $session->driver_id)
            ->where('restaurant_slug', $slug)
            ->first();

        if (! $driver) {
            return null;
        }

        DB::table('driver_sessions')->where('id', (int) $session->id)->update([
            'last_seen_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'driver' => $driver,
            'session' => $session,
        ];
    }

    private function driverProfilePhotoUrl(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        $baseUrl = rtrim(request()->getSchemeAndHttpHost().request()->getBaseUrl(), '/');

        return $baseUrl.'/storage/'.ltrim($path, '/');
    }
}
