<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_sku' => $this->kode_sku,
            'nama_produk' => $this->nama_produk,
            'varian' => $this->varian,
            'harga_satuan' => $this->harga_satuan,
            'stok_bahan' => $this->stok_bahan,
            'foto_produk' => $this->foto_produk,
            'category' => [
                'id' => $this->category?->id,
                'nama_kategori' => $this->category?->nama_kategori,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
