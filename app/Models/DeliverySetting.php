<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliverySetting extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'delivery_settings';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
        'ifood_enabled' => 'boolean',
        'ze_delivery_enabled' => 'boolean',
        'ifood_credentials' => 'array',
        'ze_delivery_credentials' => 'array',
    ];

    /**
     * Get the business that owns the delivery settings.
     */
    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class);
    }
}
