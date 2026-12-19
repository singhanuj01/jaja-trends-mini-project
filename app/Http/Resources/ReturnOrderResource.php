<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Libraries\AppLibrary;

class ReturnOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'user_id'              => $this->user_id,
            'date'                 => $this->date,
            'converted_date'       => AppLibrary::datetime($this->date),
            'reference_no'         => $this->reference_no,
            'order_id'             => $this->order_id,
            'payment_method'             => $this->payment_method,
            'upi_address'          => $this->upi_address,
            'credit_no'            => $this->credit_no,
            'total'                => $this->total,
            'subtotal'             => $this->subtotal,
            'tax'                  => $this->tax,
            'total_currency_price' => AppLibrary::currencyAmountFormat($this->total),
            'total_float_price'    => AppLibrary::flatAmountFormat($this->total),
            'reason'               => $this->reason,
            'user'                 => $this->user,
            'userinfo'                 => new UserResource($this->user),
            'return_type'            => $this->return_type,
            'discount'            => $this->discount,
        ];
    }
}
