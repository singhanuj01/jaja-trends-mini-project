<?php

namespace App\Services;


use App\Models\SmsGateway;
use Illuminate\Support\Facades\Log;
use Smartisan\Settings\Facades\Settings;


class SmsService
{
    public string $gateway;

    public function gateway() : string
    {
        $this->gateway = 'msg91';
        $gatewayId     = Settings::group('site')->get('site_default_sms_gateway');
        if ($gatewayId) {
            $gateway       = SmsGateway::find($gatewayId);
            $this->gateway = $gateway->slug;
        }
        Log::info("default Gateway is : $gatewayId \n and the final gateway is {$this->gateway} ");
        return $this->gateway;
    }
}
