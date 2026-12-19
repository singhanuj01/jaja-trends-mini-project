<?php

namespace App\Services;

use App\Enums\Ask;
use Exception;
use App\Models\Product;
use App\Models\Stock;
use App\Enums\Status;
use App\Models\ProductVariation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use App\Http\Requests\PaginateRequest;
use Illuminate\Pagination\LengthAwarePaginator;

class StockService
{
    public $items;
    public $links;
    protected $stockFilter = [
        'product_name',
        'status',
        'sku',
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $this->items = [];
            $requests    = $request->all();
            $method      = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';

            $stocks =  Stock::with(['product.category', 'product.subcategory'])->where('status', Status::ACTIVE)->where(function ($query) use ($requests) {
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->stockFilter) && $request !== null && $request !== '') {
                        if ($key == "product_name") {
                            $query->whereHas('product', function ($query) use ($request) {
                                $query->where('name', 'like', '%' . $request . '%');
                            })->get();
                        } elseif ($key == "sku") {
                            $productIds = Product::where('sku', 'like', '%' . $request . '%')->pluck('id')->toArray();
                            $variationIds = ProductVariation::where('sku', 'like', '%' . $request . '%')->pluck('id')->toArray();

                            $query->where(function ($query) use ($request) {
                                $query->where('sku', 'like', '%' . $request . '%');
                            })
                                ->orWhere(function ($query) use ($productIds) {
                                    $query->where('item_type', Product::class)->whereIn('item_id', $productIds);
                                })
                                ->orWhere(function ($query) use ($variationIds) {
                                    $query->where('item_type', ProductVariation::class)->whereIn('item_id', $variationIds);
                            });
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->get();

            if (!blank($stocks)) {
                $productSkuMap = Product::whereIn('id', $stocks->where('item_type', Product::class)->pluck('item_id')->unique()->values())
                    ->pluck('sku', 'id');
                $variationSkuMap = ProductVariation::whereIn('id', $stocks->where('item_type', ProductVariation::class)->pluck('item_id')->unique()->values())
                    ->pluck('sku', 'id');

                $stocks->groupBy('product_id')?->map(function ($product) use ($productSkuMap, $variationSkuMap) {
                    $product->groupBy(function ($stock) {
                        return $stock->item_type . ':' . $stock->item_id;
                    })?->map(function ($item) use ($productSkuMap, $variationSkuMap) {
                        $itemData = $item->first();
                        $product  = $itemData['product'] ?? null;
                        $sku = $itemData['sku'] ?? null;

                        if ($itemData['item_type'] === Product::class) {
                            $sku = $productSkuMap[$itemData['item_id']] ?? $sku;
                        } elseif ($itemData['item_type'] === ProductVariation::class) {
                            $sku = $variationSkuMap[$itemData['item_id']] ?? $sku;
                        }

                        $this->items[] = [
                            'product_id'         => $item->first()['product_id'],
                            'product_name'       => $item->first()['product']['name'],
                            'category_name'      => $product?->category?->name,
                            'sub_category_name'  => $product?->subcategory?->name,
                            'variation_names'    => $item->first()['variation_names'],
                            'status'             => $item->first()['product']['status'],
                            'stock'              => $item->first()['product']['can_purchasable'] === Ask::NO ? "N/C" : $item->sum('quantity'),
                            'sku'                => $sku,

                        ];
                    });
                });
            }

            if ($method == 'paginate') {
                return $this->paginate($this->items, $methodValue, null, URL::to('/') . '/api/admin/stock');
            }

            return $this->items;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception($exception->getMessage(), 422);
        }
    }

    public function paginate(
        $items,
        $perPage = 15,
        $page = null,
        $baseUrl = null,
        $options = []
    ) {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);

        $items = $items instanceof Collection ?
            $items : Collection::make($items);

        $lap = new LengthAwarePaginator(
            $items->forPage($page, $perPage),
            $items->count(),
            $perPage,
            $page,
            $options
        );

        if ($baseUrl) {
            $lap->setPath($baseUrl);
        }

        return $lap;
    }
}
