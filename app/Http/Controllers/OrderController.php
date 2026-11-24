<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['customer', 'user', 'orderItems.product'])->latest()->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function report(Request $request)
    {
        $page = $request->validate(['page' => 'sometimes|integer|min:1'])['page'] ?? 1;
        $body = ['data' => [], 'meta' => null];
        $apiAvailable = false;

        try {
            $response = Http::connectTimeout(2)
                ->timeout(5)
                ->get(config('services.internal_api.base_url').'/api/orders', ['page' => $page]);

            if ($response->successful()) {
                $data = $response->json();
                $validResponse = is_array($data)
                    && isset($data['data'], $data['meta'])
                    && is_array($data['data'])
                    && is_array($data['meta'])
                    && isset($data['meta']['current_page'], $data['meta']['last_page'])
                    && is_numeric($data['meta']['current_page'])
                    && is_numeric($data['meta']['last_page']);

                if ($validResponse) {
                    $body = $data;
                    $apiAvailable = true;
                } else {
                    Log::warning('Internal orders API returned an invalid response.');
                }
            } else {
                Log::warning('Internal orders API request failed.', ['status' => $response->status()]);
            }
        } catch (ConnectionException $exception) {
            Log::warning('Internal orders API is unavailable.', ['exception' => $exception]);
        }

        return view('orders.report', [
            'orders' => $body['data'],
            'meta' => $body['meta'],
            'apiAvailable' => $apiAvailable,
        ]);
    }

    public function create()
    {
        $customers = Customer::where('status', 'aktif')->orderBy('nama')->get();
        $products = Product::with('category')->orderBy('nama_produk')->get();

        return view('orders.create', compact('customers', 'products'));
    }

    public function store(Request $request)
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

        $order = DB::transaction(function () use ($validated) {
            $order = Order::create([
                'kode_order' => Order::generateCode(),
                'customer_id' => $validated['customer_id'],
                'user_id' => auth()->id(),
                'tanggal_order' => $validated['tanggal_order'],
                'deadline_produksi' => $validated['deadline_produksi'],
                'total_harga' => 0,
            ]);

            $total = 0;
            foreach ($validated['items'] as $item) {
                $product = Product::whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                $quantity = (int) $item['jumlah'];

                if ($product->stok_bahan < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok bahan {$product->nama_produk} tidak mencukupi (tersedia: {$product->stok_bahan}).",
                    ]);
                }

                $product->decrement('stok_bahan', $quantity);
                $order->orderItems()->create([
                    'product_id' => $product->id,
                    'jumlah' => $quantity,
                    'harga_deal' => $product->harga_satuan,
                    'catatan_desain' => $item['catatan_desain'] ?? null,
                ]);
                $total += $quantity * $product->harga_satuan;
            }

            $order->update(['total_harga' => $total]);

            return $order;
        }, 3);

        return redirect()->route('orders.show', $order)
            ->with('success', "Order {$order->kode_order} berhasil dibuat.");
    }

    public function show(string $id)
    {
        $order = Order::with(['customer', 'user', 'orderItems.product'])->findOrFail($id);

        return view('orders.show', compact('order'));
    }

    public function updateStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu_dp,diproses,siap_diambil,selesai,dibatalkan',
        ]);

        DB::transaction(function () use ($id, $validated) {
            $order = Order::with('orderItems')->lockForUpdate()->findOrFail($id);
            $nextStatus = $validated['status'];
            $allowed = [
                'menunggu_dp' => ['diproses', 'dibatalkan'],
                'diproses' => ['siap_diambil'],
                'siap_diambil' => ['selesai'],
                'selesai' => [],
                'dibatalkan' => [],
            ];

            if (! in_array($nextStatus, $allowed[$order->status], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status order tidak diizinkan.',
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
        }, 3);

        return redirect()->route('orders.show', $id)->with('success', 'Status order berhasil diperbarui.');
    }
}
