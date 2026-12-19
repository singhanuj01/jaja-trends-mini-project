<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseGoodsReturnResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'supplier_id'     => $this->supplier_id,
            'supplier'        => $this->supplier,
            'product_id'      => $this->product_id,
            'product'         => $this->product,
            'product_name'    => $this->product?->name,
            'item_id'         => $this->item_id,
            'variation_names' => $this->variation_names,
            'sku'             => $this->sku,
            'dn_no'           => $this->dn_no,
            'cn_no'           => $this->cn_no,
            'date'            => $this->date,
            'converted_date'  => AppLibrary::datetime($this->date),
            'price'           => $this->price,
            'quantity'        => $this->quantity,
            'subtotal'        => $this->subtotal,
            'tax'             => $this->tax,
            'amount'          => $this->amount,
            'amount_flat'     => AppLibrary::flatAmountFormat($this->amount),
            'note'            => $this->note,
        ];
    }
}
