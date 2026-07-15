<?php

namespace App\Services\Payments;

/**
 * Resultado imutável de uma tentativa de criar payment intent.
 */
class PaymentIntentResult
{
    public function __construct(
        public readonly string $state,          // ok | skipped | error
        public readonly ?string $id = null,
        public readonly ?string $provider = null,
        public readonly ?string $status = null,
        public readonly ?string $qrCode = null,
        public readonly ?string $qrCodeImage = null,
        public readonly ?string $checkoutUrl = null,
        public readonly mixed $expiresAt = null,
        public readonly ?string $reason = null,
        public readonly ?array $brick = null,
    ) {}

    public static function ok(string $id, string $provider, string $status, ?string $qrCode = null, ?string $qrCodeImage = null, ?string $checkoutUrl = null, mixed $expiresAt = null, ?array $brick = null): self
    {
        return new self(state: 'ok', id: $id, provider: $provider, status: $status, qrCode: $qrCode, qrCodeImage: $qrCodeImage, checkoutUrl: $checkoutUrl, expiresAt: $expiresAt, brick: $brick);
    }

    public static function skipped(string $reason): self
    {
        return new self(state: 'skipped', reason: $reason);
    }

    public static function error(string $reason): self
    {
        return new self(state: 'error', reason: $reason);
    }

    public function wasCreated(): bool
    {
        return $this->state === 'ok';
    }

    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'id' => $this->id,
            'provider' => $this->provider,
            'status' => $this->status,
            'qr_code' => $this->qrCode,
            'qr_code_image' => $this->qrCodeImage,
            'checkout_url' => $this->checkoutUrl,
            'brick' => $this->brick,
            'expires_at' => $this->expiresAt instanceof \DateTimeInterface
                ? $this->expiresAt->format('c')
                : $this->expiresAt,
            'reason' => $this->reason,
        ];
    }
}
