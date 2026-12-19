<?php

namespace App\Services;

use App\Enums\PurchasePaymentStatus;
use Exception;
use App\Models\Tax;
use App\Enums\Status;
use App\Models\Stock;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockTax;
use App\Models\Supplier;
use App\Enums\PurchaseStatus;
use App\Models\PurchasePayment;
use App\Models\PurchaseGoodsReturn;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\PurchaseRequest;
use App\Http\Requests\PurchasePaymentRequest;
use App\Http\Requests\PurchaseGoodsReturnRequest;
use App\Libraries\QueryExceptionLibrary;

class PurchaseService
{
    public object $purchase;
    protected array $purchaseFilter = [
        'supplier_id',
        'product_id',
        'date',
        'reference_no',
        'lot_number',
        'status',
        'total',
        'note',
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

            return Purchase::with(['supplier', 'stocks.product'])->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->purchaseFilter)) {
                        if ($key == "except") {
                            $explodes = explode('|', $request);
                            if (count($explodes)) {
                                foreach ($explodes as $explode) {
                                    $query->where('id', '!=', $explode);
                                }
                            }
                        } else {
                            if ($key == "product_id" && !empty($request)) {
                                $query->whereHas('stocks', function ($stockQuery) use ($request) {
                                    $stockQuery->where('product_id', $request);
                                });
                            } else if ($key == "supplier_id" || $key == 'status') {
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
    public function store(PurchaseRequest $request): object
    {

        // dd($request);
        try {
            DB::transaction(function () use ($request) {
                $this->purchase = Purchase::create([
                    'supplier_id'    => $request->supplier_id,
                    'lot_number'     => $request->products ? json_decode($request->products, true)[0]['lot_number'] ?? null : null,
                    'date'           => date('Y-m-d H:i:s', strtotime($request->date)),
                    'reference_no'   => $request->reference_no,
                    'subtotal'       => $request->subtotal,
                    'tax'            => $request->tax,
                    'discount'       => $request->discount,
                    'total'          => $request->total,
                    'note'           => $request->note ? $request->note : "",
                    'status'         => $request->status,
                    'payment_status' => PurchasePaymentStatus::PENDING
                ]);

                if ($request->products) {
                    $model_id = $this->purchase->id;
                    $products = json_decode($request->products, true);
                    $taxes    = Tax::all()->keyBy('id');
                    foreach ($products as $product) {
                        $stock = Stock::create([
                            'model_type'      => Purchase::class,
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
                            // 'hsncode'         => $product['hsncode'],
                            'status'          => $request->status == PurchaseStatus::RECEIVED ? Status::ACTIVE : Status::INACTIVE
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
                    $this->purchase->addMediaFromRequest('file')->toMediaCollection('purchase');
                }
            });
            return $this->purchase;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Purchase $purchase): Purchase
    {
        try {
            return $purchase->load('media');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function edit(Purchase $purchase): Purchase
    {
        try {
            return $purchase;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function update(PurchaseRequest $request, Purchase $purchase): object
    {
        // dd($request);
        try {
            DB::transaction(function () use ($request, $purchase) {
                $purchase->update([
                    'supplier_id'  => $request->supplier_id,
                    'lot_number'     => $request->products ? json_decode($request->products, true)[0]['lot_number'] ?? null : null,
                    'date'         => date('Y-m-d H:i:s', strtotime($request->date)),
                    'reference_no' => $request->reference_no,
                    'subtotal'     => $request->subtotal,
                    'tax'          => $request->tax,
                    'discount'     => $request->discount,
                    'total'        => $request->total,
                    'note'         => $request->note ? $request->note : "",
                    'status'       => $request->status
                ]);

                if ($request->products) {
                    $model_id = $purchase->id;
                    $products = json_decode($request->products, true);
                    if ($purchase->stocks) {
                        $stockIds = $purchase->stocks->pluck('id');
                        if (!blank($stockIds)) {
                            StockTax::whereIn('stock_id', $stockIds)->delete();
                        }
                        $purchase->stocks()->delete();
                    }
                    $taxes = Tax::all()->keyBy('id');
                    foreach ($products as $product) {
                        $stock = Stock::create([
                            'model_type'      => Purchase::class,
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
                            // 'hsncode'         => $product['hsncode'],
                            'status'          => $request->status == PurchaseStatus::RECEIVED ? Status::ACTIVE : Status::INACTIVE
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
                    $file = $purchase->getFirstMedia('purchase');
                    if (isset($file)) {
                        $file->delete();
                    }
                    $purchase->addMediaFromRequest('file')->toMediaCollection('purchase');
                }
            });
            return $purchase;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Purchase $purchase): void
    {
        try {
            DB::transaction(function () use ($purchase) {
                if ($purchase->stocks) {
                    $stockIds = $purchase->stocks->pluck('id');
                    if (!blank($stockIds)) {
                        StockTax::whereIn('stock_id', $stockIds)->delete();
                    }
                    $purchase->stocks()->delete();
                }
                $file = $purchase->getFirstMedia('purchase');
                $file?->delete();
                $purchase->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function downloadAttachment(Purchase $purchase)
    {
        return $purchase->getMedia('purchase')->first();
    }

    /**
     * @throws Exception
     */
    public function payment(PurchasePaymentRequest $request, Purchase $purchase): object
    {
        try {
            DB::transaction(function () use ($request, $purchase) {
                $purchasePayment = PurchasePayment::create([
                    'purchase_id'    => $purchase->id,
                    'date'           => date('Y-m-d H:i:s', strtotime($request->date)),
                    'reference_no'   => $request->reference_no,
                    'amount'         => $request->amount,
                    'payment_method' => $request->payment_method,
                ]);

                if ($request->file) {
                    $purchasePayment->addMediaFromRequest('file')->toMediaCollection('purchase_payment');
                }

                $checkPurchasePayment = PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');

                if ($checkPurchasePayment == $purchase->total) {
                    $purchase->payment_status = PurchasePaymentStatus::FULLY_PAID;
                    $purchase->save();
                }

                if ($checkPurchasePayment < $purchase->total) {
                    $purchase->payment_status = PurchasePaymentStatus::PARTIAL_PAID;
                    $purchase->save();
                }
            });
            return $purchase;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function paymentHistory(Purchase $purchase): object
    {
        try {
            return PurchasePayment::where('purchase_id', $purchase->id)->get();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function paymentDownloadAttachment(PurchasePayment $purchasePayment)
    {
        return $purchasePayment->getMedia('purchase_payment')->first();
    }

    /**
     * @throws Exception
     */
    public function paymentDestroy(Purchase $purchase, PurchasePayment $purchasePayment): void
    {
        try {
            $purchasePayment->delete();
            $checkPurchasePayment = PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');
            if ($checkPurchasePayment < $purchase->total && $checkPurchasePayment !== 0) {
                $purchase->payment_status = PurchasePaymentStatus::PARTIAL_PAID;
                $purchase->save();
            }

            if ($checkPurchasePayment == 0) {
                $purchase->payment_status = PurchasePaymentStatus::PENDING;
                $purchase->save();
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function supplierLedger(PaginateRequest $request)
    {
        try {
            $supplierId = $request->get('supplier_id');

            $purchases = Purchase::with(['supplier', 'stocks.product', 'purchasePayment'])
                ->when($supplierId, fn($query) => $query->where('supplier_id', $supplierId))
                ->get()
                ->flatMap(function ($purchase) {
                    $rows = collect([[
                        'id'               => $purchase->id,
                        'type'             => 'Purchase',
                        'transaction_type' => 'Purchase',
                        'date'             => $purchase->date,
                        'created_at'       => $purchase->date,
                        'supplier_id'      => $purchase->supplier_id,
                        'supplier'         => $purchase->supplier?->name,
                        'supplier_state'   => $purchase->supplier?->state,
                        'reference_no'     => $purchase->reference_no,
                        'product'          => $purchase->stocks->pluck('product.name')->filter()->implode(', '),
                        'variation'        => $purchase->stocks->pluck('variation_names')->filter()->implode(', '),
                        'qty'              => $purchase->stocks->sum('quantity'),
                        'subtotal'         => (float)$purchase->subtotal,
                        'tax'              => (float)$purchase->tax,
                        'amount'           => (float)$purchase->total,
                        'dn_no'            => '',
                        'cn_no'            => '',
                    ]]);

                    $payments = $purchase->purchasePayment->map(function ($payment) use ($purchase) {
                        return [
                            'id'               => $payment->id,
                            'type'             => 'Payment',
                            'transaction_type' => 'Payment',
                            'date'             => $payment->date,
                            'created_at'       => $payment->date,
                            'supplier_id'      => $purchase->supplier_id,
                            'supplier'         => $purchase->supplier?->name,
                            'supplier_state'   => $purchase->supplier?->state,
                            'reference_no'     => $payment->reference_no,
                            'product'          => '',
                            'variation'        => '',
                            'qty'              => '',
                            'subtotal'         => (float)$payment->amount,
                            'tax'              => 0,
                            'amount'           => (float)$payment->amount,
                            'dn_no'            => '',
                            'cn_no'            => '',
                        ];
                    });

                    return $rows->merge($payments);
                });

            $returns = PurchaseGoodsReturn::with(['supplier', 'product'])
                ->when($supplierId, fn($query) => $query->where('supplier_id', $supplierId))
                ->get()
                ->map(function ($return) {
                    return [
                        'id'               => $return->id,
                        'type'             => 'Goods Return',
                        'transaction_type' => 'Goods Return',
                        'date'             => $return->date,
                        'created_at'       => $return->date,
                        'supplier_id'      => $return->supplier_id,
                        'supplier'         => $return->supplier?->name,
                        'supplier_state'   => $return->supplier?->state,
                        'reference_no'     => '',
                        'product'          => $return->product?->name,
                        'variation'        => $return->variation_names,
                        'qty'              => $return->quantity,
                        'subtotal'         => (float)$return->subtotal,
                        'tax'              => (float)$return->tax,
                        'amount'           => (float)$return->amount,
                        'dn_no'            => $return->dn_no,
                        'cn_no'            => $return->cn_no,
                    ];
                });

            return $purchases->merge($returns)->sortBy('created_at')->values();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function supplierSummary(PaginateRequest $request)
    {
        try {
            $supplierId = $request->get('supplier_id');

            return Supplier::with(['purchases.purchasePayment', 'purchaseGoodsReturns'])
                ->when($supplierId, fn($query) => $query->where('id', $supplierId))
                ->get()
                ->map(function ($supplier) {
                    $total = (float)$supplier->purchases->sum('total');
                    $paid = (float)$supplier->purchases->sum(fn($purchase) => $purchase->purchasePayment->sum('amount'));
                    $returned = (float)$supplier->purchaseGoodsReturns->sum('amount');
                    $due = max($total - $paid - $returned, 0);

                    return [
                        'supplier'       => $supplier,
                        'total_amount'   => $total,
                        'total_paid'     => $paid,
                        'total_return'   => $returned,
                        'total_due'      => $due,
                        'payment_status' => $paid <= 0 && $due > 0 ? 'Unpaid' : ($due <= 0 ? 'Full Paid' : 'Partial'),
                    ];
                })->values();
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function supplierPayment(array $data): void
    {
        try {
            DB::transaction(function () use ($data) {
                $supplierId = $data['supplier_id'];
                $amount = (float)$data['amount'];
                $supplierDue = $this->supplierDue($supplierId);

                if ($amount <= 0 || $amount > $supplierDue) {
                    throw new Exception(trans('all.message.price_total_invalid'), 422);
                }

                $purchases = Purchase::with('purchasePayment')
                    ->where('supplier_id', $supplierId)
                    ->orderBy('date')
                    ->get();

                foreach ($purchases as $purchase) {
                    if ($amount <= 0) {
                        break;
                    }

                    $purchaseDue = max((float)$purchase->total - (float)$purchase->purchasePayment->sum('amount'), 0);
                    if ($purchaseDue <= 0) {
                        continue;
                    }

                    $payAmount = min($purchaseDue, $amount);
                    PurchasePayment::create([
                        'purchase_id'    => $purchase->id,
                        'date'           => date('Y-m-d H:i:s', strtotime($data['date'])),
                        'reference_no'   => $data['reference_no'] ?? null,
                        'amount'         => $payAmount,
                        'payment_method' => $data['payment_method'],
                    ]);

                    $this->syncPurchasePaymentStatus($purchase);
                    $amount -= $payAmount;
                }
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function goodsReturnList(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';

            return PurchaseGoodsReturn::with(['supplier', 'product'])
                ->when(!empty($requests['supplier_id']), fn($query) => $query->where('supplier_id', $requests['supplier_id']))
                ->when(!empty($requests['product_id']), fn($query) => $query->where('product_id', $requests['product_id']))
                ->when(!empty($requests['dn_no']), fn($query) => $query->where('dn_no', 'like', '%' . $requests['dn_no'] . '%'))
                ->when(!empty($requests['cn_no']), fn($query) => $query->where('cn_no', 'like', '%' . $requests['cn_no'] . '%'))
                ->orderBy('id', 'desc')
                ->$method($methodValue);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function goodsReturnStore(PurchaseGoodsReturnRequest $request): PurchaseGoodsReturn
    {
        try {
            DB::transaction(function () use ($request) {
                $product = Product::findOrFail($request->product_id);
                $variation = $request->variation_id ? ProductVariation::findOrFail($request->variation_id) : null;
                $quantity = (int)$request->quantity;
                $cost = $this->purchaseReturnCost($request->supplier_id, $product->id, $variation?->id, (float)$request->price);
                $price = $cost['unit_total'];
                $subtotal = $cost['unit_subtotal'] * $quantity;
                $tax = $cost['unit_tax'] * $quantity;
                $amount = $price * $quantity;
                $dnNo = $this->generateDnNo();

                $this->purchase = PurchaseGoodsReturn::create([
                    'supplier_id'     => $request->supplier_id,
                    'product_id'      => $product->id,
                    'item_type'       => $variation ? ProductVariation::class : Product::class,
                    'item_id'         => $variation ? $variation->id : $product->id,
                    'variation_names' => $request->variation_names,
                    'sku'             => $variation?->sku ?: $request->sku ?: $product->sku,
                    'dn_no'           => $dnNo,
                    'cn_no'           => $request->cn_no,
                    'date'            => date('Y-m-d H:i:s', strtotime($request->date)),
                    'price'           => $price,
                    'quantity'        => $quantity,
                    'subtotal'        => $subtotal,
                    'tax'             => $tax,
                    'amount'          => $amount,
                    'note'            => $request->note,
                ]);

                Stock::create([
                    'model_type'      => PurchaseGoodsReturn::class,
                    'model_id'        => $this->purchase->id,
                    'item_type'       => $variation ? ProductVariation::class : Product::class,
                    'item_id'         => $variation ? $variation->id : $product->id,
                    'variation_names' => $request->variation_names,
                    'product_id'      => $product->id,
                    'price'           => $cost['unit_subtotal'],
                    'quantity'        => -$quantity,
                    'discount'        => 0,
                    'tax'             => $tax,
                    'subtotal'        => $subtotal,
                    'total'           => $amount,
                    'sku'             => $variation?->sku ?: $request->sku ?: $product->sku,
                    'status'          => Status::ACTIVE,
                ]);
            });

            return $this->purchase;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function goodsReturnUpdate(PurchaseGoodsReturnRequest $request, PurchaseGoodsReturn $purchaseGoodsReturn): PurchaseGoodsReturn
    {
        try {
            DB::transaction(function () use ($request, $purchaseGoodsReturn) {
                $variation = $request->variation_id ? ProductVariation::findOrFail($request->variation_id) : null;
                $product = Product::findOrFail($request->product_id);
                $quantity = (int)$request->quantity;
                $cost = $this->purchaseReturnCost($request->supplier_id, $product->id, $variation?->id, (float)$request->price);
                $price = $cost['unit_total'];
                $subtotal = $cost['unit_subtotal'] * $quantity;
                $tax = $cost['unit_tax'] * $quantity;
                $amount = $price * $quantity;

                $purchaseGoodsReturn->update([
                    'supplier_id'     => $request->supplier_id,
                    'product_id'      => $product->id,
                    'item_type'       => $variation ? ProductVariation::class : Product::class,
                    'item_id'         => $variation ? $variation->id : $product->id,
                    'variation_names' => $request->variation_names,
                    'sku'             => $variation?->sku ?: $request->sku ?: $product->sku,
                    'cn_no'           => $request->cn_no,
                    'date'            => date('Y-m-d H:i:s', strtotime($request->date)),
                    'price'           => $price,
                    'quantity'        => $quantity,
                    'subtotal'        => $subtotal,
                    'tax'             => $tax,
                    'amount'          => $amount,
                    'note'            => $request->note,
                ]);

                $purchaseGoodsReturn->stocks()->delete();
                Stock::create([
                    'model_type'      => PurchaseGoodsReturn::class,
                    'model_id'        => $purchaseGoodsReturn->id,
                    'item_type'       => $variation ? ProductVariation::class : Product::class,
                    'item_id'         => $variation ? $variation->id : $product->id,
                    'variation_names' => $request->variation_names,
                    'product_id'      => $product->id,
                    'price'           => $cost['unit_subtotal'],
                    'quantity'        => -$quantity,
                    'discount'        => 0,
                    'tax'             => $tax,
                    'subtotal'        => $subtotal,
                    'total'           => $amount,
                    'sku'             => $variation?->sku ?: $request->sku ?: $product->sku,
                    'status'          => Status::ACTIVE,
                ]);
            });

            return $purchaseGoodsReturn;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function allProductVariations(Product $product)
    {
        return ProductVariation::where('product_id', $product->id)
            ->with(['productAttribute:id,name', 'productAttributeOption:id,name'])
            ->get()
            ->map(function ($variation) {
                return [
                    'id' => $variation->id,
                    'name' => trim(($variation->productAttribute?->name ? $variation->productAttribute->name . ': ' : '') . $variation->productAttributeOption?->name),
                    'sku' => $variation->sku,
                    'price' => $variation->price,
                ];
            });
    }

    public function goodsReturnCost(array $data): array
    {
        return $this->purchaseReturnCost(
            (int)$data['supplier_id'],
            (int)$data['product_id'],
            !empty($data['variation_id']) ? (int)$data['variation_id'] : null,
            0
        );
    }

    private function supplierDue(int $supplierId): float
    {
        $purchaseTotal = (float)Purchase::where('supplier_id', $supplierId)->sum('total');
        $paidTotal = (float)PurchasePayment::whereHas('purchase', fn($query) => $query->where('supplier_id', $supplierId))->sum('amount');
        $returnTotal = (float)PurchaseGoodsReturn::where('supplier_id', $supplierId)->sum('amount');

        return max($purchaseTotal - $paidTotal - $returnTotal, 0);
    }

    private function syncPurchasePaymentStatus(Purchase $purchase): void
    {
        $paid = (float)PurchasePayment::where('purchase_id', $purchase->id)->sum('amount');

        if ($paid >= (float)$purchase->total) {
            $purchase->payment_status = PurchasePaymentStatus::FULLY_PAID;
        } elseif ($paid > 0) {
            $purchase->payment_status = PurchasePaymentStatus::PARTIAL_PAID;
        } else {
            $purchase->payment_status = PurchasePaymentStatus::PENDING;
        }

        $purchase->save();
    }

    private function purchaseReturnCost(int $supplierId, int $productId, ?int $variationId = null, float $fallbackPrice = 0): array
    {
        $stock = Stock::query()
            ->where('model_type', Purchase::class)
            ->where('product_id', $productId)
            ->when($variationId, function ($query) use ($variationId) {
                $query->where('item_type', ProductVariation::class)->where('item_id', $variationId);
            })
            ->when(!$variationId, function ($query) use ($productId) {
                $query->where('item_type', Product::class)->where('item_id', $productId);
            })
            ->whereHas('purchase', function ($query) use ($supplierId) {
                $query->where('supplier_id', $supplierId);
            })
            ->orderByDesc('id')
            ->first();

        if (!$stock || (int)$stock->quantity === 0) {
            return [
                'unit_subtotal' => $fallbackPrice,
                'unit_tax'      => 0,
                'unit_total'    => $fallbackPrice,
            ];
        }

        $quantity = abs((int)$stock->quantity);

        return [
            'unit_subtotal' => round(((float)$stock->subtotal) / $quantity, 6),
            'unit_tax'      => round(((float)$stock->tax) / $quantity, 6),
            'unit_total'    => round(((float)$stock->total) / $quantity, 6),
        ];
    }

    private function generateDnNo(): string
    {
        do {
            $dnNo = 'DN' . random_int(100000, 999999);
        } while (PurchaseGoodsReturn::where('dn_no', $dnNo)->exists());

        return $dnNo;
    }
}
