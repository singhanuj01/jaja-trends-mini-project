<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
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
            'id'                   => $this->id,
            'order_serial_no'      => $this->order_serial_no,
            'order_type'           => $this->order_type,
            'credit_no'            => $this->credit_no,
            'outlet'               => $this->outlet,
            'tracking_no'          => $this->tracking_no,
            'user_id'              => $this->user_id,
            'subtotal'             => $this->subtotal,
            'tax'                  => $this->tax,
            "total_amount_price"   => AppLibrary::flatAmountFormat($this->total),
            "total_currency_price" => AppLibrary::currencyAmountFormat($this->total),
            'payment_status'       => $this->payment_status,
            'paid_amount'          => $this->paid_amount,
            'due_amount'           => $this->due_amount,
            'refund_amount'        => $this->refund_amount,
            'payment_type'           => $this->payment_type,
            'payment_method'       => $this->payment_method,
            'total'                => $this->total,
            'status'               => $this->status,
            'status_name'          => trans('orderStatus.' . $this->status),
            'order_items'          => optional($this->orderProducts)->count(),
            'order_quantity'       => optional($this->orderProducts)->sum(function ($product) {
                return abs($product->quantity);
            }),
            'order_products'       => OrderProductResource::collection($this->whenLoaded('orderProducts')),
            'order_datetime'       => AppLibrary::datetime($this->order_datetime),
            'payment_date'       => AppLibrary::datetime($this->payment_date),
            'user'                 => new UserResource($this->user),
            'discount'            => $this->discount,
        ];
    }
}
