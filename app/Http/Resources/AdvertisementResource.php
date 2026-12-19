<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class AdvertisementResource extends JsonResource
{
    public function toArray($request): array
    {
        $spend = (float) $this->spend;
        $clicks = (int) $this->clicks;
        $impressions = (int) $this->impressions;
        $conversions = (int) $this->conversions;
        $revenue = (float) $this->revenue;

        return [
            'id'                    => $this->id,
            'platform'              => $this->platform,
            'platform_label'        => ucfirst($this->platform),
            'campaign_name'         => $this->campaign_name,
            'ad_account_id'         => $this->ad_account_id,
            'campaign_id'           => $this->campaign_id,
            'start_date'            => $this->start_date ? $this->start_date->format('Y-m-d') : '',
            'end_date'              => $this->end_date ? $this->end_date->format('Y-m-d') : '',
            'converted_start_date'  => $this->start_date ? AppLibrary::datetime($this->start_date) : '',
            'converted_end_date'    => $this->end_date ? AppLibrary::datetime($this->end_date) : '',
            'budget'                => $this->budget,
            'spend'                 => $this->spend,
            'revenue'               => $this->revenue,
            'currency_budget'       => AppLibrary::currencyAmountFormat($this->budget),
            'currency_spend'        => AppLibrary::currencyAmountFormat($this->spend),
            'currency_revenue'      => AppLibrary::currencyAmountFormat($this->revenue),
            'impressions'           => $this->impressions,
            'reach'                 => $this->reach,
            'clicks'                => $this->clicks,
            'conversions'           => $this->conversions,
            'ctr'                   => $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0,
            'cpc'                   => $clicks > 0 ? round($spend / $clicks, 2) : 0,
            'cpa'                   => $conversions > 0 ? round($spend / $conversions, 2) : 0,
            'roas'                  => $spend > 0 ? round($revenue / $spend, 2) : 0,
            'status'                => $this->status,
            'source'                => $this->source,
            'last_synced_at'        => $this->last_synced_at ? AppLibrary::datetime($this->last_synced_at) : '',
            'notes'                 => $this->notes,
        ];
    }
}
