<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restaurante extends Model
{
    protected $table = 'restaurants';

    protected $fillable = [
        'owner_user_id',
        'slug',
        'name',
        'razao_social',
        'nome_fantasia',
        'category',
        'description',
        'person_type',
        'cnpj',
        'cpf',
        'email',
        'inscricao_estadual',
        'inscricao_municipal',
        'regime_tributario',
        'focus_token',
        'focus_token_homologacao',
        'focus_token_producao',
        'focus_empresa_id',
        'focus_client_app_id',
        'focus_sync_status',
        'focus_sync_message',
        'focus_last_synced_at',
        'csc',
        'csc_id_homologacao',
        'certificado_a1_path',
        'certificado_a1_password',
        'status',
        'phone',
        'address',
        'fiscal_logradouro',
        'fiscal_numero',
        'fiscal_complemento',
        'fiscal_bairro',
        'fiscal_municipio',
        'fiscal_uf',
        'fiscal_cep',
        'instagram',
        'public_url',
        'is_public',
        'accepting_orders',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'accepting_orders' => 'boolean',
        'focus_last_synced_at' => 'datetime',
    ];

    public function notasFiscais(): HasMany
    {
        return $this->hasMany(NotaFiscal::class, 'restaurante_id');
    }
}
