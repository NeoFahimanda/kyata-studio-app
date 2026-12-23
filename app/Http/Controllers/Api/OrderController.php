<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use App\Services\StudioPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['customer', 'user', 'orderItems.product'])->latest()->paginate(10);

        return OrderResource::collection($orders);
    }

    public function store(Request $request, StudioPushService $pushService)
    {
        $validated = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'tanggal_order' => 'required|date',
            'deadline_produksi' => 'required|date|after_or_equal:tanggal_order',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.catatan_desain' => 'nullable|string|max:255',
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $order = Order::create([
                'kode_order' => Order::generateCode(),
                'customer_id' => $validated['customer_id'],
                'user_id' => $request->user()->id,
                'tanggal_order' => $validated['tanggal_order'],
                'deadline_produksi' => $validated['deadline_produksi'],
                'total_harga' => 0,
            ]);

            $total = 0;
            foreach ($validated['items'] as $item) {
                $product = Product::with('priceTiers')->whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                $quantity = (int) $item['jumlah'];

                if ($product->stok_bahan < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok bahan {$product->nama_produk} tidak mencukupi (tersedia: {$product->stok_bahan}).",
                    ]);
                }

                $unitPrice = $product->resolveUnitPrice($quantity);
                $product->decrement('stok_bahan', $quantity);
                $order->orderItems()->create([
                    'product_id' => $product->id,
                    'jumlah' => $quantity,
                    'harga_deal' => $unitPrice,
                    'catatan_desain' => $item['catatan_desain'] ?? null,
                ]);
                $total += $quantity * $unitPrice;
            }

            $order->update(['total_harga' => $total]);

            return $order;
        }, 3);

        $pushService->orderCreated($order);

        return (new OrderResource($order->fresh()->load(['customer', 'user', 'orderItems.product'])))
            ->response()
            ->setStatusCode(201);
    }

    public function updateStatus(Request $request, string $id, StudioPushService $pushService)
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu_dp,diproses,siap_diambil,dikirim,selesai,dibatalkan',
        ]);

        $order = DB::transaction(function () use ($id, $validated) {
            $order = Order::with('orderItems')->lockForUpdate()->findOrFail($id);
            $nextStatus = $validated['status'];
            $allowed = [
                'menunggu_dp' => ['diproses', 'dibatalkan'],
                'diproses' => ['siap_diambil'],
                'siap_diambil' => ['dikirim', 'selesai'],
                'dikirim' => ['selesai'],
                'selesai' => [],
                'dibatalkan' => [],
            ];

            if (! in_array($nextStatus, $allowed[$order->status], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status order tidak diizinkan.',
                ]);
            }

            if ($nextStatus === 'selesai' && $order->payment_status !== 'lunas') {
                throw ValidationException::withMessages([
                    'status' => 'Order belum dapat diselesaikan sebelum pembayaran lunas.',
                ]);
            }

            if ($nextStatus === 'dibatalkan') {
                foreach ($order->orderItems as $item) {
                    Product::whereKey($item->product_id)->lockForUpdate()
                        ->firstOrFail()
                        ->increment('stok_bahan', $item->jumlah);
                }
            }

            $order->update([
                'status' => $nextStatus,
                'tanggal_selesai' => $nextStatus === 'selesai' ? now()->toDateString() : null,
            ]);

            return $order;
        }, 3);

        $pushService->orderStatusChanged($order);

        return new OrderResource($order->fresh()->load(['customer', 'user', 'orderItems.product']));
    }
}
