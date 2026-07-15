<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantPaymentAccount extends Model
{
    protected $table = 'restaurant_payment_accounts';

    protected $fillable = [
        'restaurant_slug',
        'provider',
        'status',
        'auth_type',
        'external_account_id',
        'external_account_email',
        'access_token',
        'refresh_token',
        'scope',
        'token_expires_at',
        'metadata',
        'last_error',
        'connected_at',
        'disconnected_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'token_expires_at' => 'datetime',
        'connected_at' => 'datetime',
        'disconnected_at' => 'datetime',
    ];
}
