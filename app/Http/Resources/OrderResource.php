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
            'discount_amount' => $this->discount_amount,
            'discount_note' => $this->discount_note,
            'status' => $this->status,
            'invoice_number' => $this->invoice_number,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'nominal_dp' => $this->nominal_dp,
            'payment_date' => $this->payment_date?->toDateString(),
            'payment_due_date' => $this->payment_due_date?->toDateString(),
            'ongkos_kirim' => $this->ongkos_kirim,
            'fulfillment_method' => $this->fulfillment_method,
            'courier_name' => $this->courier_name,
            'tracking_number' => $this->tracking_number,
            'grand_total' => $this->grand_total,
            'paid_amount' => $this->paid_amount,
            'balance_due' => $this->balance_due,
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
