<?php

namespace App\Http\SmsGateways\Gateways;


use App\Enums\Activity;
use App\Models\SmsGateway;
use App\Services\SmsAbstract;
use Exception;
use Illuminate\Support\Facades\Log;

class Msg91 extends SmsAbstract
{
    /*
    **  CANDIDATE keys for $this->msg91_template_id; **
    ._____________________________________________________________.
    |             NAME              |         TemplateID          |
    |_______________________________|_____________________________|
    |    1. Order Placed            |   66892463d6fc0565b0701ae2  |
    |    2. Forgot Password         |   6689241ad6fc056ee142d2e3  |
    |    3. Contacting Us           |   6689232dd6fc0555d315e093  |
    |    4. Payment Success         |   668922d9d6fc0566f06e9d52  |
    |    5. Shipped                 |   6689223fd6fc0552d7532c62  |
    |    6. Ready to Ship           |   668921f6d6fc054cfe21c302  |
    |    7. OTP Authentication      |   66892196d6fc057d967ef1d2  |
    |_______________________________|_____________________________|

    */
    public string $msg91_key;
    public string $msg91_sender_id;
    public string $msg91_template_id;
    public array $msg91Templates = [
        'orderPlaced'       => '66892463d6fc0565b0701ae2',
        'forgotPassword'    => '68491d5dd6fc053da32af263',
        'contact'           => '684a931ad6fc0548617cce13',
        'payment'           => '668922d9d6fc0566f06e9d52',
        'shipped'           => '6689223fd6fc0552d7532c62',
        'readyToShip'       => '668921f6d6fc054cfe21c302',
        'otp'               => '68467c32d6fc051c61556952',
    ];

    public function __construct()
    {
        parent::__construct();

        $this->smsGateway = SmsGateway::with('gatewayOptions')->where(['slug' => 'msg91'])->first();
        if (!blank($this->smsGateway)) {
            $this->smsGatewayOption     = $this->smsGateway->gatewayOptions->pluck('value', 'option');
            $this->msg91_key            = $this->smsGatewayOption['msg91_key'];
            $this->msg91_sender_id      = $this->smsGatewayOption['msg91_sender_id'];
            $this->msg91_template_id    = $this->smsGatewayOption['msg91_template_id'];
        }
        Log::info(json_encode([
            'authkey' => $this->msg91_key,
            'template_id' => $this->msg91_template_id,
        ]));
    }

    public function status(): bool
    {
        $paymentGateways = SmsGateway::where(['slug' => 'msg91', 'status' => Activity::ENABLE])->first();
        if ($paymentGateways) {
            return true;
        }
        return false;
    }

    public function send($code, $phone, $message): void
    {
        try {

            $curl = curl_init();
            curl_setopt_array($curl, $arrr = [
                CURLOPT_URL => "https://control.msg91.com/api/v5/flow/",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode([
                    'template_id' => $this->msg91_template_id,
                    'short_url' => '0',
                    'recipients' => [
                        [
                            'mobiles' => trim($code, '+') . $phone,
                            'message' => $message,
                            'var1' => $message
                        ]
                    ],
                ]),
                CURLOPT_HTTPHEADER => [
                    "accept: application/json",
                    "authkey: " . $this->msg91_key,
                    "content-type: application/json"
                ],
            ]);

            $response = curl_exec($curl);
            Log::info("Here are the CURL FIELDS :- \n" . json_encode($arrr) . " \n After sending the SMS through curl with Msg91:- Here is the response \n" . json_encode($response));
            curl_close($curl);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
        }
    }
}
