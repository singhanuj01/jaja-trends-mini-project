<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MessageCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'channel' => ['required', Rule::in(['email', 'whatsapp', 'sms'])],
            'customer_group' => ['required', Rule::in(['all', 'new', 'repeat', 'custom'])],
            'customer_ids' => ['required_if:customer_group,custom', 'array'],
            'customer_ids.*' => ['integer', 'exists:users,id'],
            'subject' => ['required_if:channel,email', 'nullable', 'string', 'max:190'],
            'template_name' => ['required_if:channel,whatsapp', 'nullable', 'string', 'max:190'],
            'provider_template_id' => ['nullable', 'string', 'max:190'],
            'message_body' => ['required', 'string', $this->input('channel') === 'sms' ? 'max:30' : 'max:5000'],
            'product_link' => ['nullable', 'url', 'max:500'],
            'image' => ['nullable', 'image', 'max:2048'],
            'schedule_type' => ['required', Rule::in(['now', 'later'])],
            'schedule_time' => ['required_if:schedule_type,later', 'nullable', 'date', 'after:now'],
        ];
    }
}
