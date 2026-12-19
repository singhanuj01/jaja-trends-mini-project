<?php

namespace App\Http\Resources;


use App\Enums\Ask;
use Carbon\Carbon;
use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class PromotionProductResource extends JsonResource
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
            'id'                                   => $this->id,
            'promotion_id'                         => $this->promotion_id,
            'promotion_product_id'                 => $this->product_id,
            'promotion_name'                       => optional($this->promotion)->name,
            'promotion_product_name'               => optional($this->product)->name,
            "promotion_product_flat_selling_price" => AppLibrary::flatAmountFormat($this->product?->selling_price),
            'promotion_product_status'             => optional($this->product)->status,
            'price'                                => AppLibrary::convertAmountFormat($price),
            'old_price'                            => AppLibrary::convertAmountFormat($mainPrice),
            'no_return_price'                      => AppLibrary::convertAmountFormat($noReturnPrice),
            'currency_price'                       => AppLibrary::currencyAmountFormat($mainPrice),
            'no_return_currency_price'             => AppLibrary::currencyAmountFormat($noReturnPrice),
            'has_pnd_price'                        => $hasPndPrice,
            'has_no_return_price'                  => $hasNoReturnPrice,
            'flash_sale'                           => $this->product?->add_to_flash_sale == Ask::YES,
            'is_offer'                             => $isOffer,
            'discounted_price'                     => AppLibrary::currencyAmountFormat($price)
        ];
    }
}
