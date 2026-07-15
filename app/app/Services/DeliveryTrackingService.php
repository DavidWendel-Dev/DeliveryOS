<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryTrackingService
{
    /**
     * @param  object  $orderRow
     */
    public function syncRunForOrderStatus(string $slug, object $orderRow, string $status): ?object
    {
        if ((string) ($orderRow->order_type ?? 'delivery') !== 'delivery') {
            return null;
        }

        if (! in_array($status, ['preparo', 'saiu', 'entregue'], true)) {
            return null;
        }

        $run = $this->ensureDeliveryRun($slug, $orderRow);
        if (! $run) {
            return null;
        }

        if ($status === 'saiu') {
            DB::table('delivery_runs')->where('id', $run->id)->update([
                'status' => 'in_transit',
                'started_at' => $run->started_at ?: now(),
                'updated_at' => now(),
            ]);
        }

        if ($status === 'entregue') {
            DB::table('delivery_runs')->where('id', $run->id)->update([
                'status' => 'completed',
                'completed_at' => now(),
                'tracking_expires_at' => now()->addHours((int) config('deliveryos.tracking.link_post_delivery_hours', 6)),
                'updated_at' => now(),
            ]);
        }

        return DB::table('delivery_runs')->where('id', $run->id)->first();
    }

    /**
     * @param  object  $orderRow
     */
    public function ensureDeliveryRun(string $slug, object $orderRow): ?object
    {
        if (! DB::getSchemaBuilder()->hasTable('delivery_runs')) {
            return null;
        }

        $existing = DB::table('delivery_runs')
            ->where('order_id', (string) $orderRow->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $runId = (string) Str::uuid();
        $trackingToken = Str::lower(Str::random(48));
        $deliveryAddress = (string) ($orderRow->delivery_address ?? '');
        $customerLat = null;
        $customerLng = null;

        if ($deliveryAddress !== '') {
            /** @var MapboxService $mapbox */
            $mapbox = app(MapboxService::class);
            $coords = $mapbox->geocodeAddress($deliveryAddress);
            $customerLat = $coords['latitude'] ?? null;
            $customerLng = $coords['longitude'] ?? null;
        }

        DB::table('delivery_runs')->insert([
            'id' => $runId,
            'restaurant_slug' => $slug,
            'order_id' => (string) $orderRow->id,
            'order_number' => (int) ($orderRow->order_number ?? 0),
            'driver_id' => null,
            'status' => 'offered',
            'customer_address' => $deliveryAddress !== '' ? $deliveryAddress : null,
            'customer_latitude' => $customerLat,
            'customer_longitude' => $customerLng,
            'tracking_token' => $trackingToken,
            'tracking_expires_at' => now()->addHours((int) config('deliveryos.tracking.link_ttl_hours', 24)),
            'accepted_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'last_location_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (DB::getSchemaBuilder()->hasColumn('orders', 'delivery_run_id')) {
            DB::table('orders')->where('id', (string) $orderRow->id)->update([
                'delivery_run_id' => $runId,
                'updated_at' => now(),
            ]);
        }

        return DB::table('delivery_runs')->where('id', $runId)->first();
    }

    public function trackingUrl(string $slug, int|string $orderNumber, string $token): string
    {
        return route('storefront.order.tracking.page', [
            'slug' => $slug,
            'orderNumber' => $orderNumber,
            'token' => $token,
        ]);
    }

    public function getTrackingContext(string $slug, int $orderNumber, string $token): ?object
    {
        return DB::table('delivery_runs as run')
            ->join('orders as ord', 'ord.id', '=', 'run.order_id')
            ->leftJoin('drivers as drv', 'drv.id', '=', 'run.driver_id')
            ->where('run.restaurant_slug', $slug)
            ->where('ord.order_number', $orderNumber)
            ->where('run.tracking_token', $token)
            ->select([
                'run.id',
                'run.status',
                'run.customer_latitude',
                'run.customer_longitude',
                'run.customer_address',
                'run.started_at',
                'run.completed_at',
                'run.last_location_at',
                'run.tracking_expires_at',
                'ord.order_number',
                'ord.status as order_status',
                'ord.total',
                'drv.name as driver_name',
                'drv.phone as driver_phone',
            ])
            ->first();
    }

    public function latestLocation(string $runId): ?object
    {
        return DB::table('driver_location_points')
            ->where('delivery_run_id', $runId)
            ->orderByDesc('recorded_at')
            ->first(['latitude', 'longitude', 'speed_kmh', 'heading', 'accuracy_m', 'recorded_at']);
    }

    public function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 2);
    }
}
