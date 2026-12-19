<?php

namespace App\Services;

use App\Enums\Role as EnumRole;
use App\Mail\MarketingCampaignMail;
use App\Models\MessageCampaign;
use App\Models\MessageLog;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MessageCampaignService
{
    public function list(Request $request)
    {
        $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
        $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
        $orderColumn = $request->get('order_column') ?? 'id';
        $orderType = $request->get('order_type') ?? 'desc';

        return MessageCampaign::query()
            ->withCount([
                'logs',
                'logs as sent_logs_count' => fn ($query) => $query->where('delivery_status', 'sent'),
                'logs as failed_logs_count' => fn ($query) => $query->where('delivery_status', 'failed'),
                'logs as pending_logs_count' => fn ($query) => $query->where('delivery_status', 'pending'),
            ])
            ->when($request->filled('channel'), fn ($query) => $query->where('channel', $request->channel))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy($orderColumn, $orderType)
            ->$method($methodValue);
    }

    public function customers(Request $request)
    {
        return User::role(EnumRole::CUSTOMER)
            ->select('id', 'name', 'email', 'phone', 'country_code', 'whatsapp_opt_in', 'sms_opt_in')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($innerQuery) use ($request) {
                    $innerQuery->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%')
                        ->orWhere('phone', 'like', '%' . $request->search . '%');
                });
            })
            ->orderBy('name')
            ->limit(100)
            ->get();
    }

    public function store(Request $request): MessageCampaign
    {
        $data = $request->only([
            'title',
            'channel',
            'subject',
            'template_name',
            'provider_template_id',
            'message_body',
            'product_link',
            'customer_group',
            'schedule_type',
            'schedule_time',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('marketing-campaigns', 'public');
        }

        $campaign = MessageCampaign::create($data);
        $customers = $this->resolveCustomers($campaign, $request->input('customer_ids', []));

        foreach ($customers as $customer) {
            MessageLog::create([
                'campaign_id' => $campaign->id,
                'customer_id' => $customer->id,
                'delivery_status' => 'pending',
            ]);
        }

        if ($campaign->schedule_type === 'now') {
            $this->send($campaign);
        }

        return $campaign->fresh();
    }

    public function show(MessageCampaign $campaign): MessageCampaign
    {
        return $campaign->load(['logs.customer']);
    }

    public function send(MessageCampaign $campaign): MessageCampaign
    {
        $campaign->update(['status' => 'processing']);

        $campaign->logs()
            ->where('delivery_status', 'pending')
            ->with('customer')
            ->chunkById(100, function ($logs) use ($campaign) {
                foreach ($logs as $log) {
                    $this->sendLog($campaign, $log);
                }
            });

        $campaign->update(['status' => 'completed']);

        return $campaign->fresh();
    }

    public function sendDueScheduled(): int
    {
        $count = 0;

        MessageCampaign::where('status', 'pending')
            ->where('schedule_type', 'later')
            ->where('schedule_time', '<=', now())
            ->chunkById(20, function ($campaigns) use (&$count) {
                foreach ($campaigns as $campaign) {
                    $this->send($campaign);
                    $count++;
                }
            });

        return $count;
    }

    private function resolveCustomers(MessageCampaign $campaign, array $customerIds)
    {
        $query = User::role(EnumRole::CUSTOMER)->withCount('orders');

        if ($campaign->customer_group === 'new') {
            $query->doesntHave('orders');
        }

        if ($campaign->customer_group === 'repeat') {
            $query->has('orders', '>=', 2);
        }

        if ($campaign->customer_group === 'custom') {
            $query->whereIn('id', $customerIds);
        }

        if ($campaign->channel === 'email') {
            $query->whereNotNull('email')->where('email', '!=', '');
        }

        if ($campaign->channel === 'whatsapp') {
            $query->whereNotNull('phone')->where('whatsapp_opt_in', true);
        }

        if ($campaign->channel === 'sms') {
            $query->whereNotNull('phone')->where('sms_opt_in', true);
        }

        return $query->get();
    }

    private function sendLog(MessageCampaign $campaign, MessageLog $log): void
    {
        try {
            $response = match ($campaign->channel) {
                'email' => $this->sendEmail($campaign, $log->customer),
                'whatsapp' => $this->sendWhatsApp($campaign, $log->customer),
                'sms' => $this->sendSms($campaign, $log->customer),
            };

            $log->update([
                'delivery_status' => 'sent',
                'response' => $response,
                'sent_at' => now(),
            ]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());

            $log->update([
                'delivery_status' => 'failed',
                'response' => $exception->getMessage(),
            ]);
        }
    }

    private function sendEmail(MessageCampaign $campaign, User $customer): string
    {
        if (!$customer->email || !filter_var($customer->email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Customer email address is missing or invalid.');
        }

        if (!config('mail.mailers.smtp.host') || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password')) {
            throw new Exception('Email SMTP credentials are missing. Set MAIL_HOST, MAIL_USERNAME, and MAIL_PASSWORD in .env.');
        }

        Mail::to($customer->email)->send(new MarketingCampaignMail($campaign));

        return 'Email accepted by ' . config('mail.default') . ' mailer from ' . config('mail.from.address') . '.';
    }

    private function sendWhatsApp(MessageCampaign $campaign, User $customer): string
    {
        if (config('services.whatsapp.provider') === 'msg91') {
            return $this->sendMsg91WhatsApp($campaign, $customer);
        }

        return $this->sendMetaWhatsApp($campaign, $customer);
    }

    private function sendMetaWhatsApp(MessageCampaign $campaign, User $customer): string
    {
        $token = config('services.whatsapp.token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');

        if (!$token || !$phoneNumberId) {
            throw new Exception('WhatsApp credentials are missing. Set WHATSAPP_ACCESS_TOKEN and WHATSAPP_PHONE_NUMBER_ID.');
        }

        $response = Http::withToken($token)
            ->timeout(30)
            ->post('https://graph.facebook.com/' . config('services.whatsapp.api_version') . '/' . $phoneNumberId . '/messages', [
                'messaging_product' => 'whatsapp',
                'to' => $this->phone($customer),
                'type' => 'template',
                'template' => [
                    'name' => $campaign->template_name,
                    'language' => ['code' => config('services.whatsapp.language')],
                ],
            ]);

        if (!$response->successful()) {
            throw new Exception($response->body());
        }

        return $response->body();
    }

    private function sendMsg91WhatsApp(MessageCampaign $campaign, User $customer): string
    {
        $authkey = config('services.msg91.authkey');
        $integratedNumber = config('services.whatsapp.msg91_integrated_number');

        if (!$authkey || !$integratedNumber) {
            throw new Exception('MSG91 WhatsApp credentials are missing. Set MSG91_AUTH_KEY and WHATSAPP_INTEGRATED_NUMBER.');
        }

        if (!$campaign->template_name) {
            throw new Exception('WhatsApp template name is required.');
        }

        $template = [
            'name' => $campaign->template_name,
            'language' => [
                'code' => config('services.whatsapp.language'),
                'policy' => 'deterministic',
            ],
            'to_and_components' => [[
                'to' => [$this->phone($customer)],
                'components' => $this->whatsAppComponents($campaign),
            ]],
        ];

        if (config('services.whatsapp.msg91_namespace')) {
            $template['namespace'] = config('services.whatsapp.msg91_namespace');
        }

        $response = Http::withOptions([
            'verify' => filter_var(config('services.whatsapp.verify_ssl'), FILTER_VALIDATE_BOOLEAN),
        ])->withHeaders([
            'accept' => 'application/json',
            'authkey' => $authkey,
            'Content-Type' => 'application/json',
        ])->timeout(30)->post('https://control.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', [
            'integrated_number' => $integratedNumber,
            'content_type' => 'template',
            'payload' => [
                'messaging_product' => 'whatsapp',
                'type' => 'template',
                'template' => $template,
            ],
        ]);

        if (!$response->successful()) {
            throw new Exception($response->body());
        }

        return $response->body();
    }

    private function whatsAppComponents(MessageCampaign $campaign): array
    {
        $components = [];

        if ($campaign->image) {
            $components['header_1'] = [
                'type' => 'image',
                'value' => asset('storage/' . $campaign->image),
            ];
        }

        if ($campaign->message_body) {
            $components['body_1'] = [
                'type' => 'text',
                'value' => $campaign->message_body,
            ];
        }

        if ($campaign->product_link) {
            $components['button_1'] = [
                'subtype' => 'url',
                'type' => 'text',
                'value' => $campaign->product_link,
            ];
        }

        return $components;
    }

    private function sendSms(MessageCampaign $campaign, User $customer): string
    {
        $authkey = config('services.msg91.authkey');
        $flowId = config('services.msg91.flow_id');
        $templateId = $campaign->provider_template_id ?: $flowId;
        $productLink = $this->smsProductLink($campaign->product_link);

        if (!$authkey || !$templateId) {
            throw new Exception('MSG91 credentials are missing. Set MSG91_AUTH_KEY and MSG91_FLOW_ID or campaign SMS template id.');
        }

        $response = Http::withOptions([
            'verify' => filter_var(config('services.msg91.verify_ssl'), FILTER_VALIDATE_BOOLEAN),
        ])->withHeaders([
            'authkey' => $authkey,
            'Content-Type' => 'application/json',
        ])->timeout(30)->post('https://api.msg91.com/api/v5/flow/', [
            'template_id' => $templateId,
            'route' => (string) config('services.msg91.route'),
            'short_url' => (int) config('services.msg91.short_url'),
            'recipients' => [[
                'mobiles' => $this->phone($customer),
                'message' => $campaign->message_body,
                'alphanumeric' => $campaign->message_body,
                'product_link' => $productLink,
                'url' => $productLink,
            ]],
        ]);

        if (!$response->successful()) {
            throw new Exception($response->body());
        }

        return $response->body();
    }

    private function phone(User $customer): string
    {
        return preg_replace('/\D+/', '', (string) $customer->country_code . (string) $customer->phone);
    }

    private function smsProductLink(?string $link): ?string
    {
        if (!$link) {
            return $link;
        }

        $parts = parse_url($link);
        $path = $parts['path'] ?? '';

        if (str_starts_with($path, '/product/')) {
            $slug = trim(substr($path, strlen('/product/')), '/');
            $scheme = $parts['scheme'] ?? parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';
            $host = $parts['host'] ?? parse_url(config('app.url'), PHP_URL_HOST);

            if ($slug && $host) {
                return $scheme . '://' . $host . '/product?slug=' . $slug;
            }
        }

        return $link;
    }
}
