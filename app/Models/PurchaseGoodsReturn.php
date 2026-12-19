<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseGoodsReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'product_id',
        'item_type',
        'item_id',
        'variation_names',
        'sku',
        'dn_no',
        'cn_no',
        'date',
        'price',
        'quantity',
        'subtotal',
        'tax',
        'amount',
        'note',
    ];

    protected $casts = [
        'id'              => 'integer',
        'supplier_id'     => 'integer',
        'product_id'      => 'integer',
        'item_id'         => 'integer',
        'date'            => 'datetime',
        'price'           => 'decimal:6',
        'quantity'        => 'integer',
        'subtotal'        => 'decimal:6',
        'tax'             => 'decimal:6',
        'amount'          => 'decimal:6',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function item()
    {
        return $this->morphTo();
    }

    public function stocks()
    {
        return $this->morphMany(Stock::class, 'model');
    }
}
