<?php

namespace App\Http\Resources;


use App\Enums\Ask;
use Carbon\Carbon;
use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductSectionProductResource extends JsonResource
{

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */

    public function toArray($request): array
    {
        $hasPndPrice = (float)$this->product?->pnd_price > 0;
        $hasNoReturnPrice = (float)$this->product?->pnd_no_return_price > 0;
        $mainPrice = $hasPndPrice ? (float)$this->product?->pnd_price : 0;
        $price = (float)$this->product?->pnd_discount_price > 0 ? (float)$this->product?->pnd_discount_price : $mainPrice;
        $noReturnPrice = $hasNoReturnPrice ? (float)$this->product?->pnd_no_return_price : 0;
        $isOffer = $hasPndPrice && $price > 0 && $price < $mainPrice;
        return [
            'id'                                        => $this->id,
            'productSection_id'                         => $this->product_section_id,
            'productSection_product_id'                 => $this->product_id,
            'productSection_name'                       => optional($this->productSection)->name,
            'productSection_product_name'               => optional($this->product)->name,
            "productSection_product_flat_selling_price" => AppLibrary::flatAmountFormat($this->product?->selling_price),
            'productSection_product_status'             => optional($this->product)->status,
            'price'                                     => AppLibrary::convertAmountFormat($price),
            'old_price'                                 => AppLibrary::convertAmountFormat($mainPrice),
            'no_return_price'                           => AppLibrary::convertAmountFormat($noReturnPrice),
            'currency_price'                            => AppLibrary::currencyAmountFormat($mainPrice),
            'no_return_currency_price'                  => AppLibrary::currencyAmountFormat($noReturnPrice),
            'has_pnd_price'                             => $hasPndPrice,
            'has_no_return_price'                       => $hasNoReturnPrice,
            'flash_sale'                                => $this->product?->add_to_flash_sale == Ask::YES,
            'is_offer'                                  => $isOffer,
            'discounted_price'                          => AppLibrary::currencyAmountFormat($price),
            'offer_end_date' => $this->offer_end_date,
        ];
    }
}
