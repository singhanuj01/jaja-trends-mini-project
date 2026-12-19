<?php

namespace App\Services;

use App\Models\Product;
use Exception;
use App\Http\Requests\ReturnOrderRequest;
use App\Http\Requests\PaginateRequest;
use App\Models\ReturnOrder;
use App\Models\Stock;
use App\Models\User;
use App\Models\Damage;
use App\Models\CustomerLedger;
use App\Models\Order;
use App\Enums\Status;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\ProductVariation;
use App\Models\StockTax;
use Carbon\Carbon;
use App\Models\Tax;


class ReturnOrderService
{

    public object $returnOrder;
    protected array $returnOrderFilter = [
        'user_id',
        'date',
        'reference_no',
        'return_type',
        'upi_address',
        'order_id',
        'total',
        'reason',
        'except'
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
            $orderType   = $request->get('order_type') ?? 'desc';

            return ReturnOrder::with('user')->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->returnOrderFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "user_id") {
                                $query->where($key, $request);
                            } else if ($key == "date" && !empty($request)) {
                                $date_start = date('Y-m-d 00:00:00', strtotime($request));
                                $date_end   = date('Y-m-d 23:59:59', strtotime($request));
                                $query->where($key, '>=', $date_start)->where($key, '<=', $date_end);
                            } else {
                                $query->where($key, 'like', '%' . $request . '%');
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    // public function store(ReturnOrderRequest $request): object
    // {
    //     dd($request);
    //     try {
    //         DB::transaction(function () use ($request) {
    //             $year = date('Y');
    //             $prefix = 'CN' . $year;  // Prefix for the bill number

    //             // Define the file path where the last serial number will be stored
    //             $serialFilePath = storage_path('app/last_serial.txt');

    //             // Check if the file exists. If not, create it and initialize the serial number.
    //             if (!file_exists($serialFilePath)) {
    //                 // Initialize the serial number as '000000000001'
    //                 file_put_contents($serialFilePath, '000000000001');
    //             }

    //             // Read the last serial number from the file
    //             $lastSerial = (int)file_get_contents($serialFilePath);

    //             // Increment the serial number by 1
    //             $newSerial = str_pad($lastSerial + 1, 12, '0', STR_PAD_LEFT);

    //             // Store the new serial number back to the file
    //             file_put_contents($serialFilePath, $newSerial);

    //             // Final bill number format
    //             $creditNumber = $prefix . $newSerial;
    //             $this->returnOrder = ReturnOrder::create([
    //                 'user_id'      => $request->user_id,
    //                 'date'         => date('Y-m-d H:i:s', strtotime($request->date)),
    //                 'reference_no' => $request->reference_no,
    //                 'order_id'     => $request->order_id,
    //                 'upi_address'  => $request->upi_address,
    //                 'payment_method' => $request->payment_method_name,
    //                 'credit_no'    => $creditNumber,
    //                 'subtotal'     => $request->subtotal,
    //                 'tax'          => $request->tax,
    //                 'discount'     => $request->discount,
    //                 'total'        => $request->total,
    //                 'reason'       => $request->reason ? $request->reason : ""
    //             ]);

    //             if ($request->products) {
    //                 $model_id = $this->returnOrder->id;
    //                 $products = json_decode($request->products, true);
    //                 $taxes    = Tax::all()->keyBy('id');
    //                 foreach ($products as $product) {
    //                     $stock = Stock::create([
    //                         'model_type'      => ReturnOrder::class,
    //                         'model_id'        => $model_id,
    //                         'item_type'       => $product['is_variation'] ? ProductVariation::class : Product::class,
    //                         'item_id'         => $product['item_id'],
    //                         'variation_names' => $product['variation_names'],
    //                         'product_id'      => $product['product_id'],
    //                         'price'           => $product['price'],
    //                         'quantity'        => $product['quantity'],
    //                         'discount'        => $product['total_discount'],
    //                         'tax'             => $product['total_tax'],
    //                         'subtotal'        => $product['subtotal'],
    //                         'total'           => $product['total'],
    //                         'sku'             => $product['sku'],
    //                         'status'          => Status::ACTIVE
    //                     ]);

    //                     if (isset($product['tax_id']) && count($product['tax_id']) > 0) {
    //                         foreach ($product['tax_id'] as $tax_id) {
    //                             if (isset($taxes[$tax_id])) {
    //                                 $tax = $taxes[$tax_id];
    //                                 StockTax::create([
    //                                     'stock_id'   => $stock->id,
    //                                     'product_id' => $product['product_id'],
    //                                     'tax_id'     => $tax->id,
    //                                     'name'       => $tax->name,
    //                                     'code'       => $tax->code,
    //                                     'tax_rate'   => $tax->tax_rate,
    //                                     'tax_amount' => ($tax->tax_rate * ($product['price'] * $product['quantity'])) / 100,
    //                                 ]);
    //                             }
    //                         }
    //                     }
    //                 }
    //             }
    //             if ($request->file) {
    //                 $this->returnOrder->addMediaFromRequest('file')->toMediaCollection('returnOrder');
    //             }
    //         });
    //         return $this->returnOrder;
    //     } catch (Exception $exception) {
    //         Log::info($exception->getMessage());
    //         DB::rollBack();
    //         throw new Exception($exception->getMessage(), 422);
    //     }
    // }

    public function store(ReturnOrderRequest $request): object
    {
        // dd($request);
        try {
            DB::transaction(function () use ($request) {

                /* ================= CREDIT NOTE NO (SAME) ================= */
                $year = date('Y');
                $prefix = 'CN' . $year;
                $serialFilePath = storage_path('app/last_serial.txt');

                if (!file_exists($serialFilePath)) {
                    file_put_contents($serialFilePath, '000000000001');
                }

                $lastSerial = (int) file_get_contents($serialFilePath);
                $newSerial  = str_pad($lastSerial + 1, 12, '0', STR_PAD_LEFT);
                file_put_contents($serialFilePath, $newSerial);

                $creditNumber = $prefix . $newSerial;


                if (!empty($request->order_datetime)) {
                    $returnDate = Carbon::createFromFormat('d-m-Y, h:i A', $request->order_datetime);
                } elseif (!empty($request->order_date)) {
                    $returnDate = Carbon::createFromFormat('d-m-Y', $request->order_date);
                } else {
                    $returnDate = now();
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



                /* ================= RETURN ORDER ================= */
                $this->returnOrder = ReturnOrder::create([
                    'user_id' => $request->user['id'] ?? $request->orderUser['id'] ?? null,
                    'order_id'       => $request->order['order_serial_no'],
                    'reference_no'   => $request->order['bill_no'],
                    'date'           => $returnDate,
                    'payment_method' => $request->order['payment_method_name'],
                    'credit_no'      => $creditNumber,
                    'subtotal' => $subtotal,
                    'tax'      => $tax,
                    'discount' => $discount,
                    'total'    => $total,

                    'reason'         => $request->reason ?? '',
                ]);

                /* ================= PRODUCTS ================= */
                if (!empty($request->products)) {

                    $model_id = $this->returnOrder->id;
                    $taxes    = Tax::all()->keyBy('id');

                    foreach ($request->products as $product) {

                        $stock = Stock::create([
                            'model_type'      => ReturnOrder::class,
                            'model_id'        => $model_id,
                            'item_type'       => $product['has_variation']
                                ? ProductVariation::class
                                : Product::class,
                            'item_id'         => $product['variation_id'] ?? $product['product_id'],
                            'variation_names' => $product['variation_names'] ?? null,
                            'product_id'      => $product['product_id'],
                            'price'           => (float) $product['price'],
                            'quantity'        => (int) $product['quantity'],
                            'discount'        => (float) $product['discount'],
                            'tax'             => (float) $product['tax'],
                            'subtotal'        => (float) $product['subtotal'],
                            'total'           => (float) $product['total'],
                            'sku'             => $product['hsncode'] ?? null,
                            'status'          => Status::ACTIVE,
                        ]);
                        $stocksdata =   Stock::where('model_type', Order::class)
                            ->where('product_id', $product['product_id'])->where('model_id', $request->order['id'])->where('id', $product['id'])
                            ->first();
                        if ($stocksdata) {
                            $stocksdata->return_status = 'Return Completed';
                            $stocksdata->save();
                        }

                        /* ===== TAX (AGAR FUTURE ME tax_id AAYA) ===== */
                        if (!empty($product['tax_id'])) {
                            foreach ($product['tax_id'] as $tax_id) {
                                if (isset($taxes[$tax_id])) {
                                    $tax = $taxes[$tax_id];
                                    StockTax::create([
                                        'stock_id'   => $stock->id,
                                        'product_id' => $product['product_id'],
                                        'tax_id'     => $tax->id,
                                        'name'       => $tax->name,
                                        'code'       => $tax->code,
                                        'tax_rate'   => $tax->tax_rate,
                                        'tax_amount' => ($tax->tax_rate * ($product['price'] * $product['quantity'])) / 100,
                                    ]);
                                }
                            }
                        }
                    }
                }

                /* ================= FILE ================= */
                if ($request->file) {
                    $this->returnOrder
                        ->addMediaFromRequest('file')
                        ->toMediaCollection('returnOrder');
                }

                $lastBalance = CustomerLedger::where('user_id', $request->orderUser['id'])
                    ->latest('id')
                    ->value('balance');

                $lastBalance = $lastBalance ?? 0; // agar pehli entry hai to 0

                // Naya balance calculate karo

                $newBalance = $total - $lastBalance;


                $customer = User::where('id', $request->orderUser['id'])->first();
                $orderoutlet = Order::where('order_serial_no',  $request->order['order_serial_no'])->first();

                $amount = $subtotal - ($discount ?? 0);
                CustomerLedger::create([
                    'user_id' => $request->user['id'] ?? $request->orderUser['id'] ?? null,
                    'customer' => $customer->name,
                    'order_id' => $request->order['order_serial_no'],
                    'amount' => $amount,
                    'type'   => 'Credit',
                    'tax' => $tax,
                    'outlet' => $orderoutlet->outlet_state,
                    'payment_type' => $this->returnOrder->credit_no,
                    'balance'      => $newBalance,
                    'description' => 'POS Return',


                ]);

                if ($orderoutlet) {
                    $oldPaid = (float) ($orderoutlet->refund_amount ?? 0);
                    $newPaid = $oldPaid + (float) $product['total'];
                    $orderoutlet->refund_amount = $newPaid;
                    $orderoutlet->save();
                }
            });



            return $this->returnOrder;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function show(ReturnOrder $returnOrder): ReturnOrder
    {
        try {
            return $returnOrder->load('media');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function edit(ReturnOrder $returnOrder): ReturnOrder
    {
        try {
            return $returnOrder;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(ReturnOrderRequest $request, ReturnOrder $returnOrder): object
    {
        try {
            DB::transaction(function () use ($request, $returnOrder) {
                $year = date('Y');
                $prefix = 'CN' . $year;  // Prefix for the bill number

                // Define the file path where the last serial number will be stored
                $serialFilePath = storage_path('app/last_serial.txt');

                // Check if the file exists. If not, create it and initialize the serial number.
                if (!file_exists($serialFilePath)) {
                    // Initialize the serial number as '000000000001'
                    file_put_contents($serialFilePath, '000000000001');
                }

                // Read the last serial number from the file
                $lastSerial = (int)file_get_contents($serialFilePath);

                // Increment the serial number by 1
                $newSerial = str_pad($lastSerial + 1, 12, '0', STR_PAD_LEFT);

                // Store the new serial number back to the file
                file_put_contents($serialFilePath, $newSerial);

                // Final bill number format
                $creditNumber = $prefix . $newSerial;
                $returnOrder->update([
                    'user_id'      => $request->user_id,
                    'date'         => date('Y-m-d H:i:s', strtotime($request->date)),
                    'reference_no' => $request->reference_no,
                    'order_id'     => $request->order_id,
                    'upi_address'  => $request->upi_address,
                    'credit_no'    => $creditNumber,
                    'subtotal'     => $request->subtotal,
                    'tax'          => $request->tax,
                    'discount'     => $request->discount,
                    'total'        => $request->total,
                    'reason'       => $request->reason ? $request->reason : "",
                ]);

                if ($request->products) {
                    $model_id = $returnOrder->id;
                    $products = json_decode($request->products, true);
                    if ($returnOrder->stocks) {
                        $stockIds = $returnOrder->stocks->pluck('id');
                        if (!blank($stockIds)) {
                            StockTax::whereIn('stock_id', $stockIds)->delete();
                        }
                        $returnOrder->stocks()->delete();
                    }
                    $taxes = Tax::all()->keyBy('id');
                    foreach ($products as $product) {
                        $stock = Stock::create([
                            'model_type'      => ReturnOrder::class,
                            'model_id'        => $model_id,
                            'item_type'       => $product['is_variation'] ? ProductVariation::class : Product::class,
                            'item_id'         => $product['item_id'],
                            'variation_names' => $product['variation_names'],
                            'product_id'      => $product['product_id'],
                            'price'           => $product['price'],
                            'quantity'        => $product['quantity'],
                            'discount'        => $product['total_discount'],
                            'tax'             => $product['total_tax'],
                            'subtotal'        => $product['subtotal'],
                            'total'           => $product['total'],
                            'sku'             => $product['sku'],
                            'status'          => Status::ACTIVE
                        ]);
                        if (isset($product['tax_id']) && count($product['tax_id']) > 0) {
                            foreach ($product['tax_id'] as $tax_id) {
                                if (isset($taxes[$tax_id])) {
                                    $tax = $taxes[$tax_id];
                                    StockTax::create([
                                        'stock_id'   => $stock->id,
                                        'product_id' => $product['product_id'],
                                        'tax_id'     => $tax->id,
                                        'name'       => $tax->name,
                                        'code'       => $tax->code,
                                        'tax_rate'   => $tax->tax_rate,
                                        'tax_amount' => ($tax->tax_rate * ($product['price'] * $product['quantity'])) / 100,
                                    ]);
                                }
                            }
                        }
                    }
                }
                if ($request->file) {
                    $file = $returnOrder->getFirstMedia('returnOrder');
                    if (isset($file)) {
                        $file->delete();
                    }
                    $returnOrder->addMediaFromRequest('file')->toMediaCollection('returnOrder');
                }
            });
            return $returnOrder;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(ReturnOrder $returnOrder): void
    {
        try {
            DB::transaction(function () use ($returnOrder) {
                if ($returnOrder->stocks) {
                    $stockIds = $returnOrder->stocks->pluck('id');
                    if (!blank($stockIds)) {
                        StockTax::whereIn('stock_id', $stockIds)->delete();
                    }
                    $returnOrder->stocks()->delete();
                }
                $file = $returnOrder->getFirstMedia('returnOrder');
                if ($file) {
                    $file->delete();
                }
                $returnOrder->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function downloadAttachment(ReturnOrder $returnOrder)
    {
        return $returnOrder->getMedia('returnOrder')->first();
    }

    public function changeStatuss(ReturnOrder $returnOrder, ReturnOrderRequest $request)
    {

        // dd($request);
        if ($request->same && $request->items) {

            foreach ($request->items as $product) {

                $stock = Stock::where('product_id', $product['product_id'])->where('id', $product['id'])->where('model_id', $request->id)->first();

                if ($stock) {
                    $stock->quantity += (int) $product['quantity'];
                    $stock->rto_status = 'Same RTO';
                    $stock->save();
                }
                // $stocksdata = Stock::where('product_id',  $product['product_id'])
                //     ->where('id', $product['id'])
                //     ->first();
                // if ($stocksdata) {
                //     $stocksdata->rto_status = 'Same RTO';
                //     $stocksdata->save();
                // }

                $orderdata = Order::where('bill_no',  $request->reference)->first();
                // if ($orderdata) {
                //     $orderdata->refund_amount = $product['total'];
                //     $orderdata->save();
                // }
            }

            $subtotal = 0;
            $tax = 0;
            $discount = 0;
            $total = 0;

            foreach ($request->items ?? [] as $product) {

                $subtotal += (float) $product['subtotal'];
                $tax += (float) $product['tax'];
                $discount += (float) $product['discount'];
                $total += (float) $product['total'];
            }

            $userid = ReturnOrder::where('reference_no',  $request->reference)->first();

            $orderser = Order::where('bill_no',  $request->reference)->first();
            $customer = User::where('id', $userid->user_id)->first();

            // CustomerLedger::create([
            //     'user_id' => $customer->id,
            //     'customer' => $customer->name,
            //     'order_id' => $orderser->order_serial_no,
            //     'amount' => $subtotal,
            //     'type'   => 'Credit',
            //     'tax' => $tax,
            //     'outlet' => $orderser->outlet_state,
            //     'payment_type' => $userid->credit_no,
            //     'balance'  => $total,
            //     'description' => 'POS Return Same',


            // ]);
            return $returnOrder;
        }

        /**
         * DIFFERENT PRODUCT (DAMAGED)
         */
        if ($request->damage && $request->items) {

            foreach ($request->items as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();

                // if ($stock) {
                //     $stock->quantity -= (int) $product['quantity'];
                //     $stock->save();
                // }

                $stocksdata = Stock::where('product_id',  $product['product_id'])
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Different RTO';
                    $stocksdata->save();
                }

                // Damage entry per item
                Damage::create([
                    'reference_no' => $request->reference,
                    'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal'] ?? 0),
                    'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax'] ?? 0),
                    'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount'] ?? 0),
                    'total'        => (float) preg_replace('/[^\d.]/', '', $product['total'] ?? 0),
                    'note'         => 'Different product RTO',
                ]);

                $orderdata = Order::where('bill_no',  $request->reference)->first();
                // if ($orderdata) {
                //     $orderdata->refund_amount = $product['total'];
                //     $orderdata->save();
                // }
            }

            $subtotal = 0;
            $tax = 0;
            $discount = 0;
            $total = 0;

            foreach ($request->items ?? [] as $product) {

                $subtotal += (float) $product['subtotal'];
                $tax += (float) $product['tax'];
                $discount += (float) $product['discount'];
                $total += (float) $product['total'];
            }

            $userid = ReturnOrder::where('reference_no',  $request->reference)->first();

            $orderser = Order::where('bill_no',  $request->reference)->first();
            $customer = User::where('id', $userid->user_id)->first();

            // CustomerLedger::create([
            //     'user_id' => $customer->id,
            //     'customer' => $customer->name,
            //     'order_id' => $orderser->order_serial_no,
            //     'amount' => $subtotal,
            //     'type'   => 'Credit',
            //     'tax' => $tax,
            //     'outlet' => $orderser->outlet_state,
            //     'payment_type' => $userid->credit_no,
            //     'balance'  => $total,
            //     'description' => 'POS Return Different',


            // ]);
            return $returnOrder;
        }
        return $returnOrder;
    }

    public function otherStore(ReturnOrderRequest $request): object
    {
        // dd($request);
        try {
            DB::transaction(function () use ($request) {


                if (!empty($request->order_datetime)) {
                    $returnDate = Carbon::createFromFormat('d-m-Y, h:i A', $request->order_datetime);
                } elseif (!empty($request->order_date)) {
                    $returnDate = Carbon::createFromFormat('d-m-Y', $request->order_date);
                } else {
                    $returnDate = now();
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



                /* ================= RETURN ORDER ================= */
                $this->returnOrder = ReturnOrder::create([
                    'user_id' => $request->user['id'] ?? $request->orderUser['id'] ?? null,
                    'order_id'       => $request->order['order_serial_no'],
                    'return_type'      => 'Other',
                    'date'           => $returnDate,
                    'payment_method' => $request->order['payment_method_name'],

                    'subtotal' => $subtotal,
                    'tax'      => $tax,
                    'discount' => $discount,
                    'total'    => $total,

                    'reason'         => $request->reason ?? '',
                ]);

                /* ================= PRODUCTS ================= */
                if (!empty($request->products)) {

                    $model_id = $this->returnOrder->id;
                    $taxes    = Tax::all()->keyBy('id');

                    foreach ($request->products as $product) {

                        $stock = Stock::create([
                            'model_type'      => ReturnOrder::class,
                            'model_id'        => $model_id,
                            'item_type'       => $product['has_variation']
                                ? ProductVariation::class
                                : Product::class,
                            'item_id'         => $product['variation_id'] ?? $product['product_id'],
                            'variation_names' => $product['variation_names'] ?? null,
                            'product_id'      => $product['product_id'],
                            'price'           => (float) $product['price'],
                            'quantity'        => 0, // Quantity ko 0 set kar diya gaya hai, kyunki yeh "Other" return type hai
                            'discount'        => (float) $product['discount'],
                            'tax'             => (float) $product['tax'],
                            'subtotal'        => (float) $product['subtotal'],
                            'total'           => (float) $product['total'],
                            'sku'             => $product['hsncode'] ?? null,
                            'status'          => Status::ACTIVE,
                        ]);
                        $stocksdata =   Stock::where('model_type', Order::class)
                            ->where('product_id', $product['product_id'])->where('model_id', $request->order['id'])->where('id', $product['id'])
                            ->first();
                        if ($stocksdata) {
                            $stocksdata->return_status = 'Return Completed';
                            $stocksdata->save();
                        }

                        /* ===== TAX (AGAR FUTURE ME tax_id AAYA) ===== */
                        if (!empty($product['tax_id'])) {
                            foreach ($product['tax_id'] as $tax_id) {
                                if (isset($taxes[$tax_id])) {
                                    $tax = $taxes[$tax_id];
                                    StockTax::create([
                                        'stock_id'   => $stock->id,
                                        'product_id' => $product['product_id'],
                                        'tax_id'     => $tax->id,
                                        'name'       => $tax->name,
                                        'code'       => $tax->code,
                                        'tax_rate'   => $tax->tax_rate,
                                        'tax_amount' => ($tax->tax_rate * ($product['price'] * $product['quantity'])) / 100,
                                    ]);
                                }
                            }
                        }
                    }
                }

                /* ================= FILE ================= */
                if ($request->file) {
                    $this->returnOrder
                        ->addMediaFromRequest('file')
                        ->toMediaCollection('returnOrder');
                }
            });



            return $this->returnOrder;
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function otherReturnChangeStatuss(ReturnOrder $returnOrder, ReturnOrderRequest $request)
    {

        // dd($request);
        if ($request->same && $request->items) {

            foreach ($request->items as $product) {

                $stock = Stock::where('product_id', $product['product_id'])->where('id', $product['id'])->where('model_id', $request->id)->first();

                if ($stock) {
                    $stock->quantity += 1;
                    $stock->rto_status = 'Same RTO';
                    $stock->save();
                }
            }

            return $returnOrder;
        }

        /**
         * DIFFERENT PRODUCT (DAMAGED)
         */
        if ($request->damage && $request->items) {

            foreach ($request->items as $product) {

                $stock = Stock::where('product_id', $product['product_id'])
                    ->where('variation_names', $product['variation_names'])->first();


                $stocksdata = Stock::where('product_id',  $product['product_id'])
                    ->where('id', $product['id'])
                    ->first();
                if ($stocksdata) {
                    $stocksdata->rto_status = 'Return Different ';
                    $stocksdata->save();
                }

                // Damage entry per item
                Damage::create([
                    // 'reference_no' => $request->reference,
                    'subtotal'     => (float) preg_replace('/[^\d.]/', '', $product['subtotal'] ?? 0),
                    'tax'          => (float) preg_replace('/[^\d.]/', '', $product['tax'] ?? 0),
                    'discount'     => (float) preg_replace('/[^\d.]/', '', $product['discount'] ?? 0),
                    'total'        => (float) preg_replace('/[^\d.]/', '', $product['total'] ?? 0),
                    'note'         => 'Different product Return',
                ]);
            }

            return $returnOrder;
        }
        return $returnOrder;
    }
}
