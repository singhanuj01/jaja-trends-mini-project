<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MessageCampaignResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'channel' => $this->channel,
            'subject' => $this->subject,
            'template_name' => $this->template_name,
            'provider_template_id' => $this->provider_template_id,
            'message_body' => $this->message_body,
            'product_link' => $this->product_link,
            'image' => $this->image ? Storage::url($this->image) : null,
            'customer_group' => $this->customer_group,
            'schedule_type' => $this->schedule_type,
            'schedule_time' => $this->schedule_time ? AppLibrary::datetime($this->schedule_time) : null,
            'status' => $this->status,
            'total_logs' => $this->logs_count ?? null,
            'sent_logs' => $this->sent_logs_count ?? null,
            'failed_logs' => $this->failed_logs_count ?? null,
            'pending_logs' => $this->pending_logs_count ?? null,
            'logs' => $this->relationLoaded('logs') ? MessageLogResource::collection($this->logs) : [],
            'created_at' => AppLibrary::datetime($this->created_at),
        ];
    }
}
