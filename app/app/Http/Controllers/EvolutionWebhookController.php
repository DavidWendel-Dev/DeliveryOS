<?php

namespace App\Http\Controllers;

use App\Services\EvolutionWhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EvolutionWebhookController extends Controller
{
    public function receive(Request $request): JsonResponse
    {
        $secret = trim((string) config('services.evolution_whatsapp.webhook_secret', ''));
        if ($secret !== '') {
            $received = trim((string) ($request->header('x-evolution-secret') ?? ''));
            if (! hash_equals($secret, $received)) {
                return response()->json(['ok' => false, 'message' => 'forbidden'], 403);
            }
        }

        $payload = $request->all();
        $instanceName = $this->extractInstanceName($payload);
        if (blank($instanceName)) {
            return response()->json(['ok' => true, 'ignored' => 'instance_missing']);
        }

        $slug = $this->slugFromInstance((string) $instanceName);
        if (blank($slug)) {
            return response()->json(['ok' => true, 'ignored' => 'instance_not_mapped']);
        }

        $messages = $this->extractIncomingMessages($payload);
        foreach ($messages as $message) {
            $this->handleIncomingReviewMessage(
                slug: (string) $slug,
                instanceName: (string) $instanceName,
                phone: (string) ($message['phone'] ?? ''),
                text: (string) ($message['text'] ?? ''),
            );
        }

        return response()->json(['ok' => true, 'processed' => count($messages)]);
    }

    private function handleIncomingReviewMessage(string $slug, string $instanceName, string $phone, string $text): void
    {
        $normalizedPhone = $this->normalizePhone($phone);
        if (blank(trim($text))) {
            return;
        }

        $baseFlowQuery = DB::table('order_whatsapp_review_flows')
            ->where('restaurant_slug', $slug)
            ->whereIn('status', ['awaiting_rating', 'awaiting_comment'])
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });

        $flow = null;
        if (filled($normalizedPhone)) {
            $flow = (clone $baseFlowQuery)
                ->where('phone', $normalizedPhone)
                ->orderByDesc('id')
                ->first();
        }

        if (! $flow) {
            $recentFlows = (clone $baseFlowQuery)
                ->where('instance_name', $instanceName)
                ->where('requested_at', '>=', now()->subHours(6))
                ->orderByDesc('id');

            $ratingHint = $this->extractRating($text);
            if ($ratingHint !== null) {
                $flow = (clone $recentFlows)
                    ->where('status', 'awaiting_rating')
                    ->first();
            }

            if (! $flow) {
                $flow = (clone $recentFlows)
                    ->where('status', 'awaiting_comment')
                    ->first();
            }

            if (! $flow) {
                $flow = (clone $recentFlows)->first();
            }

            if ($flow) {
                $normalizedPhone = (string) ($flow->phone ?? '');
            }
        }

        if (! $flow) {
            Log::info('Webhook WhatsApp sem fluxo correspondente.', [
                'restaurant_slug' => $slug,
                'instance' => $instanceName,
                'phone' => $normalizedPhone,
                'text' => mb_substr(trim($text), 0, 60),
            ]);

            return;
        }

        Log::info('Webhook WhatsApp associado a fluxo.', [
            'restaurant_slug' => $slug,
            'instance' => $instanceName,
            'flow_id' => $flow->id,
            'flow_order_number' => $flow->order_number,
            'flow_status' => $flow->status,
            'phone' => $normalizedPhone,
        ]);

        /** @var EvolutionWhatsAppService $whats */
        $whats = app(EvolutionWhatsAppService::class);

        if ((string) $flow->status === 'awaiting_rating') {
            $rating = $this->extractRating($text);
            Log::info('Webhook WhatsApp rating parse.', [
                'flow_id' => $flow->id,
                'raw_text' => $text,
                'rating' => $rating,
            ]);
            if ($rating === null) {
                $whats->sendTextMessage(
                    rawPhone: $normalizedPhone,
                    text: 'Para avaliar, responda somente com uma nota de 1 a 5. Exemplo: 5',
                    instanceName: $instanceName,
                );

                return;
            }

            $reviewId = DB::table('reviews')->insertGetId([
                'restaurant_slug' => $slug,
                'customer_name' => (string) ($flow->customer_name ?: 'Cliente'),
                'rating' => $rating,
                'comment' => null,
                'food_score' => $rating,
                'delivery_score' => $rating,
                'packaging_score' => $rating,
                'service_score' => $rating,
                'needs_attention' => $rating <= 3,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('order_whatsapp_review_flows')
                ->where('id', $flow->id)
                ->update([
                    'status' => 'awaiting_comment',
                    'rating' => $rating,
                    'review_id' => $reviewId,
                    'rated_at' => now(),
                    'updated_at' => now(),
                ]);

            Log::info('Webhook WhatsApp rating salvo.', [
                'flow_id' => $flow->id,
                'review_id' => $reviewId,
                'rating' => $rating,
            ]);

            DB::table('restaurant_activities')->insert([
                'restaurant_slug' => $slug,
                'message' => "Nova avaliacao {$rating}⭐ via WhatsApp no pedido #".((string) ($flow->order_number ?? '-')),
                'color' => $rating <= 3 ? 'var(--red)' : 'var(--green)',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $whats->sendTextMessage(
                rawPhone: $normalizedPhone,
                text: 'Obrigado! Se quiser, responda com um comentario sobre sua experiencia. Se preferir pular, envie 0.',
                instanceName: $instanceName,
            );

            return;
        }

        $comment = trim($text);
        $skipComment = in_array($this->normalizeText($comment), ['0', 'nao', 'nao.', 'não', 'nao quero', 'sem comentario', 'sem comentário', 'pular', 'skip'], true);
        $reviewId = (int) ($flow->review_id ?? 0);

        if (! $skipComment && $reviewId > 0) {
            DB::table('reviews')->where('id', $reviewId)->update([
                'comment' => mb_substr($comment, 0, 1500),
                'updated_at' => now(),
            ]);
        }

        DB::table('order_whatsapp_review_flows')
            ->where('id', $flow->id)
            ->update([
                'status' => 'completed',
                'comment' => $skipComment ? null : mb_substr($comment, 0, 1500),
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        $whats->sendTextMessage(
            rawPhone: $normalizedPhone,
            text: 'Perfeito, muito obrigado pelo feedback! 💛',
            instanceName: $instanceName,
        );
    }

    private function extractIncomingMessages(array $payload): array
    {
        $nodes = [];
        $this->collectMessageNodes($payload, $nodes);

        $messages = [];
        foreach ($nodes as $node) {
            $fromMe = (bool) data_get($node, 'key.fromMe', false);
            if ($fromMe) {
                continue;
            }

            $remoteJid = (string) data_get($node, 'key.remoteJid', '');
            if ($remoteJid === '' || Str::contains($remoteJid, '@g.us') || Str::contains($remoteJid, '@broadcast')) {
                continue;
            }

            $text = trim((string) ($this->extractText(data_get($node, 'message')) ?? ''));
            if ($text === '') {
                continue;
            }

            $phone = $this->normalizePhone($remoteJid);
            $messages[] = [
                'phone' => $phone,
                'text' => $text,
            ];
        }

        return $messages;
    }

    private function collectMessageNodes(mixed $node, array &$collector): void
    {
        if (! is_array($node)) {
            return;
        }

        if (isset($node['key']) && is_array($node['key']) && isset($node['message']) && is_array($node['message'])) {
            $collector[] = $node;
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $this->collectMessageNodes($value, $collector);
            }
        }
    }

    private function extractText(mixed $message): ?string
    {
        if (! is_array($message)) {
            return null;
        }

        return $message['conversation']
            ?? ($message['extendedTextMessage']['text'] ?? null)
            ?? ($message['imageMessage']['caption'] ?? null)
            ?? ($message['videoMessage']['caption'] ?? null);
    }

    private function extractInstanceName(array $payload): ?string
    {
        $value = $payload['instance']
            ?? ($payload['instanceName'] ?? null)
            ?? ($payload['data']['instance'] ?? null)
            ?? ($payload['data']['instanceName'] ?? null)
            ?? ($payload['instance']['instanceName'] ?? null)
            ?? ($payload['sender']['instance'] ?? null);

        if (is_array($value)) {
            $value = $value['instanceName'] ?? $value['name'] ?? $value['instance'] ?? null;
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function slugFromInstance(string $instanceName): ?string
    {
        $prefix = (string) config('services.evolution_whatsapp.instance_prefix', 'deliveryos_');
        $normalized = trim($instanceName);
        if ($normalized === '') {
            return null;
        }

        if ($prefix !== '' && Str::startsWith($normalized, $prefix)) {
            $normalized = (string) Str::after($normalized, $prefix);
        }

        if ($normalized === '') {
            return null;
        }

        $direct = DB::table('restaurants')->where('slug', $normalized)->exists();
        if ($direct) {
            return $normalized;
        }

        $hyphenSlug = str_replace('_', '-', $normalized);
        if ($hyphenSlug !== $normalized && DB::table('restaurants')->where('slug', $hyphenSlug)->exists()) {
            return $hyphenSlug;
        }

        return $normalized;
    }

    private function extractRating(string $value): ?int
    {
        if (preg_match('/^\s*([1-5])(?:\s*[⭐★]*)\s*$/u', $value, $matches) !== 1) {
            return null;
        }

        $rating = (int) ($matches[1] ?? 0);

        return $rating >= 1 && $rating <= 5 ? $rating : null;
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        if (blank($digits)) {
            return '';
        }

        if (Str::contains($value, '@')) {
            $digits = preg_replace('/\D+/', '', Str::before($value, '@')) ?: '';
        }

        if (Str::startsWith($digits, '55') && strlen($digits) >= 12) {
            $digits = (string) substr($digits, 2);
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return $digits;
        }

        return '';
    }

    private function normalizeText(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->toString();
    }
}
