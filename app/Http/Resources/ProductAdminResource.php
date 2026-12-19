<?php

namespace App\Http\Resources;



use App\Enums\Ask;
use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductAdminResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $mainPrice = (float)($this->pnd_price ?: (count($this->variations) > 0 ? $this->variation_price : $this->selling_price));
        $price = (float)($this->pnd_discount_price ?: $mainPrice);
        $isOffer = $this->pnd_discount_price > 0 && $this->pnd_discount_price < $mainPrice;
        return [
            "id"                         => $this->id,
            'product_type'               => $this->product_type,
            "name"                       => $this->name,
            "sku"                        => $this->sku,
            "hsncode"                    => $this->hsncode,
            "slug"                       => $this->slug,
            "product_category_id"        => $this->product_category_id,
            "barcode_id"                 => $this->barcode_id,
            "product_brand_id"           => $this->product_brand_id,
            "unit_id"                    => $this->unit_id,
            "tax_id"                     => ProductTaxResource::collection($this->taxes),
            "flat_buying_price"          => AppLibrary::flatAmountFormat($this->buying_price),
            "flat_selling_price"         => AppLibrary::flatAmountFormat($this->selling_price),
            "status"                     => $this->status,
            "can_purchasable"            => $this->can_purchasable,
            "show_stock_out"             => $this->show_stock_out,
            "maximum_purchase_quantity"  => $this->maximum_purchase_quantity,
            "low_stock_quantity_warning" => $this->low_stock_quantity_warning,
            "weight"                     => $this->weight,
            "refundable"                 => $this->refundable,
            "description"                => $this->description === null ? '' : $this->description,
            "shipping_and_return"        => $this->shipping_and_return === null ? '' : $this->shipping_and_return,
            "product_tags"               => ProductTagResource::collection($this->tags),
            "category_name"              => $this?->category?->name,
            "sub_category_name"          => $this?->subcategory?->name,
            'product_category_id'       => $this->product_category_id,
            'product_subcategory_id'    => $this->product_subcategory_id,
            "order"                      => abs($this?->productOrders->sum('quantity')),
            'price'                      => AppLibrary::convertAmountFormat($price),
            'old_price'                  => AppLibrary::convertAmountFormat($mainPrice),
            'currency_price'             => AppLibrary::currencyAmountFormat($mainPrice),
            "image"                      => $this->image,
            "thumb"                      => $this->thumb,
            "cover"                      => $this->cover,
            'flash_sale'                 => $this->add_to_flash_sale == Ask::YES,
            'is_offer'                   => $isOffer,
            'discounted_price'           => AppLibrary::currencyAmountFormat($price),
            'rating_star'                => $this->rating_star,
            'rating_star_count'          => $this->rating_star_count,
        ];
    }
}
