<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'platform'       => ['required', 'string', Rule::in(['facebook', 'instagram', 'google', 'other'])],
            'campaign_name'  => ['required', 'string', 'max:190'],
            'ad_account_id'  => ['nullable', 'string', 'max:190'],
            'campaign_id'    => ['nullable', 'string', 'max:190'],
            'start_date'     => ['nullable', 'date'],
            'end_date'       => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget'         => ['nullable', 'numeric', 'min:0'],
            'spend'          => ['nullable', 'numeric', 'min:0'],
            'impressions'    => ['nullable', 'integer', 'min:0'],
            'reach'          => ['nullable', 'integer', 'min:0'],
            'clicks'         => ['nullable', 'integer', 'min:0'],
            'conversions'    => ['nullable', 'integer', 'min:0'],
            'revenue'        => ['nullable', 'numeric', 'min:0'],
            'status'         => ['required', 'string', Rule::in(['active', 'paused', 'completed', 'draft'])],
            'source'         => ['nullable', 'string', Rule::in(['manual', 'facebook_api', 'google_api', 'instagram_api'])],
            'last_synced_at' => ['nullable', 'date'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ];
    }
}
