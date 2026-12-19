<?php

namespace App\Http\Resources;


use App\Enums\Activity;
use App\Enums\Ask;
use App\Enums\Status;
use App\Libraries\AppLibrary;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

use function PHPSTORM_META\map;

class SimpleProductDetailsResource extends JsonResource
{

    public function toArray($request): array
    {
        $hasPndPrice = (float)$this->pnd_price > 0;
        $hasNoReturnPrice = (float)$this->pnd_no_return_price > 0;
        $mainPrice = $hasPndPrice ? (float)$this->pnd_price : 0;
        $price = (float)$this->pnd_discount_price > 0 ? (float)$this->pnd_discount_price : $mainPrice;
        $noReturnPrice = $hasNoReturnPrice ? (float)$this->pnd_no_return_price : 0;
        $isOffer = $hasPndPrice && $price > 0 && $price < $mainPrice;
        $discount = max($mainPrice - $price, 0);
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'slug'                => $this->slug,
            'hsncode'             => $this->hsncode,
            'price'               => AppLibrary::convertAmountFormat($price),
            'currency_price'      => AppLibrary::currencyAmountFormat(AppLibrary::convertAmountFormat($price)),
            'old_price'           => AppLibrary::convertAmountFormat($mainPrice),
            'old_currency_price'  => AppLibrary::currencyAmountFormat($mainPrice),
            'no_return_price'     => AppLibrary::convertAmountFormat($noReturnPrice),
            'no_return_currency_price' => AppLibrary::currencyAmountFormat($noReturnPrice),
            'has_pnd_price'       => $hasPndPrice,
            'has_no_return_price' => $hasNoReturnPrice,
            'discount'            => AppLibrary::convertAmountFormat($discount),
            'discount_amount'     => AppLibrary::convertAmountFormat($this->discount),
            'discount_percentage' => AppLibrary::convertAmountFormat($this->discount),
            'flash_sale'          => $this->add_to_flash_sale == Ask::YES,
            'is_offer'            => $isOffer,
            'rating_star'         => $this->rating_star,
            'rating_star_count'   => (int) $this->rating_star_count,
            'image'               => $this->cover,
            'images'              => $this->previews,
            'measurement_images'  => $this->measurement_images,
            'taxes'               => SimpleTaxResource::collection($this->taxes),
            'reviews'             => ProductReviewResource::collection($this->reviews),
            'videos'              => ProductVideoResource::collection($this->videos),
            'seo'                 => new ProductSeoResource($this->seo),
            'wishlist'            => (bool)$this->wishlist,
            'slides'              => $this->enWrap($this->previews),
            'offer_end_date' => $this->offer_end_date,
            'details'             => $this->description,
            'shipping_and_return' => $this->shipping_and_return,
            'category_slug'       => $this->category?->slug,
            'unit'                => $this->unit?->name,
            'stock'               => $this->show_stock_out == Activity::DISABLE ? $this->can_purchasable == Ask::NO ? (int)env('NON_PURCHASE_QUANTITY') : (int)$this->stock_items_sum_quantity : 0,
            // 'stock'               => $this->show_stock_out == Activity::DISABLE ? $this->can_purchasable == Ask::NO ? 100 : (int)$this->stock_items_sum_quantity : 0,
            'sku'                 => $this->sku,
            'shipping'            => [
                'shipping_type'                => $this->shipping_type,
                'shipping_cost'                => $this->shipping_cost,
                'is_product_quantity_multiply' => $this->is_product_quantity_multiply
            ]
        ];
    }

    public function enWrap($imgArr)
    {
        $slides = [];
        foreach ($imgArr as $img) {
            $f = explode('storage', $img);
            $zoomPath = str_replace('-preview', '-zoom', storage_path('app/public/' . $f[1]));
            if (File::exists($zoomPath)) {
                $slides[] = str_replace('-preview', '-zoom', $img);
            } else {
                $slides[] = $img;
            }
        }
        return $slides;
    }
}
