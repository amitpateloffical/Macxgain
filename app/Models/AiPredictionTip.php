<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiPredictionTip extends Model
{
    protected $table = 'ai_prediction_tips';

    protected $fillable = [
        'underlying',
        'side',
        'strike',
        'expiry',
        'entry_hint',
        'target_hint',
        'stop_hint',
        'confidence',
        'title',
        'reason',
        'score',
        'spot',
        'raw_signal',
        'status',
        'generated_at',
        'market_session_date',
    ];

    protected $casts = [
        'strike' => 'float',
        'entry_hint' => 'float',
        'target_hint' => 'float',
        'stop_hint' => 'float',
        'score' => 'float',
        'spot' => 'float',
        'raw_signal' => 'array',
        'expiry' => 'date',
        'generated_at' => 'datetime',
        'market_session_date' => 'date',
    ];
}
