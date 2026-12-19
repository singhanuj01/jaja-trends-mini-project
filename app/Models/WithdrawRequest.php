<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WithdrawRequest extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'customer_id',
        'name',
        'phone',
        'bank_name',
        'account_number',
        'ifsc_code',
        'bank_holder_name',
        'upiaddress',
        'amount',
        'payment_status',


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
