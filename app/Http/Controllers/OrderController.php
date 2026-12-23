<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderReportService;
use App\Services\StudioPushService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->validate(['tab' => 'sometimes|in:aktif,selesai'])['tab'] ?? 'aktif';
        $activeStatuses = ['menunggu_dp', 'diproses', 'siap_diambil', 'dikirim'];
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

    public function report(Request $request, OrderReportService $reportService)
    {
        [$month, $year] = $this->reportFilters($request);

        return view('orders.report', [
            'orders' => $reportService->getPaginatedOrders(month: $month, year: $year),
            'summary' => $reportService->getSummary($month, $year),
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function exportReportPdf(Request $request, OrderReportService $reportService)
    {
        [$month, $year] = $this->reportFilters($request);
        $orders = $reportService->getOrders($month, $year);

        return Pdf::loadView('orders.report-pdf', [
            'orders' => $orders,
            'summary' => $reportService->getSummary($month, $year),
            'month' => $month,
            'year' => $year,
        ])->setPaper('a4', 'landscape')->download('laporan-order.pdf');
    }

    public function create()
    {
        $customers = Customer::where('status', 'aktif')->orderBy('nama')->get();
        $products = Product::with(['category', 'priceTiers'])->orderBy('nama_produk')->get();
        $staffUsers = User::orderBy('name')->get(['id', 'name']);

        return view('orders.create', compact('customers', 'products', 'staffUsers'));
    }

    public function store(Request $request, StudioPushService $pushService)
    {
        $canOverridePricing = $request->user()->role === 'admin';
        $rules = [
            'customer_id' => 'required|integer|exists:customers,id',
            'user_id' => 'nullable|integer|exists:users,id',
            'tanggal_order' => 'required|date',
            'deadline_produksi' => 'required|date|after_or_equal:tanggal_order',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.catatan_desain' => 'nullable|string|max:255',
        ];
        if ($canOverridePricing) {
            $rules += [
                'items.*.harga_manual' => 'sometimes|boolean',
                'items.*.harga_deal' => 'sometimes|integer|min:0',
                'discount_amount' => 'nullable|integer|min:0',
                'discount_note' => 'nullable|string|max:255',
            ];
        }
        $validated = $request->validate($rules);
        foreach ($validated['items'] as $index => $item) {
            if ($canOverridePricing
                && (int) ($item['harga_manual'] ?? 0) === 1
                && ! isset($item['harga_deal'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.harga_deal" => 'Masukkan harga satuan override.',
                ]);
            }
        }
        $discountAmount = $canOverridePricing ? (int) ($validated['discount_amount'] ?? 0) : 0;
        $discountNote = $canOverridePricing ? ($validated['discount_note'] ?? null) : null;

        $order = DB::transaction(function () use ($validated, $discountAmount, $discountNote, $canOverridePricing) {
            $order = Order::create([
                'kode_order' => Order::generateCode(),
                'customer_id' => $validated['customer_id'],
                'user_id' => $validated['user_id'] ?? auth()->id(),
                'tanggal_order' => $validated['tanggal_order'],
                'deadline_produksi' => $validated['deadline_produksi'],
                'total_harga' => 0,
                'discount_amount' => $discountAmount,
                'discount_note' => $discountNote,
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

                $manualPrice = $canOverridePricing && (int) ($item['harga_manual'] ?? 0) === 1;
                $unitPrice = $manualPrice
                    ? (int) $item['harga_deal']
                    : $product->resolveUnitPrice($quantity);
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

        return redirect()->route('orders.show', $order)
            ->with('success', "Order {$order->kode_order} berhasil dibuat.");
    }

    public function show(string $id)
    {
        $order = Order::with(['customer', 'user', 'orderItems.product'])->findOrFail($id);
        $staffUsers = User::orderBy('name')->get(['id', 'name']);

        return view('orders.show', compact('order', 'staffUsers'));
    }

    public function updatePic(Request $request, string $id)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $order = Order::findOrFail($id);
        $order->update(['user_id' => $validated['user_id']]);

        return redirect()->route('orders.show', $order)->with('success', 'PIC order berhasil diperbarui.');
    }

    public function updateShipping(Request $request, string $id)
    {
        $validated = $request->validate([
            'fulfillment_method' => ['nullable', 'string', Rule::in(Order::FULFILLMENT_METHODS)],
            'courier_name' => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:100',
        ]);
        if (($validated['fulfillment_method'] ?? null) === 'Pickup') {
            $validated['courier_name'] = null;
            $validated['tracking_number'] = null;
        } elseif (($validated['fulfillment_method'] ?? null) === 'COD') {
            $validated['tracking_number'] = null;
        }
        $order = Order::findOrFail($id);
        $order->update($validated);

        return redirect()->route('orders.show', $order)->with('success', 'Informasi pengiriman berhasil diperbarui.');
    }

    public function updateDesign(Request $request, string $id)
    {
        $validated = $request->validate([
            'design_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,zip,psd,ai,svg', 'max:20480'],
        ]);
        $order = Order::findOrFail($id);
        $path = $validated['design_file']->store("designs/{$order->id}", 'public');

        if (! $path) {
            throw new RuntimeException('File desain gagal disimpan ke storage public.');
        }

        $oldPath = $order->design_file_path;
        try {
            $order->update([
                'design_file_path' => $path,
                'design_file_name' => $validated['design_file']->getClientOriginalName(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        if ($oldPath
            && $oldPath !== $path
            && Storage::disk('public')->exists($oldPath)
            && ! Storage::disk('public')->delete($oldPath)) {
            throw new RuntimeException('File desain lama gagal dihapus dari storage.');
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'File desain berhasil disimpan.');
    }

    public function downloadDesign(string $id)
    {
        $order = Order::findOrFail($id);
        abort_unless($order->design_file_path && Storage::disk('public')->exists($order->design_file_path), 404);

        return Storage::disk('public')->download(
            $order->design_file_path,
            $order->design_file_name ?: basename($order->design_file_path),
        );
    }

    public function updatePayment(Request $request, string $id, StudioPushService $pushService)
    {
        $rules = [
            'payment_status' => 'required|in:belum_lunas,dp,lunas',
            'payment_method' => ['nullable', 'string', Rule::in(Order::PAYMENT_METHODS)],
            'nominal_dp' => 'nullable|integer|min:0',
            'payment_date' => 'nullable|date',
            'payment_due_date' => 'nullable|date',
            'ongkos_kirim' => 'nullable|integer|min:0',
        ];
        $canSetDiscount = $request->user()->role === 'admin';
        if ($canSetDiscount) {
            $rules += [
                'discount_amount' => 'nullable|integer|min:0',
                'discount_note' => 'nullable|string|max:255',
            ];
        }
        $validated = $request->validate($rules);

        $paymentStatus = $validated['payment_status'];
        $order = Order::findOrFail($id);
        $previousPaymentStatus = $order->payment_status;
        $updates = [
            'payment_status' => $paymentStatus,
            'payment_method' => $validated['payment_method'] ?? null,
            'nominal_dp' => $paymentStatus === 'belum_lunas' ? 0 : ($validated['nominal_dp'] ?? 0),
            'payment_date' => $paymentStatus === 'lunas'
                ? ($validated['payment_date'] ?? now()->toDateString())
                : ($validated['payment_date'] ?? null),
            'payment_due_date' => $validated['payment_due_date'] ?? null,
            'ongkos_kirim' => $validated['ongkos_kirim'] ?? 0,
        ];
        if ($canSetDiscount) {
            $updates['discount_amount'] = $validated['discount_amount'] ?? $order->discount_amount;
            $updates['discount_note'] = array_key_exists('discount_note', $validated)
                ? $validated['discount_note']
                : $order->discount_note;
        }
        $order->update($updates);
        if ($previousPaymentStatus !== 'lunas' && $paymentStatus === 'lunas') {
            $pushService->paymentCompleted($order);
        }

        return redirect()->route('orders.show', $order)
            ->with('success', $canSetDiscount
                ? 'Pembayaran, diskon, dan ongkos kirim berhasil diperbarui.'
                : 'Pembayaran dan ongkos kirim berhasil diperbarui.');
    }

    public function invoice(string $id)
    {
        $order = DB::transaction(function () use ($id) {
            $order = Order::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($order->status === 'dibatalkan', 404, 'Invoice tidak tersedia untuk order dibatalkan.');

            if (! $order->invoice_number) {
                $order->invoice_number = Order::generateInvoiceNumber();
            }
            $order->invoice_generated_at = now();
            $order->save();

            return $order->load(['customer', 'user', 'orderItems.product']);
        }, 3);

        return Pdf::loadView('orders.invoice-pdf', compact('order'))
            ->setPaper('a4', 'landscape')
            ->download($order->invoice_number.'.pdf');
    }

    private function reportFilters(Request $request): array
    {
        $filters = $request->validate([
            'month' => 'nullable|required_with:year|integer|between:1,12',
            'year' => 'nullable|required_with:month|integer|digits:4|between:1000,9999',
        ]);

        return [
            isset($filters['month']) ? (int) $filters['month'] : null,
            isset($filters['year']) ? (int) $filters['year'] : null,
        ];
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

        return redirect()->route('orders.show', $id)->with('success', 'Status order berhasil diperbarui.');
    }
}
