<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_sku' => 'required|string|max:50|unique:products,kode_sku',
            'nama_produk' => 'required|string|max:200',
            'varian' => 'required|string|max:100',
            'harga_satuan' => 'required|integer|min:0',
            'stok_bahan' => 'required|integer|min:0',
            'category_id' => 'required|integer|exists:categories,id',
            'foto_produk' => 'nullable|string|max:255',
            'price_tiers' => 'nullable|array',
            'price_tiers.*' => 'array:min_qty,unit_price',
            'price_tiers.*.min_qty' => 'required|integer|min:2|distinct',
            'price_tiers.*.unit_price' => 'required|integer|min:0',
        ];
    }
}
