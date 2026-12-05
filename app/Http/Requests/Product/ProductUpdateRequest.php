<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class ProductUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['nullable', 'image', 'max:2048'],
            'name' => ['required', 'max:200', 'unique:products,name,' . $this->product],
            'category_id' => ['required', 'integer'],
            'sub_category_id' => ['nullable', 'integer'],
            'child_category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'outlet_price' => ['nullable', 'numeric', 'min:0'],
            'long_description' => ['nullable', 'string'],
            'status' => ['required', 'boolean'],
            'procurement_status' => ['nullable', 'string', 'in:active,do_not_order,discontinued'],
            'procurement_note' => ['nullable', 'string', 'max:1000'],
            'barcode' => ['nullable', 'string', 'max:200'],
            'raw_material_cost' => ['nullable', 'numeric', 'min:0'],
            'transport_cost' => ['nullable', 'numeric', 'min:0'],
            'tax_id' => ['nullable', 'integer', 'exists:taxes,id'],
            'tax_type' => ['nullable', 'in:flat,percent'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'minimum_order_qty' => ['nullable', 'integer', 'min:1'],
            'discount_type' => ['nullable', 'in:flat,percent'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'vat_type' => ['nullable', 'in:flat,percent,exempt'],
            'vat_value' => ['nullable', 'numeric', 'min:0'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'variants.*.color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'variants.*.size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'current_stock' => ['nullable', 'numeric'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.outlet_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.current_stock' => ['nullable', 'numeric'],
            // qty removed from product update form
        ];
    }
}
