<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'customers';

    protected $fillable = [
        'restaurant_slug',
        'name',
        'cpf',
        'telefone',
        'email',
        'orders_count',
        'total_spent',
        'points',
        'segment',
        'last_order_at',
    ];

    protected $casts = [
        'last_order_at' => 'datetime',
        'orders_count' => 'integer',
        'total_spent' => 'float',
        'points' => 'integer',
    ];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }
}
