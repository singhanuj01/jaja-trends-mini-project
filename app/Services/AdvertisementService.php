<?php

namespace App\Services;

use App\Http\Requests\AdvertisementRequest;
use App\Http\Requests\PaginateRequest;
use App\Models\Advertisement;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdvertisementService
{
    protected array $advertisementFilter = [
        'platform',
        'campaign_name',
        'ad_account_id',
        'campaign_id',
        'status',
        'source',
    ];

    public function list(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_type') ?? 'desc';

            return Advertisement::where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (blank($request)) {
                        continue;
                    }

                    if (in_array($key, $this->advertisementFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }

                    if ($key === 'start_date') {
                        $query->whereDate('start_date', '>=', date('Y-m-d', strtotime($request)));
                    }

                    if ($key === 'end_date') {
                        $query->whereDate('end_date', '<=', date('Y-m-d', strtotime($request)));
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method($methodValue);
        } catch (Exception $exception) {
            $message = $this->safeExternalApiError($exception->getMessage());
            Log::info($message);
            throw new Exception($message, 422);
        }
    }

    public function summary(PaginateRequest $request): array
    {
        try {
            $requests = $request->all();
            $campaigns = Advertisement::where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (blank($request) || in_array($key, ['paginate', 'page', 'per_page', 'order_column', 'order_type'])) {
                        continue;
                    }

                    if (in_array($key, $this->advertisementFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }

                    if ($key === 'start_date') {
                        $query->whereDate('start_date', '>=', date('Y-m-d', strtotime($request)));
                    }

                    if ($key === 'end_date') {
                        $query->whereDate('end_date', '<=', date('Y-m-d', strtotime($request)));
                    }
                }
            })->get();
            $spend = (float) $campaigns->sum('spend');
            $clicks = (int) $campaigns->sum('clicks');
            $impressions = (int) $campaigns->sum('impressions');
            $conversions = (int) $campaigns->sum('conversions');
            $revenue = (float) $campaigns->sum('revenue');

            return [
                'campaigns'   => $campaigns->count(),
                'budget'      => (float) $campaigns->sum('budget'),
                'spend'       => $spend,
                'revenue'     => $revenue,
                'impressions' => $impressions,
                'reach'       => (int) $campaigns->sum('reach'),
                'clicks'      => $clicks,
                'conversions' => $conversions,
                'ctr'         => $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0,
                'cpc'         => $clicks > 0 ? round($spend / $clicks, 2) : 0,
                'roas'        => $spend > 0 ? round($revenue / $spend, 2) : 0,
            ];
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function store(AdvertisementRequest $request): Advertisement
    {
        try {
            return Advertisement::create($this->payload($request));
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function update(AdvertisementRequest $request, Advertisement $advertisement): Advertisement
    {
        try {
            $advertisement->update($this->payload($request));
            return $advertisement;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function destroy(Advertisement $advertisement): void
    {
        try {
            $advertisement->delete();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function sync(): array
    {
        try {
            $providers = [
                'facebook_instagram' => $this->metaConfigured(),
                'google'             => $this->googleConfigured(),
            ];

            $configured = array_filter($providers);
            if (count($configured) === 0) {
                return [
                    'synced' => false,
                    'message' => 'Ad API credentials are not configured yet. Manual tracking is active.',
                    'providers' => $providers,
                ];
            }

            $metaResult = ['synced' => false, 'count' => 0];
            if ($providers['facebook_instagram']) {
                $metaResult = $this->syncMetaAdvertisements();
            }
            $googleResult = ['synced' => false, 'count' => 0];
            if ($providers['google']) {
                $googleResult = $this->syncGoogleAdvertisements();
            }
            $syncedCount = (int) data_get($metaResult, 'count', 0) + (int) data_get($googleResult, 'count', 0);

            return [
                'synced' => (bool) data_get($metaResult, 'synced') || (bool) data_get($googleResult, 'synced'),
                'message' => $syncedCount . ' advertisement campaign(s) synced successfully.',
                'providers' => $providers,
                'meta' => $metaResult,
                'google' => $googleResult,
            ];
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    private function payload(AdvertisementRequest $request): array
    {
        return [
            'platform'       => $request->platform,
            'campaign_name'  => $request->campaign_name,
            'ad_account_id'  => $request->ad_account_id,
            'campaign_id'    => $request->campaign_id,
            'start_date'     => $request->start_date,
            'end_date'       => $request->end_date,
            'budget'         => $request->budget ?? 0,
            'spend'          => $request->spend ?? 0,
            'impressions'    => $request->impressions ?? 0,
            'reach'          => $request->reach ?? 0,
            'clicks'         => $request->clicks ?? 0,
            'conversions'    => $request->conversions ?? 0,
            'revenue'        => $request->revenue ?? 0,
            'status'         => $request->status,
            'source'         => $request->source ?? 'manual',
            'last_synced_at' => $request->last_synced_at,
            'notes'          => $request->notes,
        ];
    }

    private function metaConfigured(): bool
    {
        return filled(config('advertisement.meta.access_token')) && filled(config('advertisement.meta.ad_account_id'));
    }

    private function syncMetaAdvertisements(): array
    {
        $accessToken = config('advertisement.meta.access_token');
        $accountId = $this->metaAdAccountId(config('advertisement.meta.ad_account_id'));
        $apiVersion = config('advertisement.meta.api_version', 'v19.0');
        $campaigns = $this->metaGetPaginated(
            "https://graph.facebook.com/{$apiVersion}/{$accountId}/campaigns",
            [
                'access_token' => $accessToken,
                'fields' => implode(',', [
                    'id',
                    'name',
                    'status',
                    'effective_status',
                    'start_time',
                    'stop_time',
                    'daily_budget',
                    'lifetime_budget',
                ]),
                'limit' => 500,
            ]
        );
        $insights = $this->metaGetPaginated(
            "https://graph.facebook.com/{$apiVersion}/{$accountId}/insights",
            [
            'access_token' => $accessToken,
            'level' => 'campaign',
            'date_preset' => 'last_30d',
            'fields' => implode(',', [
                'campaign_id',
                'campaign_name',
                'spend',
                'impressions',
                'reach',
                'clicks',
                'actions',
                'action_values',
                'date_start',
                'date_stop',
            ]),
            'limit' => 500,
            ]
        );
        $insightsByCampaign = collect($insights)->keyBy('campaign_id');

        $syncedAt = now();
        $count = 0;

        foreach ($campaigns as $campaign) {
            $campaignId = data_get($campaign, 'id');
            if (blank($campaignId)) {
                continue;
            }
            $insight = $insightsByCampaign->get($campaignId, []);

            $advertisement = Advertisement::firstOrNew([
                'platform' => 'facebook_instagram',
                'campaign_id' => $campaignId,
            ]);

            $advertisement->fill([
                'campaign_name' => data_get($campaign, 'name', 'Meta Campaign'),
                'ad_account_id' => $accountId,
                'start_date' => $this->metaDate(data_get($campaign, 'start_time') ?: data_get($insight, 'date_start')),
                'end_date' => $this->metaDate(data_get($campaign, 'stop_time') ?: data_get($insight, 'date_stop')),
                'budget' => $this->metaBudget($campaign, $advertisement->budget ?? 0),
                'spend' => (float) data_get($insight, 'spend', 0),
                'impressions' => (int) data_get($insight, 'impressions', 0),
                'reach' => (int) data_get($insight, 'reach', 0),
                'clicks' => (int) data_get($insight, 'clicks', 0),
                'conversions' => $this->metaActionValue(data_get($insight, 'actions', []), [
                    'offsite_conversion.fb_pixel_purchase',
                    'omni_purchase',
                    'purchase',
                    'lead',
                    'complete_registration',
                ]),
                'revenue' => $this->metaActionValue(data_get($insight, 'action_values', []), [
                    'offsite_conversion.fb_pixel_purchase',
                    'omni_purchase',
                    'purchase',
                ]),
                'status' => $this->metaStatus(data_get($campaign, 'effective_status') ?: data_get($campaign, 'status')),
                'source' => 'facebook_api',
                'last_synced_at' => $syncedAt,
            ]);

            $advertisement->save();
            $count++;
        }

        return [
            'synced' => true,
            'count' => $count,
            'message' => $count . ' Meta campaign(s) synced successfully.',
        ];
    }

    private function metaGetPaginated(string $url, array $params): array
    {
        $records = [];

        do {
            $response = Http::withOptions([
                'verify' => filter_var(config('advertisement.meta.verify_ssl'), FILTER_VALIDATE_BOOLEAN),
            ])->timeout(60)->get($url, $params);
            if ($response->failed()) {
                $message = data_get($response->json(), 'error.message', $response->body());
                throw new Exception('Meta Ads sync failed: ' . $message, 422);
            }

            $body = $response->json();
            $records = array_merge($records, $body['data'] ?? []);
            $url = data_get($body, 'paging.next');
            $params = [];
        } while (filled($url));

        return $records;
    }

    private function safeExternalApiError(string $message): string
    {
        $message = preg_replace('/access_token=([^&\s]+)/i', 'access_token=[hidden]', $message);

        if (str_contains($message, 'cURL error 60')) {
            return 'Meta Ads sync failed: SSL certificate verification failed on this local server. Set a valid PHP CA certificate bundle, or keep META_ADS_VERIFY_SSL=false only for local testing.';
        }

        return $message;
    }

    private function metaAdAccountId(string $accountId): string
    {
        return str_starts_with($accountId, 'act_') ? $accountId : 'act_' . $accountId;
    }

    private function metaBudget(array $campaign, $fallback): float
    {
        $budget = data_get($campaign, 'daily_budget') ?: data_get($campaign, 'lifetime_budget');
        return filled($budget) ? round(((float) $budget) / 100, 2) : (float) $fallback;
    }

    private function metaDate(?string $date): ?string
    {
        return filled($date) ? date('Y-m-d', strtotime($date)) : null;
    }

    private function metaStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'ACTIVE' => 'active',
            'PAUSED' => 'paused',
            'DELETED', 'ARCHIVED' => 'archived',
            default => 'inactive',
        };
    }

    private function metaActionValue(array $actions, array $actionTypes): float
    {
        foreach ($actionTypes as $actionType) {
            foreach ($actions as $action) {
                if (data_get($action, 'action_type') === $actionType) {
                    return (float) data_get($action, 'value', 0);
                }
            }
        }

        return 0;
    }

    private function googleConfigured(): bool
    {
        return filled(config('advertisement.google.developer_token'))
            && filled(config('advertisement.google.client_id'))
            && filled(config('advertisement.google.client_secret'))
            && filled(config('advertisement.google.refresh_token'))
            && filled(config('advertisement.google.customer_id'));
    }

    private function syncGoogleAdvertisements(): array
    {
        $accessToken = $this->googleAccessToken();
        $customerId = $this->googleCustomerId(config('advertisement.google.customer_id'));
        $apiVersion = config('advertisement.google.api_version', 'v22');
        $url = "https://googleads.googleapis.com/{$apiVersion}/customers/{$customerId}/googleAds:searchStream";
        $headers = [
            'Authorization' => 'Bearer ' . $accessToken,
            'developer-token' => config('advertisement.google.developer_token'),
        ];
        $loginCustomerId = $this->googleCustomerId(config('advertisement.google.login_customer_id'));
        if (filled($loginCustomerId)) {
            $headers['login-customer-id'] = $loginCustomerId;
        }

        $response = Http::withOptions([
            'verify' => filter_var(config('advertisement.google.verify_ssl'), FILTER_VALIDATE_BOOLEAN),
        ])->timeout(60)->withHeaders($headers)->post($url, [
            'query' => "
                SELECT
                    campaign.id,
                    campaign.name,
                    campaign.status,
                    campaign.start_date,
                    campaign.end_date,
                    campaign_budget.amount_micros,
                    metrics.cost_micros,
                    metrics.impressions,
                    metrics.clicks,
                    metrics.conversions,
                    metrics.conversions_value
                FROM campaign
                WHERE campaign.status != 'REMOVED'
                    AND segments.date DURING LAST_30_DAYS
            ",
        ]);

        if ($response->failed()) {
            $message = $this->googleErrorMessage($response->json(), $response->body());
            throw new Exception('Google Ads sync failed: ' . $message, 422);
        }

        $campaigns = [];
        foreach ($response->json() ?? [] as $batch) {
            foreach ($batch['results'] ?? [] as $result) {
                $campaign = data_get($result, 'campaign', []);
                $campaignId = (string) data_get($campaign, 'id');
                if (blank($campaignId)) {
                    continue;
                }

                if (!isset($campaigns[$campaignId])) {
                    $campaigns[$campaignId] = [
                        'campaign' => $campaign,
                        'budget_micros' => (float) data_get($result, 'campaignBudget.amountMicros', 0),
                        'cost_micros' => 0,
                        'impressions' => 0,
                        'clicks' => 0,
                        'conversions' => 0,
                        'revenue' => 0,
                    ];
                }

                $campaigns[$campaignId]['cost_micros'] += (float) data_get($result, 'metrics.costMicros', 0);
                $campaigns[$campaignId]['impressions'] += (int) data_get($result, 'metrics.impressions', 0);
                $campaigns[$campaignId]['clicks'] += (int) data_get($result, 'metrics.clicks', 0);
                $campaigns[$campaignId]['conversions'] += (float) data_get($result, 'metrics.conversions', 0);
                $campaigns[$campaignId]['revenue'] += (float) data_get($result, 'metrics.conversionsValue', 0);
            }
        }

        $syncedAt = now();
        $count = 0;
        foreach ($campaigns as $campaignId => $campaignData) {
            $campaign = $campaignData['campaign'];
            $advertisement = Advertisement::firstOrNew([
                'platform' => 'google',
                'campaign_id' => $campaignId,
            ]);

            $advertisement->fill([
                'campaign_name' => data_get($campaign, 'name', 'Google Campaign'),
                'ad_account_id' => $customerId,
                'start_date' => $this->googleDate(data_get($campaign, 'startDate')),
                'end_date' => $this->googleDate(data_get($campaign, 'endDate')),
                'budget' => round($campaignData['budget_micros'] / 1000000, 2),
                'spend' => round($campaignData['cost_micros'] / 1000000, 2),
                'impressions' => $campaignData['impressions'],
                'reach' => 0,
                'clicks' => $campaignData['clicks'],
                'conversions' => (int) round($campaignData['conversions']),
                'revenue' => round($campaignData['revenue'], 2),
                'status' => $this->googleStatus(data_get($campaign, 'status')),
                'source' => 'google_api',
                'last_synced_at' => $syncedAt,
            ]);

            $advertisement->save();
            $count++;
        }

        return [
            'synced' => true,
            'count' => $count,
            'message' => $count . ' Google campaign(s) synced successfully.',
        ];
    }

    private function googleAccessToken(): string
    {
        $response = Http::withOptions([
            'verify' => filter_var(config('advertisement.google.verify_ssl'), FILTER_VALIDATE_BOOLEAN),
        ])->asForm()->timeout(30)->post('https://www.googleapis.com/oauth2/v3/token', [
            'grant_type' => 'refresh_token',
            'client_id' => config('advertisement.google.client_id'),
            'client_secret' => config('advertisement.google.client_secret'),
            'refresh_token' => config('advertisement.google.refresh_token'),
        ]);

        if ($response->failed() || blank(data_get($response->json(), 'access_token'))) {
            $error = data_get($response->json(), 'error');
            $description = data_get($response->json(), 'error_description');
            $message = filled($error) && filled($description)
                ? $error . ': ' . $description
                : data_get($response->json(), 'error_description', data_get($response->json(), 'error', $response->body()));
            throw new Exception('Google Ads token refresh failed: ' . $message, 422);
        }

        return data_get($response->json(), 'access_token');
    }

    private function googleErrorMessage(?array $response, string $fallback): string
    {
        $reason = data_get($response, 'error.details.0.reason');
        if ($reason === 'SERVICE_DISABLED') {
            $activationUrl = data_get($response, 'error.details.0.metadata.activationUrl');
            $message = 'Google Ads API is disabled for the Google Cloud project linked to these OAuth credentials. Enable Google Ads API in Google Cloud Console, then retry after a few minutes.';

            return filled($activationUrl) ? $message . ' Activation URL: ' . $activationUrl : $message;
        }

        $authenticationError = data_get($response, 'error.details.0.errors.0.errorCode.authenticationError');
        if ($authenticationError === 'NOT_ADS_USER') {
            return 'The Google account used to create the OAuth refresh token is not linked to any Google Ads account. Add that Gmail user to the Google Ads account, or generate a new refresh token using a Google account that has access to the Ads account.';
        }

        $authorizationError = data_get($response, 'error.details.0.errors.0.errorCode.authorizationError');
        if ($authorizationError === 'USER_PERMISSION_DENIED') {
            return 'The Google account used for the OAuth refresh token does not have access to this Google Ads customer. Accept the pending Google Ads invite for that email, confirm GOOGLE_ADS_LOGIN_CUSTOMER_ID is the manager account, then regenerate the refresh token and retry.';
        }

        return data_get($response, 'error.message', $fallback);
    }

    private function googleCustomerId(?string $customerId): ?string
    {
        return filled($customerId) ? preg_replace('/\D+/', '', $customerId) : null;
    }

    private function googleDate(?string $date): ?string
    {
        return filled($date) ? date('Y-m-d', strtotime($date)) : null;
    }

    private function googleStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'ENABLED' => 'active',
            'PAUSED' => 'paused',
            'REMOVED' => 'archived',
            default => 'inactive',
        };
    }
}
