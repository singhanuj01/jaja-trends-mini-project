<?php

namespace App\Listeners;

use App\Events\SendOrderSms;
use App\Services\OrderSmsNotificationBuilder;
use Illuminate\Support\Facades\Log;

class SendOrderSmsNotification
{
    public function handle(SendOrderSms $event): void
    {
        try {

            $orderId = $event->info['order_id'] ?? null;
            $status  = $event->info['status'] ?? null;
            $tempId  = $event->info['tempId'] ?? null;

            if (!$orderId) {
                Log::warning('Order ID missing in SMS event');
                return;
            }

            $orderSmsNotificationBuilderService =
                new OrderSmsNotificationBuilder($orderId, $status, $tempId);

            $orderSmsNotificationBuilderService->send();
        } catch (\Exception $e) {

            Log::error('SMS Notification Error: ' . $e->getMessage());
        }
    }
}
