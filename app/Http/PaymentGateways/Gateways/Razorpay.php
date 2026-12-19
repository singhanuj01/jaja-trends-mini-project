<?php

namespace App\Http\PaymentGateways\Gateways;

use Exception;
use Razorpay\Api\Api as RazorPayClient;
use App\Enums\Activity;
use App\Models\PaymentGateway;
use App\Services\PaymentService;
use App\Services\PaymentAbstract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Razorpay extends PaymentAbstract
{
    public mixed $response;

    public function __construct()
    {
        $paymentService = new PaymentService();
        parent::__construct($paymentService);

        $this->paymentGateway = PaymentGateway::with('gatewayOptions')
            ->where(['slug' => 'razorpay'])
            ->first();

        if (!blank($this->paymentGateway)) {

            $this->paymentGatewayOption = $this->paymentGateway
                ->gatewayOptions
                ->pluck('value', 'option');

            $this->gateway = new RazorPayClient(
                $this->paymentGatewayOption['razorpay_key'],
                $this->paymentGatewayOption['razorpay_secret']
            );
        }
    }

    public function payment($order, $request)
    {
        try {

            if (empty($request->razorpayPaymentId)) {
                throw new Exception('Razorpay payment id missing');
            }

            $payment = $this->gateway->payment->fetch($request->razorpayPaymentId);

            // अगर payment authorize है तो capture करो
            if ($payment['status'] === 'authorized') {

                $payment = $payment->capture([
                    'amount' => $order->total * 100
                ]);
            }

            // अगर payment already captured है
            if ($payment['status'] === 'captured') {

                return redirect()->route('payment.success', [
                    'paymentGateway' => 'razorpay',
                    'order' => $order->id,
                    'token' => $request->razorpayPaymentId
                ]);
            }

            throw new Exception('Payment not captured');
        } catch (Exception $e) {

            Log::error('RAZORPAY PAYMENT ERROR: ' . $e->getMessage());

            return redirect()->route('payment.fail', [
                'paymentGateway' => 'razorpay',
                'order' => $order->id
            ]);
        }
    }

    public function status(): bool
    {
        $paymentGateways = PaymentGateway::where([
            'slug' => 'razorpay',
            'status' => Activity::ENABLE
        ])->first();

        return (bool) $paymentGateways;
    }

    public function success($order, $request): \Illuminate\Http\RedirectResponse
    {
        try {

            Log::info('RAZORPAY SUCCESS HIT', $request->all());

            $paymentId = $request->token ?? $request->razorpay_payment_id ?? null;

            if (!$paymentId) {
                throw new Exception('Payment id missing');
            }

            $paymentService = new PaymentService();
            $paymentService->payment($order, 'razorpay', $paymentId);

            Log::info('ORDER PAYMENT PROCESSED', [
                'order_id' => $order->id,
                'payment_id' => $paymentId
            ]);

            return redirect()->route('payment.successful', [
                'order' => $order->id
            ]);
        } catch (\Exception $e) {

            Log::error('RAZORPAY SUCCESS ERROR: ' . $e->getMessage());

            return redirect()->route('payment.fail', [
                'paymentGateway' => 'razorpay',
                'order' => $order->id
            ]);
        }
    }

    public function fail($order, $request): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('payment.index', [
            'order' => $order,
            'paymentGateway' => 'razorpay'
        ])->with(
            'error',
            trans('all.message.something_wrong')
        );
    }

    public function cancel($order, $request): \Illuminate\Http\RedirectResponse
    {
        return redirect('/#/checkout/payment');
    }
}
