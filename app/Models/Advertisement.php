<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    use HasFactory;

    protected $table = 'advertisements';

    protected $fillable = [
        'platform',
        'campaign_name',
        'ad_account_id',
        'campaign_id',
        'start_date',
        'end_date',
        'budget',
        'spend',
        'impressions',
        'reach',
        'clicks',
        'conversions',
        'revenue',
        'status',
        'source',
        'last_synced_at',
        'notes',
    ];

    protected $casts = [
        'id'             => 'integer',
        'budget'         => 'decimal:2',
        'spend'          => 'decimal:2',
        'impressions'    => 'integer',
        'reach'          => 'integer',
        'clicks'         => 'integer',
        'conversions'    => 'integer',
        'revenue'        => 'decimal:2',
        'start_date'     => 'date',
        'end_date'       => 'date',
        'last_synced_at' => 'datetime',
    ];
}
