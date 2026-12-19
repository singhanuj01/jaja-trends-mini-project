<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Libraries\AppLibrary;

class ReturnOrderDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'user_id'           => $this->user_id,
            'gst_number'        => $this->gst_number,
            'user_name'         => $this->user->name,
            'date'              => $this->date,
            'converted_date'    => AppLibrary::datetime($this->date),
            'reference_no'      => $this->reference_no,
            'credit_no'         => $this->credit_no,
            'order_id'          => $this->order_id,
            'payment_method'          => $this->payment_method,
            'upi_address'       => $this->upi_address,
            'tax'               => $this->tax,
            'discount'          => $this->discount,
            'subtotal'          => $this->subtotal,
            'total'             => $this->total,
            'tax_currency'      => AppLibrary::currencyAmountFormat($this->tax),
            'discount_currency' => AppLibrary::currencyAmountFormat($this->discount),
            'subtotal_currency' => AppLibrary::currencyAmountFormat($this->subtotal),
            'total_currency'    => AppLibrary::currencyAmountFormat($this->total),
            'reason'            => $this->reason,
            'user'              => $this->user,
            'creator'           => $this->creator,
            'created_at'        => AppLibrary::datetime($this->created_at),
            'file'              => $this->file,
            'products'          => ProductWithVariationResource::collection($this->stocks)
        ];
    }
}
