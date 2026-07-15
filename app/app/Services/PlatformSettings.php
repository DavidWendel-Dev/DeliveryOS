<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Configurações globais da plataforma (chave-valor em platform_settings).
 * Suporta valores criptografados (tokens sensíveis) e cache em memória.
 */
class PlatformSettings
{
    private const CACHE_KEY = 'platform_settings:all';
    private const CACHE_TTL = 300; // 5 minutos

    /**
     * Obtém um valor por chave. Descriptografa automaticamente se necessário.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    /**
     * Salva um valor. Detecta pela flag is_encrypted na base se deve criptografar.
     */
    public static function set(string $key, mixed $value): void
    {
        $row = DB::table('platform_settings')->where('key', $key)->first();
        $isEncrypted = $row?->is_encrypted ?? false;

        $stored = $value === null ? null : (
            $isEncrypted ? Crypt::encryptString((string) $value) : (string) $value
        );

        DB::table('platform_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $stored, 'is_encrypted' => $isEncrypted, 'updated_at' => now()]
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Retorna todas as configs (com valores descriptografados).
     */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $rows = DB::table('platform_settings')->get();
            $out = [];
            foreach ($rows as $r) {
                if ($r->value === null || $r->value === '') {
                    $out[$r->key] = null;
                    continue;
                }
                if ($r->is_encrypted) {
                    try {
                        $out[$r->key] = Crypt::decryptString($r->value);
                    } catch (\Throwable $e) {
                        $out[$r->key] = null;
                    }
                } else {
                    $out[$r->key] = $r->value;
                }
            }
            return $out;
        });
    }

    /** Helpers tipados */
    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key);
        if ($v === null) return $default;
        return in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) (self::get($key) ?? $default);
    }

    public static function float(string $key, float $default = 0.0): float
    {
        return (float) (self::get($key) ?? $default);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
