<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer',
        'order_id',
        'payment_id',
        'payment_type',
        'type',
        'amount',
        'balance',
        'tax',
        'discount',
        'outlet',
        'balance',
        'description'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
