<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseGoodsReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id'     => ['required', 'exists:suppliers,id'],
            'product_id'      => ['required', 'exists:products,id'],
            'variation_id'    => ['nullable', 'integer', 'exists:product_variations,id'],
            'variation_names' => ['nullable', 'string', 'max:255'],
            'sku'             => ['nullable', 'string', 'max:255'],
            'date'            => ['required', 'string'],
            'price'           => ['required', 'numeric', 'min:0'],
            'quantity'        => ['required', 'integer', 'min:1'],
            'cn_no'           => ['nullable', 'string', 'max:255'],
            'note'            => ['nullable', 'string'],
        ];
    }
}
