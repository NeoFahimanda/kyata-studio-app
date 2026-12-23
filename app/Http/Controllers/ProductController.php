<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->orderBy('nama_produk')->paginate(10);

        return view('products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('nama_kategori')->get();
        $priceTiers = [];

        return view('products.create', compact('categories', 'priceTiers'));
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        $priceTiers = $validated['price_tiers'] ?? [];
        unset($validated['price_tiers']);

        $product = DB::transaction(function () use ($validated, $priceTiers) {
            $product = Product::create($validated);
            $this->syncPriceTiers($product, $priceTiers);

            return $product;
        });

        return redirect()->route('products.index')
            ->with('success', "Produk \"{$product->nama_produk}\" berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        $product = Product::with('category')->findOrFail($id);

        return view('products.show', compact('product'));
    }

    public function edit(string $id)
    {
        $product = Product::with('priceTiers')->findOrFail($id);
        $categories = Category::orderBy('nama_kategori')->get();
        $priceTiers = $product->priceTiers
            ->map(fn ($tier) => ['min_qty' => $tier->min_qty, 'unit_price' => $tier->unit_price])
            ->all();

        return view('products.edit', compact('product', 'categories', 'priceTiers'));
    }

    public function update(Request $request, string $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'kode_sku' => 'required|string|max:50|unique:products,kode_sku,'.$product->id,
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
        ]);
        $priceTiers = $validated['price_tiers'] ?? [];
        unset($validated['price_tiers']);

        DB::transaction(function () use ($product, $validated, $priceTiers) {
            $product->update($validated);
            $this->syncPriceTiers($product, $priceTiers);
        });

        return redirect()->route('products.index')
            ->with('success', "Produk \"{$product->nama_produk}\" berhasil diperbarui.");
    }

    private function syncPriceTiers(Product $product, array $priceTiers): void
    {
        $product->priceTiers()->delete();
        $product->priceTiers()->createMany(array_values($priceTiers));
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);
        if ($product->orderItems()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'Produk yang sudah tercatat pada order tidak dapat dihapus.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }
}
