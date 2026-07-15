<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\NotaFiscal;
use App\Models\Pedido;
use App\Models\Restaurante;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FocusNfeService
{
    private string $baseUrl;

    public function __construct(private readonly FocusEmpresaService $focusEmpresaService)
    {
        $this->baseUrl = rtrim((string) config('services.focus_nfe.base_url', 'https://api.focusnfe.com.br/v2'), '/');
    }

    public function emitirNfce($pedido): array
    {
        return $this->emitirDocumento($pedido, 'nfce');
    }

    public function emitirNfe($pedido): array
    {
        return $this->emitirDocumento($pedido, 'nfe');
    }

    public function consultarNfce($ref): array
    {
        return $this->consultarDocumento($ref, 'nfce');
    }

    public function consultarNfe($ref): array
    {
        return $this->consultarDocumento($ref, 'nfe');
    }

    public function cancelarNfce($ref): array
    {
        $invoice = NotaFiscal::query()
            ->where('ref', $ref)
            ->where('tipo_documento', 'nfce')
            ->firstOrFail();

        $restaurant = Restaurante::query()->findOrFail($invoice->restaurante_id);
        $token = $this->resolveToken($restaurant);
        $justificativa = (string) config('services.focus_nfe.cancel_justificativa', 'Cancelamento solicitado pelo emitente.');

        try {
            $response = Http::withBasicAuth($token, '')
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.focus_nfe.timeout', 20))
                ->post($this->endpoint('/nfce/'.$invoice->ref.'/cancelar'), [
                    'justificativa' => $justificativa,
                ]);

            if ($response->status() === 404 || $response->status() === 405) {
                $response = Http::withBasicAuth($token, '')
                    ->acceptJson()
                    ->asJson()
                    ->timeout((int) config('services.focus_nfe.timeout', 20))
                    ->delete($this->endpoint('/nfce/'.$invoice->ref), [
                        'justificativa' => $justificativa,
                    ]);
            }

            $responseBody = $response->json();
            if (! is_array($responseBody)) {
                $responseBody = ['raw' => $response->body()];
            }

            $invoice->fill($this->mapFocusResponseToInvoice($responseBody, 'cancelado'));
            $invoice->response_json = $responseBody;
            $invoice->save();
        } catch (\Throwable $e) {
            $invoice->response_json = ['error' => $e->getMessage()];
            $invoice->save();
        }

        return $invoice->fresh()->toArray();
    }

    private function emitirDocumento($pedido, string $documentType): array
    {
        $type = Str::lower(trim($documentType));
        if (! in_array($type, ['nfce', 'nfe'], true)) {
            throw new \InvalidArgumentException('Tipo de documento fiscal invalido.');
        }

        $order = $this->resolvePedido($pedido);
        $restaurant = $this->resolveRestaurante($order);
        $this->syncCompanyIfNeeded($restaurant);
        $token = $this->resolveToken($restaurant);
        $customer = $this->resolveCliente($order);

        $ref = $this->buildRef($type, $order);
        $payload = $this->buildNfcePayload($order, $restaurant, $customer, $ref);

        $invoice = NotaFiscal::create([
            'pedido_id' => $order->id,
            'restaurante_id' => $restaurant->id,
            'tipo_documento' => $type,
            'ref' => $ref,
            'status' => 'pendente',
            'request_json' => $payload,
            'response_json' => null,
        ]);

        try {
            $response = Http::withBasicAuth($token, '')
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.focus_nfe.timeout', 20))
                ->post($this->endpoint('/'.$type), $payload);

            $responseBody = $response->json();
            if (! is_array($responseBody)) {
                $responseBody = ['raw' => $response->body()];
            }

            $invoice->fill($this->mapFocusResponseToInvoice($responseBody, $invoice->status));
            $invoice->response_json = $responseBody;
            $invoice->save();
        } catch (\Throwable $e) {
            $invoice->response_json = ['error' => $e->getMessage()];
            $invoice->status = 'pendente';
            $invoice->save();
        }

        return $invoice->fresh()->toArray();
    }

    private function consultarDocumento(string $ref, string $documentType): array
    {
        $type = Str::lower(trim($documentType));
        if (! in_array($type, ['nfce', 'nfe'], true)) {
            throw new \InvalidArgumentException('Tipo de documento fiscal invalido.');
        }

        $invoice = NotaFiscal::query()
            ->where('ref', $ref)
            ->where('tipo_documento', $type)
            ->firstOrFail();

        $restaurant = Restaurante::query()->findOrFail($invoice->restaurante_id);
        $token = $this->resolveToken($restaurant);

        try {
            $response = Http::withBasicAuth($token, '')
                ->acceptJson()
                ->timeout((int) config('services.focus_nfe.timeout', 20))
                ->get($this->endpoint('/'.$type.'/'.$invoice->ref));

            $responseBody = $response->json();
            if (! is_array($responseBody)) {
                $responseBody = ['raw' => $response->body()];
            }

            $invoice->fill($this->mapFocusResponseToInvoice($responseBody, $invoice->status));
            $invoice->response_json = $responseBody;
            $invoice->save();
        } catch (\Throwable $e) {
            $invoice->response_json = ['error' => $e->getMessage()];
            $invoice->save();
        }

        return $invoice->fresh()->toArray();
    }

    private function resolvePedido($pedido): Pedido
    {
        if ($pedido instanceof Pedido) {
            return $pedido;
        }

        if (is_string($pedido) || is_int($pedido)) {
            return Pedido::query()->findOrFail((string) $pedido);
        }

        if (is_array($pedido) && isset($pedido['id'])) {
            return Pedido::query()->findOrFail((string) $pedido['id']);
        }

        throw new \InvalidArgumentException('Pedido invalido para emissao NFC-e.');
    }

    private function resolveRestaurante(Pedido $order): Restaurante
    {
        if (filled($order->restaurante_id)) {
            $restaurant = Restaurante::query()->find($order->restaurante_id);
            if ($restaurant) {
                return $restaurant;
            }
        }

        return Restaurante::query()
            ->where('slug', $order->restaurant_slug)
            ->firstOrFail();
    }

    private function resolveCliente(Pedido $order): ?Cliente
    {
        if (filled($order->cliente_id)) {
            return Cliente::query()->find($order->cliente_id);
        }

        $query = Cliente::query()->where('restaurant_slug', $order->restaurant_slug);

        if (filled($order->customer_phone)) {
            $phone = preg_replace('/\D+/', '', (string) $order->customer_phone);
            return $query
                ->where(function ($nested) use ($phone): void {
                    $nested->where('telefone', $phone)
                        ->orWhere('telefone', 'like', '%'.$phone);
                })
                ->first();
        }

        return $query->where('name', $order->customer_name)->first();
    }

    private function resolveToken(Restaurante $restaurant): string
    {
        $environment = Str::lower((string) config('services.focus_nfe.ambiente', 'homologacao'));
        $token = $environment === 'producao'
            ? (string) config('services.focus_nfe.token_producao', '')
            : (string) config('services.focus_nfe.token_homologacao', '');

        $token = trim((string) $token);
        if ($token === '') {
            throw new \RuntimeException('Token Focus NFe nao configurado no ambiente da plataforma.');
        }

        return $token;
    }

    private function buildRef(string $documentType, Pedido $order): string
    {
        return Str::upper($documentType).'-'.$order->id.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
    }

    private function buildNfcePayload(Pedido $order, Restaurante $restaurant, ?Cliente $customer, string $ref): array
    {
        $items = collect($this->extractItems($order))
            ->values()
            ->map(function (array $item, int $index): array {
                $qty = max(1.0, (float) ($item['quantidade'] ?? 1));
                $lineTotal = round((float) ($item['valor'] ?? 0), 2);
                $unitPrice = $qty > 0 ? round($lineTotal / $qty, 6) : round($lineTotal, 6);

                return [
                    'numero_item' => (string) ($index + 1),
                    'codigo_produto' => (string) ($item['codigo_produto'] ?? (string) ($index + 1)),
                    'codigo_ncm' => (string) ($item['codigo_ncm'] ?? '21069090'),
                    'cfop' => (string) ($item['cfop'] ?? '5102'),
                    'descricao' => (string) ($item['descricao'] ?? 'Item'),
                    'quantidade_comercial' => round($qty, 4),
                    'quantidade_tributavel' => round($qty, 4),
                    'valor_unitario_comercial' => $unitPrice,
                    'valor_unitario_tributavel' => $unitPrice,
                    'valor_bruto' => $lineTotal,
                    'unidade_comercial' => (string) ($item['unidade'] ?? 'UN'),
                    'unidade_tributavel' => (string) ($item['unidade'] ?? 'UN'),
                    'icms_origem' => (string) ($item['icms_origem'] ?? '0'),
                    'icms_situacao_tributaria' => (string) ($item['icms_cst'] ?? '102'),
                ];
            })
            ->filter(fn (array $item): bool => (float) $item['valor_bruto'] > 0)
            ->values()
            ->all();

        if (empty($items)) {
            $items = [[
                'numero_item' => '1',
                'codigo_produto' => '1',
                'codigo_ncm' => '21069090',
                'cfop' => '5102',
                'descricao' => 'Pedido delivery',
                'quantidade_comercial' => 1,
                'quantidade_tributavel' => 1,
                'valor_unitario_comercial' => round((float) $order->total, 6),
                'valor_unitario_tributavel' => round((float) $order->total, 6),
                'valor_bruto' => round((float) $order->total, 2),
                'unidade_comercial' => 'UN',
                'unidade_tributavel' => 'UN',
                'icms_origem' => '0',
                'icms_situacao_tributaria' => '102',
            ]];
        }

        $payload = [
            'cnpj_emitente' => preg_replace('/\D+/', '', (string) ($restaurant->cnpj ?? '')),
            'ref' => $ref,
            'natureza_operacao' => 'VENDA DELIVERY',
            'data_emissao' => Carbon::now()->toIso8601String(),
            'modalidade_frete' => '9',
            'local_destino' => '1',
            'presenca_comprador' => ($order->order_type === 'delivery' || $order->order_type === 'retirada') ? '4' : '1',
            'indicador_inscricao_estadual_destinatario' => '9',
            'items' => $items,
            'formas_pagamento' => [[
                'forma_pagamento' => $this->mapPaymentForm((string) $order->payment_method),
                'valor_pagamento' => round((float) $order->total, 2),
            ]],
        ];

        if ($customer && filled($customer->cpf)) {
            $payload['cpf_destinatario'] = preg_replace('/\D+/', '', (string) $customer->cpf);
            $payload['nome_destinatario'] = (string) ($customer->name ?? $order->customer_name ?? 'Cliente');
        }

        return $payload;
    }

    private function extractItems(Pedido $order): array
    {
        $items = $order->items;

        if (! is_array($items)) {
            return [];
        }

        $lines = $items['lines'] ?? $items;
        if (! is_array($lines)) {
            return [];
        }

        return collect($lines)
            ->filter(fn ($line) => is_array($line))
            ->values()
            ->map(function (array $line, int $index): array {
                $qty = max(1, (int) ($line['qty'] ?? 1));
                $lineTotal = (float) ($line['line_total'] ?? ((float) ($line['unit_price'] ?? 0) * $qty));

                $ncm = preg_replace('/\D+/', '', (string) ($line['fiscal_ncm'] ?? ''));
                if (strlen((string) $ncm) !== 8) {
                    $ncm = '21069090';
                }

                $cfop = preg_replace('/\D+/', '', (string) ($line['fiscal_cfop'] ?? ''));
                if (strlen((string) $cfop) !== 4) {
                    $cfop = '5102';
                }

                $unidade = Str::upper(trim((string) ($line['fiscal_unidade'] ?? 'UN')));
                if ($unidade === '') {
                    $unidade = 'UN';
                }

                $origem = preg_replace('/\D+/', '', (string) ($line['fiscal_icms_origem'] ?? '0'));
                if (! in_array($origem, ['0', '1', '2', '3', '4', '5', '6', '7', '8'], true)) {
                    $origem = '0';
                }

                $icmsCst = preg_replace('/\D+/', '', (string) ($line['fiscal_icms_cst'] ?? '102'));
                if (! in_array($icmsCst, ['000', '020', '040', '041', '060', '090', '102', '103', '300', '400', '500', '900'], true)) {
                    $icmsCst = '102';
                }

                return [
                    'codigo_produto' => (string) ($line['product_id'] ?? ($index + 1)),
                    'descricao' => (string) ($line['name'] ?? 'Item'),
                    'quantidade' => $qty,
                    'valor' => round($lineTotal, 2),
                    'codigo_ncm' => $ncm,
                    'cfop' => $cfop,
                    'unidade' => $unidade,
                    'icms_origem' => $origem,
                    'icms_cst' => $icmsCst,
                ];
            })
            ->all();
    }

    private function mapPaymentForm(string $method): string
    {
        return match (Str::lower($method)) {
            'dinheiro' => '01',
            'credito' => '03',
            'debito' => '04',
            'vale' => '10',
            'pix' => '17',
            default => '99',
        };
    }

    private function syncCompanyIfNeeded(Restaurante $restaurant): void
    {
        if ((string) $restaurant->focus_sync_status === 'sincronizado' && filled($restaurant->focus_empresa_id)) {
            return;
        }

        $options = [
            'certificado_base64' => '',
            'senha_certificado' => '',
        ];

        try {
            if (filled($restaurant->certificado_a1_path) && Storage::disk('local')->exists((string) $restaurant->certificado_a1_path)) {
                $options['certificado_base64'] = base64_encode((string) Storage::disk('local')->get((string) $restaurant->certificado_a1_path));
            }

            if (filled($restaurant->certificado_a1_password)) {
                $options['senha_certificado'] = Crypt::decryptString((string) $restaurant->certificado_a1_password);
            }

            $result = $this->focusEmpresaService->syncEmpresa($restaurant, $options);

            $restaurant->fill([
                'focus_empresa_id' => (int) ($result['empresa_id'] ?? 0) ?: null,
                'focus_client_app_id' => (int) ($result['client_app_id'] ?? 0) ?: null,
                'focus_sync_status' => 'sincronizado',
                'focus_sync_message' => 'Empresa sincronizada automaticamente antes da emissao.',
                'focus_last_synced_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            $restaurant->fill([
                'focus_sync_status' => 'erro',
                'focus_sync_message' => mb_substr($e->getMessage(), 0, 1200),
            ])->save();

            throw new \RuntimeException('Falha ao sincronizar emitente na Focus antes da emissao: '.$e->getMessage(), previous: $e);
        }
    }

    private function mapFocusResponseToInvoice(array $response, string $defaultStatus): array
    {
        $status = $this->normalizeStatus((string) ($response['status'] ?? $defaultStatus));

        return [
            'status' => $status,
            'chave_nfe' => (string) ($response['chave_nfe'] ?? $response['chave'] ?? $response['chave_acesso'] ?? ''),
            'numero' => isset($response['numero']) ? (string) $response['numero'] : null,
            'serie' => isset($response['serie']) ? (string) $response['serie'] : null,
            'xml' => $response['xml'] ?? $response['xml_url'] ?? null,
            'pdf_url' => $response['pdf_url'] ?? $response['caminho_danfe'] ?? $response['url_danfe'] ?? null,
            'qrcode_url' => $response['qrcode_url'] ?? $response['url_consulta_nfce'] ?? null,
        ];
    }

    private function normalizeStatus(string $status): string
    {
        $value = Str::lower(trim($status));

        return match (true) {
            str_contains($value, 'autoriz') => 'autorizado',
            str_contains($value, 'rejeit'),
            str_contains($value, 'erro'),
            str_contains($value, 'deneg') => 'rejeitado',
            str_contains($value, 'cancel') => 'cancelado',
            default => 'pendente',
        };
    }

    private function endpoint(string $path): string
    {
        return $this->baseUrl.'/'.ltrim($path, '/');
    }
}
