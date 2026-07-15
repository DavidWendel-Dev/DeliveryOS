<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'orders';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'order_number',
        'restaurant_slug',
        'restaurante_id',
        'cliente_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'items',
        'status',
        'order_type',
        'payment_method',
        'table_label',
        'notes',
        'driver_name',
        'total',
        'subtotal',
        'delivery_fee',
        'coupon_discount',
        'coupon_code',
    ];

    protected $casts = [
        'items' => 'array',
        'total' => 'float',
        'subtotal' => 'float',
        'delivery_fee' => 'float',
        'coupon_discount' => 'float',
        'restaurante_id' => 'integer',
        'cliente_id' => 'integer',
    ];

    public function restaurante(): BelongsTo
    {
        return $this->belongsTo(Restaurante::class, 'restaurante_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function notasFiscais(): HasMany
    {
        return $this->hasMany(NotaFiscal::class, 'pedido_id', 'id');
    }
}
