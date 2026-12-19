<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSizeChart extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'chart_columns',
        'chart_rows'
    ];

    protected $casts = [
        'chart_columns' => 'array',
        'chart_rows' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
