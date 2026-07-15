<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaFiscal extends Model
{
    protected $table = 'notas_fiscais';

    protected $fillable = [
        'pedido_id',
        'restaurante_id',
        'tipo_documento',
        'ref',
        'status',
        'chave_nfe',
        'numero',
        'serie',
        'xml',
        'pdf_url',
        'qrcode_url',
        'request_json',
        'response_json',
    ];

    protected $casts = [
        'request_json' => 'array',
        'response_json' => 'array',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id', 'id');
    }

    public function restaurante(): BelongsTo
    {
        return $this->belongsTo(Restaurante::class, 'restaurante_id');
    }
}
