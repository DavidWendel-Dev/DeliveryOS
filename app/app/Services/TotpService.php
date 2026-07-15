<?php

namespace App\Services;

/**
 * Implementação nativa de TOTP (RFC 6238) compatível com Google Authenticator,
 * 1Password, Authy, Microsoft Authenticator, etc.
 *
 * Não depende de biblioteca externa — usa apenas hash_hmac('sha1') e base32.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const DIGITS = 6;
    private const PERIOD = 30;
    private const WINDOW = 2; // aceita ±60s (janela total de 150s) — tolera relógio dessincronizado

    /**
     * Gera um segredo aleatório de 20 bytes codificado em base32 (32 caracteres).
     */
    public function generateSecret(): string
    {
        $bytes = random_bytes(20);
        return $this->base32Encode($bytes);
    }

    /**
     * URL otpauth:// para gerar QR code no app autenticador.
     */
    public function otpauthUrl(string $secret, string $accountName, string $issuer): string
    {
        $label = rawurlencode($issuer.':'.$accountName);
        $params = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ]);
        return "otpauth://totp/{$label}?{$params}";
    }

    /**
     * Verifica se o código informado é válido para o segredo dado.
     * Considera janela de tolerância de ±30s (relógio dessincronizado).
     */
    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $timestamp = time();
        for ($offset = -self::WINDOW; $offset <= self::WINDOW; $offset++) {
            $counter = intdiv($timestamp, self::PERIOD) + $offset;
            if (hash_equals($this->hotp($secret, $counter), $code)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Gera 8 códigos de recuperação (formato XXXX-XXXX).
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $part1 = strtoupper(bin2hex(random_bytes(2)));
            $part2 = strtoupper(bin2hex(random_bytes(2)));
            $codes[] = "{$part1}-{$part2}";
        }
        return $codes;
    }

    /**
     * URL para gerar QR code (usa serviço público do QR Server, sem dependência).
     */
    public function qrCodeUrl(string $otpauthUrl, int $size = 220): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size='.$size.'x'.$size
            .'&margin=0&data='.rawurlencode($otpauthUrl);
    }

    // ─── Interno ──────────────────────────────────────────────────────────

    private function hotp(string $secret, int $counter): string
    {
        $binaryKey = $this->base32Decode($secret);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $binaryKey, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        $code = $truncated % (10 ** self::DIGITS);
        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $binary): string
    {
        if ($binary === '') return '';
        $binaryLen = strlen($binary);
        $bits = '';
        for ($i = 0; $i < $binaryLen; $i++) {
            $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
        }
        $encoded = '';
        for ($i = 0; $i < strlen($bits); $i += 5) {
            $chunk = substr($bits, $i, 5);
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }
        return $encoded;
    }

    private function base32Decode(string $base32): string
    {
        $base32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $base32));
        if ($base32 === '') return '';
        $bits = '';
        $len = strlen($base32);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $base32[$i]);
            if ($pos === false) continue;
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $binary = '';
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $binary .= chr(bindec(substr($bits, $i, 8)));
        }
        return $binary;
    }
}
