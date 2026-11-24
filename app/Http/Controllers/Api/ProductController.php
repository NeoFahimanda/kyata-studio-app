<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('nama_produk')) {
            $query->where('nama_produk', 'like', '%'.$request->query('nama_produk').'%');
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        return ProductResource::collection($query->orderBy('nama_produk')->paginate(10));
    }

    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(string $id)
    {
        return new ProductResource(Product::with('category')->findOrFail($id));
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

        return new ProductResource($product->load('category'));
    }

    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);
        if ($product->orderItems()->exists()) {
            return response()->json(['message' => 'Produk yang sudah tercatat pada order tidak dapat dihapus.'], 422);
        }

        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }
}
