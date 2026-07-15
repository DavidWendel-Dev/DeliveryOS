<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SupabaseClient
{
    public function __construct(
        private readonly ?string $url = null,
        private readonly ?string $key = null,
        private readonly string $schema = 'public',
    ) {
    }

    public function configured(): bool
    {
        return filled($this->baseUrl()) && filled($this->apiKey());
    }

    public function select(string $table, array $query = []): array
    {
        if (! $this->configured()) {
            return [];
        }

        return $this->request('get', "/rest/v1/{$table}", $query)->json();
    }

    private function request(string $method, string $path, array $query = []): Response
    {
        $request = Http::withHeaders([
            'apikey' => $this->apiKey(),
            'Authorization' => 'Bearer '.$this->apiKey(),
            'Accept-Profile' => $this->schemaName(),
            'Content-Profile' => $this->schemaName(),
        ])->acceptJson();

        return $request->{$method}(rtrim($this->baseUrl(), '/').$path, $query)->throw();
    }

    private function baseUrl(): ?string
    {
        return $this->url ?? config('services.supabase.url');
    }

    private function apiKey(): ?string
    {
        return $this->key ?? config('services.supabase.key');
    }

    private function schemaName(): string
    {
        return $this->schema ?: config('services.supabase.schema', 'public');
    }
}
