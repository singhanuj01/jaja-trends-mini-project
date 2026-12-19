<?php

namespace App\Services;


use App\Models\Product;
use App\Models\ProductVariation;
use Exception;
use App\Models\User;
use App\Enums\Status;
use App\Models\Order;
use App\Models\CustomerLedger;
use App\Models\Stock;
use App\Models\Damage;
use App\Models\Outlet;
use App\Enums\OrderType;
use App\Models\StockTax;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\SendOrderSms;
use App\Events\SendOrderMail;
use App\Events\SendOrderPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\PosOrderRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\PaymentStatusRequest;
use App\Services\FrontendOrderService;

class OrderService
{

    public object $order;
    protected array $orderFilter = [
        'order_serial_no',
        'user_id',
        'total',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'status',
        'active',
        'source'
    ];

    protected array $exceptFilter = [
        'excepts'
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::with('transaction', 'orderProducts.product', 'orderProducts.item')->where(function ($query) {
                $query->where('payment_method', '!=', 12)
                    ->orWhere(function ($q) {
                        $q->where('payment_method', 12)
                            ->where('payment_status', 5);
                    });
            })->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date  = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('order_datetime', '>=', $first_date)->whereDate(
                        'order_datetime',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if ($key === 'item_order_id' && $request !== null && $request !== '') {
                        $query->whereHas('orderProducts', function ($orderProductQuery) use ($request) {
                            $orderProductQuery->where('item_order_id', 'like', '%' . $request . '%');
                        });
                    }

                    if (in_array($key, $this->orderFilter)) {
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
                                $query->where('order_type', '!=', $explode);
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

    public function Ledgerlist(PaginateRequest $request)
    {
        try {

            $perPage     = $request->get('per_page', 10);
            $orderColumn = $request->get('order_column', 'id');
            $orderType   = $request->get('order_by', 'asc');

            $query = CustomerLedger::query();


            if ($request->filled('user_id')) {
                $query->where('user_id', $request->user_id);
            }



            if ($request->filled('from_date') && $request->filled('to_date')) {

                $query->whereBetween('order_datetime', [
                    $request->from_date,
                    $request->to_date
                ]);
            }

            return $query->orderBy($orderColumn, $orderType)->get();
        } catch (Exception $exception) {

            Log::error($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }




    /**
     * @throws Exception
     */
    public function myOrder(PaginateRequest $request)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::where('order_type', "!=", OrderType::POS)->where(function ($query) use ($requests) {
                $query->where('user_id', auth()->user()->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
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
    public function userOrder(PaginateRequest $request, User $user)
    {
        try {
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_by') ?? 'desc';

            return Order::where('order_type', "!=", OrderType::POS)->where(function ($query) use ($requests, $user) {
                $query->where('user_id', $user->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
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
    public function posOrderStore(PosOrderRequest $request): object
    {
        // dd($request);

        try {
            DB::transaction(function () use ($request) {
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
                $outlet =  Outlet::where('id', $request->outlet_id)->first();
                // dd($outlet);
                $this->order = Order::create(
                    $request->validated() + [
                        'user_id'        => $request->customer_id,
                        'status'         => OrderStatus::CONFIRMED,
                        'payment_status' => PaymentStatus::PAID,
                        'outlet'         => $outlet->name,
                        'outlet_state'   => $outlet->state,
                        'order_datetime' => $request->order_date,
                        'bill_no'        => $billNumber

                    ]
                );

                $products = json_decode($request->products);
                if (!blank($products)) {
                    foreach ($products as $product) {

                        for ($i = 0; $i < $product->quantity; $i++) {

                            $stock = Stock::create([
                                'product_id'      => $product->product_id,
                                'model_type'      => Order::class,
                                'model_id'        => $this->order->id,
                                'item_type'       => $product->variation_id > 0 ? ProductVariation::class : Product::class,
                                'item_id'         => $product->variation_id > 0 ? $product->variation_id : $product->product_id,
                                'variation_names' => $product->variation_names,
                                'sku'             => $product->sku,
                                'hsncode'         => $product->hsncode,
                                'price'           => $product->price,
                                'quantity'        => -1, // 👈 always single quantity
                                'discount'        => $request->discount / $product->quantity,
                                'tax'             => number_format(($request->tax / $product->quantity), env('CURRENCY_DECIMAL_POINT', 2), '.', ''),
                                'subtotal'        => $request->subtotal / $product->quantity,
                                'total'           => $request->total / $product->quantity,
                                'status'          => Status::ACTIVE,
                            ]);

                            // Taxes insert per piece
                            if ($product->taxes) {
                                $productTaxArray = [];

                                foreach ($product->taxes as $tax) {
                                    $productTaxArray[] = [
                                        'stock_id'   => $stock->id,
                                        'product_id' => $product->product_id,
                                        'tax_id'     => $tax->id,
                                        'name'       => $tax->name,
                                        'code'       => $tax->code,
                                        'tax_rate'   => $tax->tax_rate,
                                        'tax_amount' => $tax->tax_amount / $product->quantity,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }

                                StockTax::insert($productTaxArray);
                            }
                        }
                    }
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->save();

                $customer = User::where('id', $request->customer_id)->first();

                $amount = $request->subtotal - ($request->discount ?? 0);
                CustomerLedger::create([
                    'user_id' => $request->customer_id,
                    'customer' => $customer->name,
                    'order_id' => $this->order->order_serial_no,
                    'amount' => $amount,
                    'tax' => $request->tax,
                    'outlet' => $this->order->outlet_state,
                    'payment_type' => $this->order->bill_no,
                    'balance'  => $request->total,
                    'description' => 'POS Order',


                ]);
            });
            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Order $order, $auth = false): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    return $order;
                } else {
                    return [];
                }
            } else {
                return $order;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function orderDetails(User $user, Order $order): Order|array
    {
        try {
            if ($order->user_id == $user->id) {
                return $order;
            } else {
                return [];
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changeStatus(Order $order, OrderStatusRequest $request, $auth = false): Order|array
    {
        // dd($request->all());

        if ($request->same && $request->products) {

            foreach ($request->products as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                if ($stock) {
                    $stock->quantity += (int) $product['quantity'];
                    $stock->save();
                }
                $stocksdata = Stock::where('model_type', Order::class)
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Same RTO';
                    $stocksdata->save();
                }
                $orderdata = Order::where('id',  $request->id)->first();
                if ($orderdata) {
                    $oldPaid = (float) ($orderdata->refund_amount ?? 0);
                    $newPaid = $oldPaid + (float) $product['total'];
                    $orderdata->refund_amount = $newPaid;
                    $orderdata->save();
                }
            }
            $year = date('Y');
            $prefix = 'CN' . $year;

            // Get the latest credit number from the DB
            $lastCredit = Order::where('credit_no', 'like', $prefix . '%')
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


            $orderdata = Order::where('id', $request->id)->first();
            if ($orderdata) {
                $orderdata->credit_no = $creditNumber;
                $orderdata->save();
            }

            $subtotal = 0;
            $tax = 0;
            $discount = 0;
            $total = 0;

            foreach ($request->products ?? [] as $product) {

                $subtotal += (float) $product['subtotal'];
                $tax += (float) $product['tax'];
                $discount += (float) $product['discount'];
                $total += (float) $product['total'];
            }

            $userid = Order::where('id', $request->id)->first();

            $customer = User::where('id', $userid->user_id)->first();
            $amount = $subtotal - ($discount ?? 0);

            CustomerLedger::create([
                'user_id' => $customer->id,
                'customer' => $customer->name,
                'order_id' => $orderdata->order_serial_no,
                'amount' => $amount,
                'type'   => 'Credit',
                'tax' => $tax,
                'outlet' => $orderdata->outlet_state,
                'payment_type' => $orderdata->credit_no,
                'balance'  => $total,
                'description' => 'POS RTO Same',


            ]);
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
                $stocksdata = Stock::where('model_type', Order::class)
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Different RTO';
                    $stocksdata->save();
                }
                $orderdata = Order::where('id',  $request->id)->first();
                if ($orderdata) {
                    $oldPaid = (float) ($orderdata->refund_amount ?? 0);
                    $newPaid = $oldPaid + (float) $product['total'];
                    $orderdata->refund_amount = $newPaid;
                    $orderdata->save();
                }

                // Damage entry per item
                Damage::create([
                    'reference_no' => $order->bill_no,
                    'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal_currency_price'] ?? 0),
                    'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax_currency'] ?? 0),
                    'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount_currency_price'] ?? 0),
                    'total'        => (float) preg_replace('/[^\d.]/', '', $product['total_currency_price'] ?? 0),
                    'note'         => 'Different product RTO',
                ]);
            }
            $year = date('Y');
            $prefix = 'CN' . $year;

            // Get the latest credit number from the DB
            $lastCredit = Order::where('credit_no', 'like', $prefix . '%')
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


            $orderdata = Order::where('id', $request->id)->first();
            if ($orderdata) {
                $orderdata->credit_no = $creditNumber;
                $orderdata->save();
            }

            $subtotal = 0;
            $tax = 0;
            $discount = 0;
            $total = 0;

            foreach ($request->products ?? [] as $product) {

                $subtotal += (float) $product['subtotal'];
                $tax += (float) $product['tax'];
                $discount += (float) $product['discount'];
                $total += (float) $product['total'];
            }

            $userid = Order::where('id', $request->id)->first();

            $customer = User::where('id', $userid->user_id)->first();

            $amount = $subtotal - ($discount ?? 0);
            CustomerLedger::create([
                'user_id' => $customer->id,
                'customer' => $customer->name,
                'order_id' => $orderdata->order_serial_no,
                'amount' => $amount,
                'type'   => 'Credit',
                'tax' => $tax,
                'outlet' => $orderdata->outlet_state,
                'payment_type' => $orderdata->credit_no,
                'balance'  => $total,
                'description' => 'POS RTO Different',


            ]);
        }


        try {

            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                        if ($order->transaction) {
                            app(PaymentService::class)->cashBack(
                                $order,
                                'credit',
                                rand(111111111111111, 99999999999999)
                            );
                        }
                    }
                    SendOrderMail::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                    SendOrderSms::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                    SendOrderPush::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                    $order->status = $request->status;
                    $order->save();
                }
            } else {
                if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                    $request->validate([
                        'reason' => 'required|max:700',
                    ]);

                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($order->transaction) {
                        app(PaymentService::class)->cashBack(
                            $order,
                            'credit',
                            rand(111111111111111, 99999999999999)
                        );
                    }
                }
                SendOrderMail::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                SendOrderSms::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                SendOrderPush::dispatch(['order_id' => $order->id, 'status' => $request->status]);
                $order->status = $request->status;
                // $order->payment_status = 5;

                $order->save();


                if ($order->status == 5 && $order->payment_method == 1 && empty($order->tracking_no)) {
                    $frontendService = new FrontendOrderService();

                    $order = Order::with('address', 'orderProducts')->where(['id' => $order->id])->first();

                    $orderRequest = $frontendService->initOrderRequest($order);
                    Log::info('after $orderRequest: ' . json_encode([$orderRequest]));
                    if (isset($orderRequest->message) && $orderRequest->message == "Failure") {
                        Log::info('orderdetails: ' . json_encode($order));
                        Log::info('courierResponse: ' . json_encode($orderRequest));
                        // DB::rollBack();

                        if (isset($orderRequest->errors) && !empty($orderRequest->errors)) {
                            $message = $orderRequest->errors;
                        } else {
                            $message = 'we are facing some technical error, please try after sometime';
                        }
                        Log::info('customerMessage: ' . $message);

                        throw new Exception($message, 422);
                    } else {
                        Log::info('after success: ' . json_encode([$orderRequest]));
                        Order::whereId($order->id)->update(['tracking_no' => $orderRequest->data->awb_number]);
                        // return $this->order;
                    }
                }
            }
            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changePaymentStatus(Order $order, PaymentStatusRequest $request, $auth = false): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->payment_status = $request->payment_status;
                    $order->save();
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->payment_status = $request->payment_status;
                $order->save();
                return $order;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Order $order): void
    {
        try {
            DB::transaction(function () use ($order) {
                if ($order?->orderProducts) {
                    $stockIds = $order?->orderProducts->pluck('id');
                    if (!blank($stockIds)) {
                        StockTax::whereIn('stock_id', $stockIds)->delete();
                    }
                    $order?->orderProducts()->delete();
                }
                $order->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function OtherOnlineStore(PosOrderRequest $request): object
    {
        // dd($request);

        try {
            DB::transaction(function () use ($request) {


                $this->order = Order::create(
                    $request->validated() + [
                        'user_id'        => $request->customer_id,
                        'status'         => OrderStatus::CONFIRMED,
                        'payment_status' => PaymentStatus::PAID,
                        'order_datetime' => date('Y-m-d H:i:s'),


                    ]
                );

                $products = json_decode($request->products);
                if (!blank($products)) {
                    foreach ($products as $product) {

                        for ($i = 0; $i < $product->quantity; $i++) {

                            $stock = Stock::create([
                                'product_id'      => $product->product_id,
                                'model_type'      => Order::class,
                                'model_id'        => $this->order->id,
                                'item_type'       => $product->variation_id > 0 ? ProductVariation::class : Product::class,
                                'item_id'         => $product->variation_id > 0 ? $product->variation_id : $product->product_id,
                                'variation_names' => $product->variation_names,
                                'sku'             => $product->sku,
                                'hsncode'         => $product->hsncode,
                                'price'           => $product->price,
                                'quantity'        => -1, //  always single quantity
                                'discount'        => $request->discount / $product->quantity,
                                'tax'             => number_format(($request->tax / $product->quantity), env('CURRENCY_DECIMAL_POINT', 2), '.', ''),
                                'subtotal'        => $request->subtotal / $product->quantity,
                                'total'           => $request->total / $product->quantity,
                                'status'          => Status::ACTIVE,
                            ]);

                            // Taxes insert per piece
                            if ($product->taxes) {
                                $productTaxArray = [];

                                foreach ($product->taxes as $tax) {
                                    $productTaxArray[] = [
                                        'stock_id'   => $stock->id,
                                        'product_id' => $product->product_id,
                                        'tax_id'     => $tax->id,
                                        'name'       => $tax->name,
                                        'code'       => $tax->code,
                                        'tax_rate'   => $tax->tax_rate,
                                        'tax_amount' => $tax->tax_amount / $product->quantity,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ];
                                }

                                StockTax::insert($productTaxArray);
                            }
                        }
                    }
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->save();

                // $customer = User::where('id', $request->customer_id)->first();

                // $amount = $request->subtotal - ($request->discount ?? 0);
                // CustomerLedger::create([
                //     'user_id' => $request->customer_id,
                //     'customer' => $customer->name,
                //     'order_id' => $this->order->order_serial_no,
                //     'amount' => $amount,
                //     'tax' => $request->tax,
                //     'outlet' => $this->order->outlet_state,
                //     'payment_type' => $this->order->bill_no,
                //     'balance'  => $request->total,
                //     'description' => 'POS Order',


                // ]);
            });
            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function otherOnlinechangeStatus(Order $order, OrderStatusRequest $request, $auth = false): Order|array
    {

        // dd($request->all());
        if ($request->same && $request->products) {

            foreach ($request->products as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                if ($stock) {
                    $stock->quantity += (int) $product['quantity'];
                    $stock->save();
                }
                $stocksdata = Stock::where('model_type', Order::class)
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Same RTO';
                    $stocksdata->save();
                }
            }
        }

        if ($request->damage && $request->products) {

            foreach ($request->products as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                $stocksdata = Stock::where('model_type', Order::class)
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Different RTO';
                    $stocksdata->save();
                }

                Damage::create([
                    // 'reference_no' => $order->bill_no,
                    'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal_currency_price'] ?? 0),
                    'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax_currency'] ?? 0),
                    'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount_currency_price'] ?? 0),
                    'total'        => (float) preg_replace('/[^\d.]/', '', $product['total_currency_price'] ?? 0),
                    'note'         => 'Different product RTO',
                ]);
            }
        }

        try {
            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }
}
