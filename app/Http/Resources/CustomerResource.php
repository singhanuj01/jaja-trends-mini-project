<?php

namespace App\Http\Resources;


use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            "id"           => $this->id,
            "name"         => $this->name,
            "username"     => $this->username,
            "email"        => $this->email,
            "phone"        => $this->phone === null ? '' : $this->phone,
            "whatsapp_opt_in" => (bool) $this->whatsapp_opt_in,
            "sms_opt_in"   => (bool) $this->sms_opt_in,
            "status"       => $this->status,
            "image"        => $this->image,
            "country_code" => $this->country_code,
            'gst_number'   => $this->gst_number,
            'referr_earn_wallet' => $this->referr_earn_wallet,
            'upiaddress' => $this->upiaddress,
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'ifsc_code' => $this->ifsc_code,
            'bank_holder_name' => $this->bank_holder_name
        ];
    }
}
