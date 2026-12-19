<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductPndResource extends JsonResource
{
    public function toArray($request): array
    {
        $latestPurchaseStock = $this?->latestPurchaseStock;
        $finalUnitCost = $this->buying_price;

        if ($latestPurchaseStock) {
            $quantity = abs((float) $latestPurchaseStock->quantity);
            $purchaseTax = (float) ($latestPurchaseStock?->purchase?->tax ?? 0);
            $finalUnitCost = (float) $latestPurchaseStock->price + ($quantity > 0 ? $purchaseTax / $quantity : 0);
        }

        return [
            'id'                         => $this->id,
            'name'                       => $this->name,
            'sku'                        => $this->sku,
            'category_name'              => $this?->category?->name,
            'sub_category_name'          => $this?->subcategory?->name,
            'final_unit_cost'            => (float) $finalUnitCost,
            'pnd_price'                  => AppLibrary::convertAmountFormat($this->pnd_price),
            'pnd_discount_price'         => AppLibrary::convertAmountFormat($this->pnd_discount_price),
            'pnd_no_return_price'        => AppLibrary::convertAmountFormat($this->pnd_no_return_price),
            'flat_pnd_price'             => AppLibrary::flatAmountFormat($this->pnd_price),
            'flat_pnd_discount_price'    => AppLibrary::flatAmountFormat($this->pnd_discount_price),
            'flat_pnd_no_return_price'   => AppLibrary::flatAmountFormat($this->pnd_no_return_price),
        ];
    }
}
