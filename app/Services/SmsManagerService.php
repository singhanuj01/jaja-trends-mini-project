<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class SmsManagerService
{

    public object $gateway;

    public function gateway(...$args) : static
    {
        $smsMethod = '';
        Log::info(json_encode($args));
        if (count($args) > 0) {
            $smsMethod = ucfirst(array_shift($args));
        }

        if (count($args) == 0) {
            $args = null;
        }

        $className     = 'App\\Http\\SmsGateways\\Gateways\\' . $smsMethod; // Msg91.php
        $this->gateway = new $className($args);
        return $this;
    }

    public function send($code, $phone, $message)
    {
        return $this->gateway->send($code, $phone, $message);
    }

    public function status()
    {
        return $this->gateway->status();
    }

}
