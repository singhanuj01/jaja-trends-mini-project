<?php

namespace App\Http\Resources;


use App\Enums\Ask;
use App\Libraries\AppLibrary;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class SimpleProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $hasPndPrice = (float)$this->pnd_price > 0;
        $hasNoReturnPrice = (float)$this->pnd_no_return_price > 0;
        $mainPrice = $hasPndPrice ? (float)$this->pnd_price : 0;
        $price = (float)$this->pnd_discount_price > 0 ? (float)$this->pnd_discount_price : $mainPrice;
        $noReturnPrice = $hasNoReturnPrice ? (float)$this->pnd_no_return_price : 0;
        $isOffer = $hasPndPrice && $price > 0 && $price < $mainPrice;
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'slug'              => $this->slug,
            'status'            => $this->status,
            'price'             => AppLibrary::convertAmountFormat($price),
            'old_price'         => AppLibrary::convertAmountFormat($mainPrice),
            'no_return_price'   => AppLibrary::convertAmountFormat($noReturnPrice),
            'currency_price'    => AppLibrary::currencyAmountFormat($mainPrice),
            'no_return_currency_price' => AppLibrary::currencyAmountFormat($noReturnPrice),
            'has_pnd_price'     => $hasPndPrice,
            'has_no_return_price' => $hasNoReturnPrice,
            'cover'             => $this->cover,
            'flash_sale'        => $this->add_to_flash_sale == Ask::YES,
            'is_offer'          => $isOffer,
            'discounted_price'  => AppLibrary::currencyAmountFormat($price),
            'rating_star'       => $this->rating_star,
            'rating_star_count' => (int) $this->rating_star_count,
            'wishlist'          => (bool)$this->wishlist,
            'offer_end_date' => $this->offer_end_date,
            'product_type'               => $this->product_type,
        ];
    }
}
