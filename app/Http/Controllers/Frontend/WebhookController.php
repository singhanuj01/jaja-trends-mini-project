<?php

namespace App\Http\Controllers\Frontend;

use Exception;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Services\OrderService;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\PaymentStatusRequest;
use App\Http\Resources\OrderDetailsResource;
use Illuminate\Support\Facades\Validator;

class WebhookController extends Controller
{
    private OrderService $orderService;
    public $token = '85716359ed7bfa6beb8bb67c8af5f2626531984b';
    // public $token = '6d3a5d359fa8e3f0ecadb63fc370ca30b042afcb';
    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index(Request $request)
    {
        try {
            // Log the incoming request for debugging (optional)
            Log::info('Shadowfax Webhook Received Headers:', $request->header());
            Log::info('Shadowfax Webhook Received Params:', $request->all());

            $authHeader = $request->header('Authorization');
            $expectedToken = 'Token ' . '6d3a5d359fa8e3f0ecadb63fc370ca30b042afcb'; // Replace with your actual token

            if ($authHeader !== $expectedToken) {
                Log::info('Shadowfax Webhook Received exception:', [$authHeader . '====' . $expectedToken]);
                return response()->json(['message' => 'Unauthorized'], 401);
            }


            // Validate the incoming payload
            $validatedData = $request->validate([
                'awb_number' => 'required|string',
                'order_id' => 'required|string',
                'event_timestamp' => 'required|date',
                'current_location' => 'nullable|string',
                'comments' => 'nullable|string',
                'status' => 'required|string',
                'event' => 'required|string',
                'otp_verified' => 'nullable|string|in:Y,N,NA',
                'rider_name' => 'nullable|string',
                'rider_contact' => 'nullable|string',
                'type' => 'nullable|string',
                'recipient_info.recipient' => 'nullable|string',
                'recipient_info.recipient_name' => 'nullable|string',
                'recipient_info.recipient_contact' => 'nullable|string',
                'recipient_info.recipient_signature' => 'nullable|array',
            ]);
            Log::info('Shadowfax Webhook successfully validated');
            // Process the webhook data (e.g., store in the database or trigger business logic)
            // Example: Storing the webhook data
            // WebhookData::create($validatedData);

            $order = Order::where('tracking_no', $request->awb_number)->first();
            if ($order) {
                $update = false;

                if ($request->event == "assigned_for_seller_pickup") {
                    $status = 5;
                    $update = true;
                } else if ($request->event == "picked") {
                    $status = 7;
                    $update = true;
                } else if ($request->event == "delivered") {
                    $status = 10;
                    $update = true;
                } else if ($request->event == "cancelled_by_seller") {
                    $status = 20;
                    $update = true;
                } else if ($request->event == "cancelled_by_customer") {
                    $status = 15;
                    $update = true;
                }
                if ($update) {
                    $orderStatusRequest = new OrderStatusRequest();
                    $orderStatusRequest->merge(array_merge($validatedData, ['status' => $status]));
                    new OrderDetailsResource($this->orderService->changeStatus($order, $orderStatusRequest, false));
                    Log::info('Shadowfax webhook ABOVE ORDER STATUS SUCCESSFULLY UPDATED TO ' . $status);
                } else {
                    Log::info('Shadowfax webhook UNKNOWN STATUS FOR ABOVE ORDER');
                }
            } else {
                Log::info('Shadowfax webhook ABOVE ORDER NOT FOUND');
            }

            // Respond with 200 OK to acknowledge receipt
            return response(['status' => true, 'message' => 'Request successfully accepted'], 200);;
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function returnSeller(Request $request)
    {
        try {
            // Log the incoming request for debugging (optional)
            Log::info('Shadowfax returnSeller Webhook Received:', $request->all());

            $authHeader = $request->header('Authorization');
            $expectedToken = 'Token ' . $this->token; // Replace with your actual token

            if ($authHeader !== $expectedToken) {
                Log::info('Shadowfax Webhook Received exception:', $authHeader . '====' . $expectedToken);
                return response()->json(['message' => 'Unauthorized'], 401);
            }


            // Validate the incoming payload
            $validatedData = $request->validate([
                'awb_number' => 'required|string',
                'order_id' => 'required|string',
                'event_timestamp' => 'required|date',
                'current_location' => 'nullable|string',
                'comments' => 'nullable|string',
                'status' => 'required|string',
                'event' => 'required|string',
                'otp_verified' => 'nullable|string|in:Y,N,NA',
                'rider_name' => 'nullable|string',
                'rider_contact' => 'nullable|string',
                'type' => 'nullable|string',
                'recipient_info.recipient' => 'nullable|string',
                'recipient_info.recipient_name' => 'nullable|string',
                'recipient_info.recipient_contact' => 'nullable|string',
                'recipient_info.recipient_signature' => 'nullable|array',
            ]);
            Log::info('Shadowfax returnSeller Webhook successfully validated');
            // Process the webhook data (e.g., store in the database or trigger business logic)
            // Example: Storing the webhook data
            // WebhookData::create($validatedData);

            // Respond with 200 OK to acknowledge receipt
            return response(['status' => true, 'message' => 'Request successfully accepted'], 200);;
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
