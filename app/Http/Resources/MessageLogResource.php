<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer_name' => optional($this->customer)->name,
            'customer_email' => optional($this->customer)->email,
            'customer_phone' => optional($this->customer)->phone,
            'delivery_status' => $this->delivery_status,
            'response' => $this->response,
            'sent_at' => $this->sent_at ? AppLibrary::datetime($this->sent_at) : null,
            'created_at' => AppLibrary::datetime($this->created_at),
        ];
    }
}
