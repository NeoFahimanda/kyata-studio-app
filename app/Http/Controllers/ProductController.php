<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use App\Models\Product;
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

        return view('products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', "Produk \"{$validated['nama_produk']}\" berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        $product = Product::with('category')->findOrFail($id);

        return view('products.show', compact('product'));
    }

    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::orderBy('nama_kategori')->get();

        return view('products.edit', compact('product', 'categories'));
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
        ]);
        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', "Produk \"{$product->nama_produk}\" berhasil diperbarui.");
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
