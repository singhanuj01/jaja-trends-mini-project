<?php

namespace App\Http\Requests;

use App\Rules\IniAmount;
use Illuminate\Foundation\Http\FormRequest;

class ProductPndRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pnd_price'           => ['required', new IniAmount()],
            'pnd_discount_price'  => ['required', new IniAmount()],
            'pnd_no_return_price' => ['required', new IniAmount()],
        ];
    }
}
