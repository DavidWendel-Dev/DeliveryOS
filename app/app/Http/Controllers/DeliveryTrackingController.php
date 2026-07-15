<?php

namespace App\Http\Controllers;

use App\Services\DeliveryTrackingService;
use App\Services\MapboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeliveryTrackingController extends Controller
{
    public function show(string $slug, int $orderNumber, string $token): View
    {
        $restaurant = DB::table('restaurants')->where('slug', $slug)->first(['name']);
        abort_if(! $restaurant, 404);

        $context = app(DeliveryTrackingService::class)->getTrackingContext($slug, $orderNumber, $token);
        abort_if(! $context, 404);

        return view('order-tracking', [
            'restaurantSlug' => $slug,
            'restaurantName' => (string) ($restaurant->name ?? 'Restaurante'),
            'orderNumber' => $orderNumber,
            'trackingToken' => $token,
            'mapboxToken' => (string) config('services.mapbox.access_token', ''),
            'liveUrl' => route('storefront.order.tracking.live', [
                'slug' => $slug,
                'orderNumber' => $orderNumber,
                'token' => $token,
            ]),
        ]);
    }

    public function live(Request $request, string $slug, int $orderNumber, string $token): JsonResponse
    {
        $tracking = app(DeliveryTrackingService::class);
        $context = $tracking->getTrackingContext($slug, $orderNumber, $token);

        if (! $context) {
            return response()->json(['message' => 'Link de acompanhamento invalido.'], 404);
        }

        if (filled($context->tracking_expires_at) && now()->greaterThan($context->tracking_expires_at)) {
            return response()->json(['message' => 'Link de acompanhamento expirado.'], 410);
        }

        $latest = $tracking->latestLocation((string) $context->id);
        $distanceKm = null;
        $etaMinutes = null;

        if (
            $latest
            && $context->customer_latitude !== null
            && $context->customer_longitude !== null
        ) {
            $distanceKm = $tracking->distanceKm(
                (float) $latest->latitude,
                (float) $latest->longitude,
                (float) $context->customer_latitude,
                (float) $context->customer_longitude,
            );

            $etaMinutes = app(MapboxService::class)->estimateEtaMinutes(
                (float) $latest->latitude,
                (float) $latest->longitude,
                (float) $context->customer_latitude,
                (float) $context->customer_longitude,
            );
        }

        return response()->json([
            'ok' => true,
            'order_number' => (int) ($context->order_number ?? 0),
            'order_status' => (string) ($context->order_status ?? 'novo'),
            'run_status' => (string) ($context->status ?? 'offered'),
            'driver_name' => (string) ($context->driver_name ?? ''),
            'driver_phone' => (string) ($context->driver_phone ?? ''),
            'customer_address' => (string) ($context->customer_address ?? ''),
            'customer_location' => [
                'latitude' => $context->customer_latitude !== null ? (float) $context->customer_latitude : null,
                'longitude' => $context->customer_longitude !== null ? (float) $context->customer_longitude : null,
            ],
            'driver_location' => $latest ? [
                'latitude' => (float) $latest->latitude,
                'longitude' => (float) $latest->longitude,
                'speed_kmh' => $latest->speed_kmh !== null ? (float) $latest->speed_kmh : null,
                'heading' => $latest->heading !== null ? (int) $latest->heading : null,
                'accuracy_m' => $latest->accuracy_m !== null ? (float) $latest->accuracy_m : null,
                'recorded_at' => (string) $latest->recorded_at,
            ] : null,
            'distance_km' => $distanceKm,
            'eta_minutes' => $etaMinutes,
            'updated_at' => now()->toIso8601String(),
        ]);
    }
}
