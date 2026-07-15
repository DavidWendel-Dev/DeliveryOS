<?php

namespace App\Services;

use App\Models\Restaurante;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FocusEmpresaService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.focus_nfe.base_url', 'https://api.focusnfe.com.br/v2'), '/');
    }

    /**
     * @param  array{certificado_base64?:string,senha_certificado?:string}  $options
     */
    public function syncEmpresa(Restaurante $restaurant, array $options = []): array
    {
        $token = $this->resolveToken();
        $payload = $this->buildPayload($restaurant, $options);

        $existing = $this->findByCnpj($token, (string) $payload['cnpj']);
        $empresaId = (int) ($restaurant->focus_empresa_id ?: ($existing['id'] ?? 0));
        $method = $empresaId > 0 ? 'PUT' : 'POST';
        $endpoint = $empresaId > 0 ? '/empresas/'.$empresaId : '/empresas';

        $response = Http::withBasicAuth($token, '')
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.focus_nfe.timeout', 20))
            ->send($method, $this->endpoint($endpoint), ['json' => $payload]);

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['raw' => $response->body()];
        }

        if (! $response->successful()) {
            $message = (string) ($body['mensagem'] ?? 'Falha ao sincronizar empresa na Focus NFe.');
            throw new \RuntimeException($message.' [HTTP '.$response->status().']');
        }

        return [
            'empresa_id' => (int) ($body['id'] ?? $empresaId),
            'client_app_id' => isset($body['client_app_id']) ? (int) $body['client_app_id'] : null,
            'payload' => $payload,
            'response' => $body,
            'method' => $method,
        ];
    }

    private function findByCnpj(string $token, string $cnpj): array
    {
        $response = Http::withBasicAuth($token, '')
            ->acceptJson()
            ->timeout((int) config('services.focus_nfe.timeout', 20))
            ->get($this->endpoint('/empresas'), ['cnpj' => $cnpj]);

        $body = $response->json();
        if (! is_array($body) || isset($body['codigo'])) {
            return [];
        }

        return isset($body[0]) && is_array($body[0]) ? $body[0] : [];
    }

    /**
     * @param  array{certificado_base64?:string,senha_certificado?:string}  $options
     */
    private function buildPayload(Restaurante $restaurant, array $options): array
    {
        $cnpj = preg_replace('/\D+/', '', (string) $restaurant->cnpj);
        $cep = preg_replace('/\D+/', '', (string) $restaurant->fiscal_cep);

        if (strlen((string) $cnpj) !== 14) {
            throw new \InvalidArgumentException('CNPJ invalido para sincronizacao com Focus NFe.');
        }

        if (strlen((string) $cep) !== 8) {
            throw new \InvalidArgumentException('CEP fiscal invalido para sincronizacao com Focus NFe.');
        }

        $regime = (int) ($restaurant->regime_tributario ?: 1);
        if (! in_array($regime, [1, 2, 3, 4], true)) {
            $regime = 1;
        }

        $payload = [
            'nome' => (string) ($restaurant->razao_social ?: $restaurant->name),
            'nome_fantasia' => (string) ($restaurant->nome_fantasia ?: $restaurant->name),
            'cnpj' => $cnpj,
            'logradouro' => (string) ($restaurant->fiscal_logradouro ?: $restaurant->address ?: 'NAO INFORMADO'),
            'numero' => (string) ($restaurant->fiscal_numero ?: 'S/N'),
            'complemento' => (string) ($restaurant->fiscal_complemento ?: ''),
            'bairro' => (string) ($restaurant->fiscal_bairro ?: 'CENTRO'),
            'municipio' => (string) ($restaurant->fiscal_municipio ?: ''),
            'uf' => Str::upper((string) ($restaurant->fiscal_uf ?: '')),
            'cep' => $cep,
            'telefone' => preg_replace('/\D+/', '', (string) ($restaurant->phone ?: '')),
            'email' => (string) ($restaurant->email ?: 'fiscal@deliveryos.local'),
            'regime_tributario' => $regime,
            'habilita_nfce' => true,
            'habilita_nfe' => true,
            'discrimina_impostos' => true,
        ];

        $ie = preg_replace('/\D+/', '', (string) ($restaurant->inscricao_estadual ?: ''));
        if ($ie !== '') {
            $payload['inscricao_estadual'] = $ie;
        }

        $im = preg_replace('/\D+/', '', (string) ($restaurant->inscricao_municipal ?: ''));
        if ($im !== '') {
            $payload['inscricao_municipal'] = $im;
        }

        $csc = trim((string) ($restaurant->csc ?: ''));
        if ($csc !== '') {
            $payload['csc_nfce_homologacao'] = $csc;
        }

        $cscId = preg_replace('/\D+/', '', (string) ($restaurant->csc_id_homologacao ?: ''));
        if ($cscId !== '') {
            $payload['id_token_nfce_homologacao'] = (int) $cscId;
        }

        $certificadoBase64 = trim((string) ($options['certificado_base64'] ?? ''));
        $senhaCertificado = trim((string) ($options['senha_certificado'] ?? ''));

        if ($certificadoBase64 !== '' && $senhaCertificado !== '') {
            $payload['arquivo_certificado_base64'] = $certificadoBase64;
            $payload['senha_certificado'] = $senhaCertificado;
        }

        return $payload;
    }

    private function resolveToken(): string
    {
        $environment = Str::lower((string) config('services.focus_nfe.ambiente', 'homologacao'));
        $token = $environment === 'producao'
            ? (string) config('services.focus_nfe.token_producao', '')
            : (string) config('services.focus_nfe.token_homologacao', '');

        $token = trim($token);
        if ($token === '') {
            throw new \RuntimeException('Token Focus NFe nao configurado no ambiente da plataforma.');
        }

        return $token;
    }

    private function endpoint(string $path): string
    {
        return $this->baseUrl.'/'.ltrim($path, '/');
    }
}
