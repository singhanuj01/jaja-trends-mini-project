<?php

namespace App\Services;

use Exception;
use Carbon\Carbon;
use App\Enums\Ask;
use App\Models\User;
use App\Models\Order;
use App\Models\Stock;
use App\Models\CustomerLedger;
use App\Models\Damage;
use App\Models\ReturnAndRefund;
use App\Enums\ReturnOrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Models\ReturnAndRefundProduct;
use Smartisan\Settings\Facades\Settings;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\ReturnAndRefundRequest;

class ReturnAndRefundService
{
    public object $returnAndRefund;
    protected $returnFilter = [
        'order_serial_no',
        'user_id',
        'status',
    ];

    protected $exceptFilter = [
        'excepts'
    ];

    // public $shadowfax_api_url = 'https://dale.staging.shadowfax.in/api/';   //staging
    public $shadowfax_api_url = 'https://dale.shadowfax.in/api/';    //live

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request, $auth = false)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            return ReturnAndRefund::where(function ($query) use ($requests, $auth) {
                if ($auth) {
                    $query->where('user_id', auth()->user()->id);
                }
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date  = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('created_at', '>=', $first_date)->whereDate(
                        'created_at',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->returnFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('id', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method(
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
    public function store(ReturnAndRefundRequest $request): object
    {
        // dd($request);
        try {
            $returnAndRefund = ReturnAndRefund::where('order_id', $request->order_id)->first();
            if ($returnAndRefund) {
                throw new Exception(trans('all.message.return_request_exist'), 422);
            } else {
                $order = Order::findOrFail($request->order_id);
                DB::transaction(function () use ($request, $order) {

                    $year = date('Y');
                    $prefix = 'CN' . $year;

                    // Get the latest credit number from the DB
                    $lastCredit = ReturnAndRefund::where('credit_no', 'like', $prefix . '%')
                        ->orderBy('credit_no', 'desc')
                        ->first();

                    if ($lastCredit) {
                        // Extract numeric part and increment
                        $lastNumber = (int)substr($lastCredit->credit_no, strlen($prefix));
                        $newNumber = $lastNumber + 1;
                    } else {
                        $newNumber = 1;
                    }

                    // Pad the number with leading zeros
                    $creditNumber = $prefix . str_pad($newNumber, 11, '0', STR_PAD_LEFT);

                    $this->returnAndRefund = ReturnAndRefund::create([
                        'return_reason_id' => $request->return_reason_id,
                        'note'             => $request->note ? $request->note : "",
                        'order_id'         => $request->order_id,
                        'user_id'          => Auth::user()->id,
                        'order_serial_no'  => $request->order_serial_no,
                        'upiaddress'       => $request->upiaddress,
                        'payment_method_name' => $request->payment_method_name,
                        'bill_no'          => $request->bill_no,
                        'credit_no'          => $creditNumber,
                        'status'           => ReturnOrderStatus::PENDING
                    ]);

                    $orderDiscount = (float)$order->discount / (float)$order->subtotal;


                    if ($request->products) {
                        $products = json_decode($request->products, true);
                        foreach ($products as $product) {
                            $taxPrice       = (float)$product['tax'] / $product['order_quantity'];
                            $returnTaxPrice = $taxPrice * $product['quantity'];
                            $returnDiscount = $orderDiscount * $product['return_price'];
                            $returnPrice    = ($product['return_price'] - $returnDiscount) + $returnTaxPrice;
                            $return_price = (float)$order->total / $product['order_quantity'];
                            $orderReturnprice = $return_price * $product['quantity'];
                            ReturnAndRefundProduct::create([
                                'return_and_refund_id' => $this->returnAndRefund->id,
                                'product_id'           => $product['product_id'],
                                'variation_id'         => $product['has_variation'] ? $product['variation_id'] : '',
                                'variation_names'      => $product['has_variation'] ? $product['variation_names'] : '',
                                'quantity'             => $product['quantity'],
                                'price'                => $product['price'],
                                'total'                => $product['total'],
                                // 'return_price'         => $product['return_price'], //$returnPrice, changed by s due to showing wrong amount on return on 30102024
                                'return_price'         => $orderReturnprice,
                                'user_id'              => Auth::user()->id,
                                'bank_name'            => $request->bank_name,
                                'account_number'       => $request->account_number,
                                'ifsc_code'            => $request->ifsc_code,
                                'bank_holder_name'          => $request->branch_name,
                            ]);
                        }
                    }
                    if ($request->image) {
                        foreach ($request->image as $image) {
                            $this->returnAndRefund->addMedia($image)->toMediaCollection('return');
                        }
                    }
                });
                return $this->returnAndRefund;
            }
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(ReturnAndRefund $returnAndRefund, $auth = false): ReturnAndRefund|array
    {
        try {
            if ($auth) {
                if ($returnAndRefund->user_id == Auth::user()->id) {
                    return $returnAndRefund;
                } else {
                    return [];
                }
            } else {
                return $returnAndRefund;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeStatus(ReturnAndRefund $returnAndRefund, OrderStatusRequest $request): returnAndRefund
    {

        // dd($returnAndRefund, $request);
        if ($request->same && $request->products) {

            foreach ($request->products as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                if ($stock) {
                    $stock->quantity += (int) $product['quantity'];
                    $stock->save();
                }
                $stocksdata = ReturnAndRefundProduct::where('return_and_refund_id', $request->id)->where('product_id', $product['product_id'])->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Same RTO';
                    $stocksdata->save();
                }
            }
        }

        /**
         * DIFFERENT PRODUCT (DAMAGED)
         */
        if ($request->damage && $request->products) {

            foreach ($request->products as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                // if ($stock) {
                //     $stock->quantity -= (int) $product['quantity'];
                //     $stock->save();
                // }

                $stocksdata = ReturnAndRefundProduct::where('return_and_refund_id', $request->id)->where('product_id', $product['product_id'])->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Different RTO';
                    $stocksdata->save();
                }

                // Damage entry per item
                Damage::create([
                    'reference_no' => $returnAndRefund->bill_no,
                    'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal_currency_price'] ?? 0),
                    'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax_currency'] ?? 0),
                    'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount_currency_price'] ?? 0),
                    'total'        => (float) preg_replace('/[^\d.]/', '', $product['total_currency_price'] ?? 0),
                    'note'         => 'Different product RTO',
                ]);
            }
        }


        try {

            if ($request->status == ReturnOrderStatus::REJECTED) {
                $request->validate([
                    'reason' => 'required|max:700',
                ]);

                if ($request->reason) {
                    $returnAndRefund->reject_reason = $request->reason;
                }
            }

            $order = Order::findOrFail($returnAndRefund->order_id);
            if ($order->payment_method !== 1 && Settings::group('site')->get('site_is_return_product_price_add_to_credit') === Ask::YES) {
                $user          = User::findOrFail($returnAndRefund->user_id);
                $user->balance += $returnAndRefund?->returnProducts->sum('return_price');
                $user->save();
            }

            $returnAndRefund->status = $request->status;
            $returnAndRefund->return_payment_status = "Paid";
            $date = Carbon::now();
            $returnAndRefund->return_payment_date = $date;
            $returnAndRefund->save();

            if ($request->status == ReturnOrderStatus::REJECTED && $returnAndRefund->order && $returnAndRefund->order->tracking_no) {
                $order = $returnAndRefund->order;
                $order_details = [
                    'invoice_number' => $order->order_serial_no,
                    'cod_amount'     => $order->payment_method == 1 ? $order->total : "0",
                ];
                $customer_details = [  // done
                    'contact'        => $order->order_address->phone,
                    'customer_address' => $order->order_address->address . ' ' . $order->order_address->full_name . ' ' . $order->order_address->state,
                    'pincode'        => $order->order_address->zip_code,
                ];

                $status_update = [
                    'status' => 'rts'   //return to seller
                ];

                $ch = curl_init();

                curl_setopt_array($ch, [
                    CURLOPT_URL =>  $this->shadowfax_api_url . "v3/clients/orders_update/",
                    CURLOPT_RETURNTRANSFER => TRUE,
                    CURLOPT_HEADER => FALSE,
                    CURLOPT_POST => TRUE,
                    CURLOPT_VERBOSE => true,
                    CURLOPT_POSTFIELDS => json_encode([
                        "awb_number" => $returnAndRefund->order->tracking_no,
                        'order_details' => $order_details,
                        'customer_details' => $customer_details,
                        'status_update' => $status_update,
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
                    // throw new Exception(curl_error($ch), 422);
                }
            }
            return $returnAndRefund;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }


    // public function changeStatuss(ReturnAndRefund $returnAndRefund, OrderStatusRequest $request): returnAndRefund
    // {

    //     dd($request);
    //     if ($request->same && $request->items) {

    //         foreach ($request->items as $product) {

    //             $stock = Stock::where('product_id', $product['product_id'])->where('id', $product['id'])->where('model_id', $request->id)->first();

    //             if ($stock) {
    //                 $stock->quantity += (int) $product['quantity'];
    //                 $stock->rto_status = 'Same RTO';
    //                 $stock->save();
    //             }
    //             // $stocksdata = Stock::where('product_id',  $product['product_id'])
    //             //     ->where('id', $product['id'])
    //             //     ->first();
    //             // if ($stocksdata) {
    //             //     $stocksdata->rto_status = 'Same RTO';
    //             //     $stocksdata->save();
    //             // }

    //             // $orderdata = Order::where('bill_no',  $request->reference)->first();
    //             // if ($orderdata) {
    //             //     $orderdata->refund_amount = $product['total'];
    //             //     $orderdata->save();
    //             // }
    //         }

    //         // $subtotal = 0;
    //         // $tax = 0;
    //         // $discount = 0;
    //         // $total = 0;

    //         // foreach ($request->items ?? [] as $product) {

    //         //     $subtotal += (float) $product['subtotal'];
    //         //     $tax += (float) $product['tax'];
    //         //     $discount += (float) $product['discount'];
    //         //     $total += (float) $product['total'];
    //         // }

    //         // $userid = Order::where('bill_no',  $request->reference)->first();

    //         // $customer = User::where('id', $userid->user_id)->first();

    //         // CustomerLedger::create([
    //         //     'user_id' => $customer->id,
    //         //     'customer' => $customer->name,
    //         //     'order_id' => $userid->order_serial_no,
    //         //     'amount' => $subtotal,
    //         //     'tax' => $tax,
    //         //     'payment_type' => $request->reference,
    //         //     'balance'  => $total,
    //         //     'description' => 'POS Return Same',


    //         // ]);
    //         return $returnAndRefund;
    //     }

    //     /**
    //      * DIFFERENT PRODUCT (DAMAGED)
    //      */
    //     if ($request->damage && $request->items) {

    //         foreach ($request->items as $product) {

    //             $stock = Stock::where('product_id', $product['product_id'])
    //                 ->where('variation_names', $product['variation_names'])->first();

    //             // if ($stock) {
    //             //     $stock->quantity -= (int) $product['quantity'];
    //             //     $stock->save();
    //             // }

    //             $stocksdata = Stock::where('product_id',  $product['product_id'])
    //                 ->where('id', $product['id'])
    //                 ->first();
    //             if ($stocksdata) {
    //                 $stocksdata->rto_status = 'Different RTO';
    //                 $stocksdata->save();
    //             }

    //             // Damage entry per item
    //             Damage::create([
    //                 'reference_no' => $request->reference,
    //                 'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal'] ?? 0),
    //                 'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax'] ?? 0),
    //                 'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount'] ?? 0),
    //                 'total'        => (float) preg_replace('/[^\d.]/', '', $product['total'] ?? 0),
    //                 'note'         => 'Different product RTO',
    //             ]);

    //             $orderdata = Order::where('bill_no',  $request->reference)->first();
    //             if ($orderdata) {
    //                 $orderdata->refund_amount = $product['total'];
    //                 $orderdata->save();
    //             }
    //         }

    //         $subtotal = 0;
    //         $tax = 0;
    //         $discount = 0;
    //         $total = 0;

    //         foreach ($request->items ?? [] as $product) {

    //             $subtotal += (float) $product['subtotal'];
    //             $tax += (float) $product['tax'];
    //             $discount += (float) $product['discount'];
    //             $total += (float) $product['total'];
    //         }

    //         $userid = Order::where('bill_no',  $request->reference)->first();

    //         $customer = User::where('id', $userid->user_id)->first();

    //         CustomerLedger::create([
    //             'user_id' => $customer->id,
    //             'customer' => $customer->name,
    //             'order_id' => $userid->order_serial_no,
    //             'amount' => $subtotal,
    //             'tax' => $tax,
    //             'payment_type' => $request->reference,
    //             'balance'  => $total,
    //             'description' => 'POS Return Different',


    //         ]);
    //         return $returnAndRefund;
    //     }
    //     return $returnAndRefund;
    // }
}
