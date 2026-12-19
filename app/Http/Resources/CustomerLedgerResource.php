<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerLedgerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'customer' => $this->customer,
            'amount' => $this->amount,
            'balance' => $this->balance,
            'tax'  => $this->tax,
            'discount' => $this->discount,
            'outlet' => $this->outlet,
            'payment_type' => $this->payment_type,
            'payment_id' => $this->payment_id,
            'type' => $this->type,
            'created_at' => $this->created_at,
        ];
    }
}
