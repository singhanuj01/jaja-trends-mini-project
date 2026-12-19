<?php

namespace App\Services;

use Exception;
use App\Enums\Ask;
use App\Models\User;
use App\Enums\Status;
use App\Models\Order;
use App\Models\Stock;
use App\Enums\OrderStatus;
use App\Models\Transaction;
use App\Enums\PaymentStatus;
use App\Events\SendOrderSms;
use App\Events\SendOrderMail;
use App\Events\SendOrderPush;
use App\Events\SendOrderGotSms;
use App\Events\SendOrderGotMail;
use App\Events\SendOrderGotPush;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\FrontendOrderService;

class PaymentService
{

    public object $transaction;

    /**
     * @throws Exception
     */
    public function payment($order, $gatewaySlug, $transactionNo): object
    {
        Log::info('PAYMENT FUNCTION CALLED');

        try {

            DB::transaction(function () use ($order, $gatewaySlug, $transactionNo) {

                Log::info('start: ' . json_encode($order));

                $transaction = Transaction::where(['order_id' => $order->id])->first();

                if (!$transaction) {
                    $transaction = Transaction::create([
                        'order_id'       => $order->id,
                        'transaction_no' => $transactionNo,
                        'amount'         => $order->total,
                        'payment_method' => $gatewaySlug,
                        'sign'           => '+',
                        'type'           => 'payment'
                    ]);
                }

                $this->transaction = $transaction;

                $order->active = Ask::YES;
                $order->payment_status = PaymentStatus::PAID;
                $order->save();

                Log::info('ORDER PAYMENT UPDATED: ' . $order->id);

                Stock::where([
                    'model_id' => $order->id,
                    'model_type' => Order::class,
                    'status' => Status::INACTIVE
                ])->update(['status' => Status::ACTIVE]);
            });

            /*
        |--------------------------------------------------------------------------
        | Shipment Create (Shadowfax)
        |--------------------------------------------------------------------------
        */

            $frontendService = new FrontendOrderService();

            $order = Order::with('address', 'orderProducts')->where(['id' => $order->id])->first();

            $orderRequest = $frontendService->initOrderRequest($order);

            Log::info('Shadowfax Response: ' . json_encode([$orderRequest]));

            if (isset($orderRequest->message) && $orderRequest->message == "Failure") {

                Log::info('orderdetails: ' . json_encode($order));
                Log::info('courierResponse: ' . json_encode($orderRequest));
            } else {

                if (isset($orderRequest->data->awb_number)) {
                    Order::whereId($order->id)
                        ->update([
                            'tracking_no' => $orderRequest->data->awb_number,
                            'status' => 5
                        ]);
                }
            }

            /*
        |--------------------------------------------------------------------------
        | Notifications (Outside Transaction)
        |--------------------------------------------------------------------------
        */

            SendOrderMail::dispatch([
                'order_id' => $order->id,
                'status'   => OrderStatus::CONFIRMED
            ]);

            SendOrderSms::dispatch([
                'order_id' => $order->id,
                'status'   => OrderStatus::CONFIRMED,
                'tempId'   => 'order_pending'
            ]);

            SendOrderPush::dispatch([
                'order_id' => $order->id,
                'status'   => OrderStatus::CONFIRMED
            ]);

            SendOrderGotMail::dispatch([
                'order_id' => $order->id
            ]);

            SendOrderGotSms::dispatch([
                'order_id' => $order->id,
                'tempId'   => 'order_received'
            ]);

            SendOrderGotPush::dispatch([
                'order_id' => $order->id
            ]);

            return $this->transaction;
        } catch (Exception $exception) {

            Log::info($exception->getMessage());

            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function cashBack($order, $gatewaySlug, $transactionNo)
    {
        $transaction = Transaction::where(['order_id' => $order->id])->first();
        if ($transaction) {
            $transaction = Transaction::create([
                'order_id'       => $order->id,
                'transaction_no' => $transactionNo,
                'amount'         => $order->total,
                'payment_method' => $gatewaySlug,
                'sign'           => '-',
                'type'           => 'cash_back'
            ]);

            $user = User::find($order->user_id);
            if ($user) {
                $user->balance = ($user->balance + $order->total);
                $user->save();
            }
        }

        return $transaction;
    }
}
