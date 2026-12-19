<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MessageCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'channel',
        'subject',
        'template_name',
        'provider_template_id',
        'message_body',
        'product_link',
        'image',
        'customer_group',
        'schedule_type',
        'schedule_time',
        'status',
    ];

    protected $casts = [
        'schedule_time' => 'datetime',
    ];

    public function logs()
    {
        return $this->hasMany(MessageLog::class, 'campaign_id');
    }
}
