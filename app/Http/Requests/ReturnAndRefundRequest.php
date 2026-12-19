<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnAndRefundRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'return_reason_id' => ['required', 'numeric'],
            'note'             => ['required', 'nullable', 'string', 'max:5000'],
            'upiaddress'       => ['required', 'string', 'max:100'],
            'order_id'         => ['required', 'numeric'],
            'bill_no'          => ['required', 'string'],
            // 'picture'          => ['required', 'nullable'],
            'order_serial_no'  => ['required', 'string'],
            'products'         => ['required', 'json'],
            // 'image[]'          => ['required', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
