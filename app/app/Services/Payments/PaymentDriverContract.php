<?php

namespace App\Services\Payments;

interface PaymentDriverContract
{
    /**
     * Identificador estável do provider (usado como coluna provider em payment_intents).
     */
    public static function providerId(): string;

    /**
     * Cria uma intent junto ao provedor externo.
     *
     * @return array{
     *   status: string,
     *   external_id?: ?string,
     *   qr_code?: ?string,
     *   qr_code_image?: ?string,
     *   checkout_url?: ?string,
     *   expires_at?: \DateTimeInterface|\Illuminate\Support\Carbon|string|null,
     *   payload?: array<string,mixed>,
     *   raw?: array<string,mixed>|null,
     * }
     */
    public function create(object $order, string $paymentMethod): array;
}
