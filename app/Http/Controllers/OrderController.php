<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->validate(['tab' => 'sometimes|in:aktif,selesai'])['tab'] ?? 'aktif';
        $activeStatuses = ['menunggu_dp', 'diproses', 'siap_diambil'];
        $completedStatuses = ['selesai', 'dibatalkan'];
        $activeCount = Order::whereIn('status', $activeStatuses)->count();
        $completedCount = Order::whereIn('status', $completedStatuses)->count();
        $orders = Order::with(['customer', 'user', 'orderItems.product'])
            ->whereIn('status', $tab === 'aktif' ? $activeStatuses : $completedStatuses)
            ->when($tab === 'aktif', fn ($query) => $query->orderBy('deadline_produksi'))
            ->when($tab === 'selesai', fn ($query) => $query->latest('updated_at'))
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', compact('orders', 'tab', 'activeCount', 'completedCount'));
    }

    public function report(OrderReportService $reportService)
    {
        return view('orders.report', ['orders' => $reportService->getPaginatedOrders()]);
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
