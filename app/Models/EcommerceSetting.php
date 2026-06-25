<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceSetting extends Model
{
    protected $table = 'ecommerce_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'mercadolivre_enabled' => 'boolean',
        'shopee_enabled' => 'boolean',
        'amazon_enabled' => 'boolean',
        'mercadolivre_credentials' => 'array',
        'shopee_credentials' => 'array',
        'amazon_credentials' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class);
    }
}
