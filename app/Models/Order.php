<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $table = "orders";
    protected $fillable = [
        'order_serial_no',
        'bill_no',
        'credit_no',
        'user_id',
        'referred_by',
        'reward_status',
        'tax',
        'discount',
        'coupon_code',
        'outlet',
        'outlet_state',
        'subtotal',
        'total',
        'shipping_charge',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'paid_amount',
        'due_amount',
        'refund_amount',
        'payment_type',
        'payment_id',
        'payment_date',
        'status',
        'reason',
        'source',
        'tracking_no',
    ];

    protected $casts = [
        'id'              => 'integer',
        'order_serial_no' => 'string',
        'bill_no'         => 'string',
        'credit_no'       => 'string',
        'user_id'         => 'integer',
        'referred_by'     => 'string',
        'reward_status'  => 'string',
        'tax'             => 'decimal:6',
        'discount'        => 'decimal:6',
        'coupon_code'     => 'string',
        'outlet'          => 'string',
        'outlet_state'    => 'string',
        'subtotal'        => 'decimal:6',
        'total'           => 'decimal:6',
        'shipping_charge' => 'decimal:6',
        'order_type'      => 'integer',
        'order_datetime'  => 'datetime',
        'payment_method'  => 'integer',
        'payment_status'  => 'integer',
        'paid_amount'     => 'decimal:6',
        'refund_amount'   => 'decimal:6',
        'due_amount'      => 'decimal:6',
        'payment_type'    => 'string',
        'payment_id'      => 'string',
        'payment_date'    => 'datetime',
        'status'          => 'integer',
        'reason'          => 'string',
        'source'          => 'integer'
    ];

    public function transaction(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function orderProducts(): \Illuminate\Database\Eloquent\Relations\morphMany
    {
        return $this->morphMany(Stock::class, 'model');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    public function outletAddress(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OrderOutletAddress::class);
    }

    public function paymentMethod(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PaymentGateway::class, 'payment_method');
    }

    public function scopePending($query)
    {
        return $query->where('status', OrderStatus::PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', OrderStatus::CONFIRMED);
    }

    public function scopeOngoing($query)
    {
        return $query->where('status', OrderStatus::ON_THE_WAY);
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', OrderStatus::DELIVERED);
    }

    public function scopeCanceled($query)
    {
        return $query->where('status', OrderStatus::CANCELED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', OrderStatus::REJECTED);
    }
    public function scopeSameRto($query)
    {
        return $query->where('status', OrderStatus::SAME_RTO);
    }

    public function scopeDiffRto($query)
    {
        return $query->where('status', OrderStatus::DIFF_RTO);
    }

    public function returnAndRefund(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ReturnAndRefund::class);
    }
    public function payments()
    {
        return $this->hasMany(OrderPayment::class);
    }
}
