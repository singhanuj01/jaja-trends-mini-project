<?php

namespace App\Services;

use Exception;
use App\Enums\Status;
use App\Models\Order;
use App\Models\Stock;
use App\Models\Outlet;
use App\Models\Address;
use App\Models\Product;
use App\Enums\OrderType;
use App\Models\StockTax;
use App\Enums\AddressType;
use App\Enums\OrderStatus;
use App\Models\OrderCoupon;
use App\Models\Coupon;
use App\Enums\SmsTemplate;
use App\Enums\PaymentStatus;
use App\Events\SendOrderSms;
use App\Models\OrderAddress;
use App\Events\SendOrderMail;
use App\Events\SendOrderPush;
use App\Models\ProductVariation;
use App\Models\OrderOutletAddress;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\OrderRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\OrderStatusRequest;

class FrontendOrderService
{

    public object $order;
    public int $paymentMethod;

    public $shadowfax_api_url = 'https://dale.staging.shadowfax.in/api/';   //staging
    // public $shadowfax_api_url = 'https://dale.shadowfax.in/api/';    //live

    protected array $frontendOrderFilter = [
        'order_serial_no',
        'user_id',
        'total',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'status',
        'active'
    ];
    protected array $exceptFilter = [
        'excepts'
    ];
    /**
     * @throws Exception
     */
    public function myOrder(PaginateRequest $request)
    {
        try {
            $requests            = $request->all();
            $method              = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue         = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $frontendOrderColumn = $request->get('order_column') ?? 'id';
            $frontendOrderType   = $request->get('order_by') ?? 'desc';

            return Order::where('order_type', "!=", OrderType::POS)->where(function ($query) {
                $query->where('payment_method', '!=', 12)
                    ->orWhere(function ($q) {
                        $q->where('payment_method', 12)
                            ->where('payment_status', 5);
                    });
            })->where(function ($query) use ($requests) {
                $query->where('user_id', auth()->user()->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->frontendOrderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int)$request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }
                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('status', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($frontendOrderColumn, $frontendOrderType)->$method(
                $methodValue
            );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }
    /**
     * @throws Exception
     */
    public function myOrderStore(OrderRequest $request): object
    {
        // dd($request);
        try {
            DB::transaction(function () use ($request) {
                $oldOrder     = Order::where(['user_id' => Auth::user()->id, 'active' => Status::INACTIVE]);
                $orderReplace = $oldOrder;
                if (!blank($oldOrder->get())) {
                    $ids          = $oldOrder->pluck('id');
                    $stock        = Stock::whereIn('model_id', $ids)->where(['model_type' => Order::class, 'status' => Status::INACTIVE]);
                    $stockReplace = $stock;
                    $stock        = $stock->get();
                    $stockIds     = $stock->pluck('id');
                    if (!blank($stockIds)) {
                        StockTax::whereIn('stock_id', $stockIds)?->delete();
                    }
                    $stockReplace?->delete();
                    OrderAddress::whereIn('order_id', $ids)->where(['user_id' => Auth::user()->id])?->delete();
                    OrderOutletAddress::whereIn('order_id', $ids)->where(['user_id' => Auth::user()->id])?->delete();
                    OrderCoupon::whereIn('order_id', $ids)->where(['user_id' => Auth::user()->id])?->delete();
                    $orderReplace->delete();
                }
                // $this->paymentMethod = $request->payment_method;


                $year = date('Y');
                $prefix = 'TE' . $year;

                // Get the latest credit number from the DB
                $lastCredit = Order::where('bill_no', 'like', $prefix . '%')
                    ->orderBy('bill_no', 'desc')
                    ->first();

                if ($lastCredit) {
                    // Extract numeric part and increment
                    $lastNumber = (int)substr($lastCredit->bill_no, strlen($prefix));
                    $newNumber = $lastNumber + 1;
                } else {
                    $newNumber = 1;
                }

                // Pad the number with leading zeros
                $billNumber = $prefix . str_pad($newNumber, 11, '0', STR_PAD_LEFT);
                $status = ($request->payment_method == 12) ? OrderStatus::CONFIRMED : OrderStatus::PENDING;
                $coupon =  Coupon::where('id', $request->coupon_id)->first();
                $this->order = Order::create(
                    $request->validated() + [
                        'user_id'        => Auth::user()->id,
                        'coupon_code' => $coupon ? $coupon->code : null,
                        'referred_by'    => Auth::user()->referred_by ?? null,
                        'status'         => OrderStatus::PENDING,
                        'payment_status' => PaymentStatus::UNPAID,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'bill_no'        => $billNumber
                    ]
                );

                $products = json_decode($request->products);
                if (!blank($products)) {
                    foreach ($products as $product) {
                        $stockId = Stock::create([
                            'product_id'      => $product->product_id,
                            'model_type'      => Order::class,
                            'model_id'        => $this->order->id,
                            'item_type'       => $product->variation_id > 0 ? ProductVariation::class : Product::class,
                            'item_id'         => $product->variation_id > 0 ? $product->variation_id : $product->product_id,
                            'variation_names' => $product->variation_names,
                            'sku'             => $product->sku,
                            'hsncode'         => $product->hsncode,
                            'price'           => $product->price,
                            'quantity'        => -$product->quantity,
                            'discount'        => $product->discount,
                            'tax'             => number_format($product->total_tax, env('CURRENCY_DECIMAL_POINT', 2), '.', ''),
                            'subtotal'        => $product->subtotal,
                            'total'           => $product->total,
                            // 'status'          => Status::INACTIVE,
                            'status'          => Status::ACTIVE,
                        ]);
                        if ($product->taxes) {
                            $j               = 0;
                            $productTaxArray = [];
                            foreach ($product->taxes as $tax) {
                                $productTaxArray[$j] = [
                                    'stock_id'   => $stockId->id,
                                    'product_id' => $product->product_id,
                                    'tax_id'     => $tax->id,
                                    'name'       => $tax->name,
                                    'code'       => $tax->code,
                                    'tax_rate'   => $tax->tax_rate,
                                    'tax_amount' => $tax->tax_amount,
                                    'created_at' => now(),
                                    'updated_at' => now()
                                ];
                                $j++;
                            }
                            StockTax::insert($productTaxArray);
                        }
                    }
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->save();
                $this->order->products = $products;

                if ($request->order_type == OrderType::DELIVERY) {
                    $shippingAddress = Address::find($request->shipping_id);
                    $billingAddress  = Address::find($request->billing_id);
                    if ($shippingAddress) {
                        // Log::info('shipping address create ho gaya hai '. $request->shipping_id );
                        $address = OrderAddress::create([
                            'order_id'     => $this->order->id,
                            'user_id'      => $shippingAddress->user_id,
                            'address_type' => AddressType::SHIPPING,
                            'full_name'    => $shippingAddress->full_name,
                            'email'        => $shippingAddress->email,
                            'country_code' => $shippingAddress->country_code,
                            'phone'        => $shippingAddress->phone,
                            'country'      => $shippingAddress->country,
                            'address'      => $shippingAddress->address,
                            'state'        => $shippingAddress->state,
                            'city'         => $shippingAddress->city,
                            'zip_code'     => $shippingAddress->zip_code,
                            'latitude'     => $shippingAddress->latitude,
                            'longitude'    => $shippingAddress->longitude,
                        ]);
                        $this->order->order_address = $address;
                    }
                    if ($billingAddress) {
                        OrderAddress::create([
                            'order_id'     => $this->order->id,
                            'user_id'      => $shippingAddress->user_id,
                            'address_type' => AddressType::BILLING,
                            'full_name'    => $billingAddress->full_name,
                            'email'        => $billingAddress->email,
                            'country_code' => $billingAddress->country_code,
                            'phone'        => $billingAddress->phone,
                            'country'      => $billingAddress->country,
                            'address'      => $billingAddress->address,
                            'state'        => $billingAddress->state,
                            'city'         => $billingAddress->city,
                            'zip_code'     => $billingAddress->zip_code,
                            'latitude'     => $billingAddress->latitude,
                            'longitude'    => $billingAddress->longitude,
                        ]);
                    }
                } elseif ($request->order_type === OrderType::PICK_UP) {
                    $outletAddress = Outlet::find($request->outlet_id);
                    if ($outletAddress) {
                        OrderOutletAddress::create([
                            'order_id'     => $this->order->id,
                            'user_id'      => $this->order->user_id,
                            'name'         => $outletAddress->name,
                            'email'        => $outletAddress->email,
                            'phone'        => $outletAddress->phone,
                            'country_code' => $outletAddress->country_code,
                            'latitude'     => $outletAddress->latitude,
                            'longitude'    => $outletAddress->longitude,
                            'city'         => $outletAddress->city,
                            'state'        => $outletAddress->state,
                            'zip_code'     => $outletAddress->zip_code,
                            'address'      => $outletAddress->address,
                        ]);
                    }
                }

                if ($request->coupon_id > 0) {
                    OrderCoupon::create([
                        'order_id'  => $this->order->id,
                        'coupon_id' => $request->coupon_id,
                        'user_id'   => Auth::user()->id,
                        'discount'  => $request->discount
                    ]);
                }

                if ($request->coupon_id > 0) {

                    $couponDdata = Coupon::where('id', $request->coupon_id)->first();
                    $coupon->increment('used_quantity');
                }
            });

            if ($request->app == "jaja" && $request->payment_method == 12) {
                $orderRequest = $this->initOrderRequest($this->order);
                if (isset($orderRequest->message) && $orderRequest->message == "Failure") {
                    Log::info('orderdetails: ' . json_encode($this->order));
                    Log::info('courierResponse: ' . json_encode($orderRequest));
                    DB::rollBack();

                    if (isset($orderRequest->errors) && !empty($orderRequest->errors)) {
                        $message = $orderRequest->errors;
                    } else {
                        $message = 'we are facing some technical error, please try after sometime';
                    }
                    Log::info('customerMessage: ' . $message);

                    throw new Exception($message, 422);
                } else {
                    $this->order->tracking_no = $orderRequest->data->awb_number;
                    Order::whereId($this->order->id)->update([
                        'tracking_no' => $this->order->tracking_no,
                        'payment_status' => PaymentStatus::PAID,
                        'status' => OrderStatus::CONFIRMED,

                    ]);
                    return $this->order;
                }
            }

            // if ($request->payment_method != 12) {
            //     $order = Order::with('address', 'orderProducts')->where(['id' => $this->order->id])->first();

            //     $orderRequest = $this->initOrderRequest($order);
            //     if (isset($orderRequest->message) && $orderRequest->message == "Failure") {
            //         Log::info('orderdetails: ' . json_encode($this->order));
            //         Log::info('courierResponse: ' . json_encode($orderRequest));
            //         DB::rollBack();

            //         if (isset($orderRequest->errors) && !empty($orderRequest->errors)) {
            //             $message = $orderRequest->errors;
            //         } else {
            //             $message = 'we are facing some technical error, please try after sometime';
            //         }
            //         Log::info('customerMessage: ' . $message);

            //         throw new Exception($message, 422);
            //     } else {
            //         $this->order->tracking_no = $orderRequest->data->awb_number;
            //         Order::whereId($this->order->id)->update(['tracking_no' => $this->order->tracking_no]);

            //     }
            // }
            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            // Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }
    public function initOrderRequest($order): object
    {
        Log::info('orderInfo: ' . json_encode([$order]));
        $order_details = [
            'client_order_id' => $order->order_serial_no,
            'cod_amount'     => $order->payment_method == 1 ? $order->total : "0", // $order->total_amount_price,
            'product_value'  => $order->total,
            'payment_mode'   => $order->payment_method == 1 ? 'COD' : 'Prepaid' // COD
        ];
        $customer_details = [  // done
            'name'           => $order->address[0]->full_name,
            'contact'        => $order->address[0]->phone,
            'address_line_1' => $order->address[0]->address,
            'city'           => $order->address[0]->city,
            'state'          => $order->address[0]->state,
            'pincode'        => $order->address[0]->zip_code,
            'latitude'       => $order->address[0]->latitude,
            'longitude'      => $order->address[0]->longitude
        ];

        $pickup_details = [ // done
            'name'           => 'Gaurav Jha',
            'contact'        => '8447182141',
            'address_line_1' => 'Khesra No 2175, Khata No 305',
            'address_line_2' => 'Singiyahi Janakpur Road, Pupri',
            'city'           => 'Sitamarhi',
            'state'          => 'Bihar',
            'pincode'        => '843320'
        ];

        $rts_details = [ // done
            'name'           => 'Gaurav Jha',
            'contact'        => '8447182141',
            'address_line_1' => 'Khesra No 2175, Khata No 305',
            'address_line_2' => 'Singiyahi Janakpur Road, Pupri',
            'city'           => 'Sitamarhi',
            'state'          => 'Bihar',
            'pincode'        => '843320'
        ];
        $product_details = []; // done

        foreach ($order->orderProducts as $product) {
            // Log::info('product ', (array)$product );
            $product_details[] = [
                'sku_id' => $product->product->sku,
                'sku_name' => $product->product->name,
                'price' => (float)$product->product->price,
                'taxes' => [
                    'total_tax' => $product->tax,
                ],
                'additional_details' => [
                    'quantity' => $product->quantity,
                ]
            ];
        }

        $curl = curl_init();
        curl_setopt_array($curl, $arrr = [
            CURLOPT_URL => $this->shadowfax_api_url . "v3/clients/orders/",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_VERBOSE => true,
            CURLOPT_POSTFIELDS => json_encode([
                'order_type' => 'marketplace',
                'order_details' => $order_details,
                'customer_details' => $customer_details,
                'pickup_details' => $pickup_details,
                'rts_details' => $rts_details,
                'product_details' => $product_details,
            ]),
            CURLOPT_HTTPHEADER => [
                "Authorization: Token " . env('SHADOWFAX_API_KEY', '6d3a5d359fa8e3f0ecadb63fc370ca30b042afcb'),
                "content-type: application/json"
            ],
        ]);
        // Log::info('cURL payload info: ', $arrr);
        $response = curl_exec($curl);
        if (curl_errno($curl)) {
            Log::info('cURL Error: ' . curl_error($curl));
            throw new Exception(curl_error($curl), 422);
        }
        // Log::info('Order Request Details:- ',json_decode($response));
        return json_decode($response);
    }
    /**
     * @throws Exception
     */
    public function show(Order $order): Order|array
    {
        try {
            if ($order->user_id == Auth::user()->id) {
                return $order;
            }
            return [];
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }
    /**
     * @throws Exception
     **/
    public function changeStatus(Order $order, OrderStatusRequest $request): Order
    {
        try {
            if ($order->user_id == Auth::user()->id) { // order mera hi hai na ?
                if ($request->status == OrderStatus::CANCELED) { // cancel kia hu kya ?
                    if ($order->status >= OrderStatus::CONFIRMED) { // order pr decision ho chuka hai?
                        throw new Exception(trans('all.message.order_confirmed'), 422);
                    } else { // 1(pending) ayega jab $order ka status tab k liye (Ab cancel karna sambhav hai)
                        if ($order->transaction) {   // paisa return process start
                            app(PaymentService::class)->cashBack(
                                $order,
                                'credit',
                                rand(111111111111111, 99999999999999)
                            );
                        }
                        SendOrderMail::dispatch(['order_id' => $order->id, 'status' => $request->status]); // chacha ko bata do cancel h
                        SendOrderSms::dispatch([
                            'order_id' => $order->id,
                            'status' => $request->status,
                            'tempId' => SmsTemplate::ORDERED // status denotes what isn't yet confirmed, should be modified accordingly
                        ]); // message bhi kar do
                        SendOrderPush::dispatch(['order_id' => $order->id, 'status' => $request->status]);

                        $stocks = Stock::where(['model_type' => Order::class, 'model_id' => $order->id])->get();
                        foreach ($stocks as $stock) {
                            $stock->status = Status::INACTIVE;
                            $stock->save();
                        };
                        $order->status = $request->status;
                        $order->save();
                        $order->cancellation_status = $this->cancelOrder($order->tracking_no);
                    }
                }
            }
            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }
    public function cancelOrder($tracking_no): object
    {
        try {
            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL =>  $this->shadowfax_api_url . "v3/clients/orders/cancel/?format={format}",
                CURLOPT_RETURNTRANSFER => TRUE,
                CURLOPT_HEADER => FALSE,
                CURLOPT_POST => TRUE,
                CURLOPT_VERBOSE => true,
                CURLOPT_POSTFIELDS => json_encode([
                    "request_id" => $tracking_no,
                    "cancel_remarks" => "Request cancelled by customer"
                ]),
                CURLOPT_HTTPHEADER => [
                    "Authorization: Token " . env('SHADOWFAX_API_KEY', '6d3a5d359fa8e3f0ecadb63fc370ca30b042afcb'),
                    "content-type: application/json"
                ],
            ]);

            $response = curl_exec($ch);
            curl_close($ch);
            if (curl_errno($ch)) {
                Log::info('cURL Error: ' . curl_error($ch));
                throw new Exception(curl_error($ch), 422);
            }
            // Log::info('Order Cancellation Details:- ',json_decode($response));
            return json_decode($response);
        } catch (\Throwable $th) {
            Log::info($th->getMessage());
            throw new Exception($th->getMessage(), 422);
        }
    }
}
