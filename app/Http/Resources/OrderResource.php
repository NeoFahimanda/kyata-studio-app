<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer' => [
                'id' => $this->customer?->id,
                'nama' => $this->customer?->nama,
            ],
            'petugas' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
            ],
            'kode_order' => $this->kode_order,
            'tanggal_order' => $this->tanggal_order?->toDateString(),
            'deadline_produksi' => $this->deadline_produksi?->toDateString(),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'total_harga' => $this->total_harga,
            'status' => $this->status,
            'items' => $this->orderItems->map(fn ($item) => [
                'product_id' => $item->product_id,
                'nama_produk' => $item->product?->nama_produk,
                'jumlah' => $item->jumlah,
                'harga_deal' => $item->harga_deal,
                'catatan_desain' => $item->catatan_desain,
            ])->values(),
        ];
    }
}
