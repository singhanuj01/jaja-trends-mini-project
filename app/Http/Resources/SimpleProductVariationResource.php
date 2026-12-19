<?php

namespace App\Http\Resources;


use App\Enums\Activity;
use App\Enums\Ask;
use App\Libraries\AppLibrary;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Purchase;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class SimpleProductVariationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $mainPrice = (float)($this->product?->pnd_price ?: $this->price);
        $price = (float)($this->product?->pnd_discount_price ?: $mainPrice);
        $noReturnPrice = (float)($this->product?->pnd_no_return_price ?: $price);
        $discount = max($mainPrice - $price, 0);

        return [
            'id'                            => $this->id,
            'product_attribute_id'          => (int) $this->product_attribute_id,
            'product_attribute_option_id'   => (int) $this->product_attribute_option_id,
            'product_attribute_name'        => $this->productAttribute?->name,
            'product_attribute_option_name' => $this->productAttributeOption?->name,
            'price'                         => AppLibrary::convertAmountFormat($price),
            'currency_price'                => AppLibrary::currencyAmountFormat($price),
            'old_price'                     => AppLibrary::convertAmountFormat($mainPrice),
            'old_currency_price'            => AppLibrary::currencyAmountFormat($mainPrice),
            'no_return_price'               => AppLibrary::convertAmountFormat($noReturnPrice),
            'no_return_currency_price'      => AppLibrary::currencyAmountFormat($noReturnPrice),
            'discount'                      => AppLibrary::convertAmountFormat($discount),
            'discount_amount'               => AppLibrary::convertAmountFormat($this->product?->discount),
            'discount_percentage'           => AppLibrary::convertAmountFormat($this->product?->discount),
            'sku'                           => $this->sku,
            'stock'                         => $this->product?->show_stock_out == Activity::DISABLE ? $this->product?->can_purchasable == Ask::NO ? (int)env('NON_PURCHASE_QUANTITY') : (int)$this->stock_items_sum_quantity : 0,
            // 'stock'                         => $this->product?->show_stock_out == Activity::DISABLE ? $this->product?->can_purchasable == Ask::NO ? 100 : (int)$this->stock_items_sum_quantity : 0,
        ];
    }
}
