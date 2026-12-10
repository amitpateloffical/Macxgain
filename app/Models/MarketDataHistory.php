<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketDataHistory extends Model
{
    protected $table = 'market_data_history';

    public $timestamps = false;

    protected $fillable = [
        'symbol',
        'ltp',
        'change',
        'change_percent',
        'high',
        'low',
        'open',
        'prev_close',
        'volume',
        'data_timestamp',
        'fetched_at',
        'data_source',
        'market_status',
        'is_live',
    ];

    protected $casts = [
        'ltp' => 'decimal:4',
        'change' => 'decimal:4',
        'change_percent' => 'decimal:4',
        'high' => 'decimal:4',
        'low' => 'decimal:4',
        'open' => 'decimal:4',
        'prev_close' => 'decimal:4',
        'volume' => 'decimal:2',
        'data_timestamp' => 'datetime',
        'fetched_at' => 'datetime',
        'is_live' => 'boolean',
    ];
}
