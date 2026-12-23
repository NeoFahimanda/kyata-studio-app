<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockMovement;
use App\Services\StudioPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'category' => ['nullable', Rule::in(Material::CATEGORIES)],
        ]);
        $materials = Material::query()
            ->when($validated['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('materials.index', compact('materials'));
    }

    public function create()
    {
        return view('materials.create');
    }

    public function store(Request $request)
    {
        $material = Material::create($this->validatedMaterial($request));

        return redirect()->route('materials.show', $material)
            ->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function show(Material $material)
    {
        $movements = $material->stockMovements()
            ->with('user')
            ->latest()
            ->paginate(15);

        return view('materials.show', compact('material', 'movements'));
    }

    public function edit(Material $material)
    {
        return view('materials.edit', compact('material'));
    }

    public function update(Request $request, Material $material)
    {
        $material->update($this->validatedMaterial($request, $material));

        return redirect()->route('materials.show', $material)
            ->with('success', 'Data bahan baku berhasil diperbarui.');
    }

    public function destroy(Material $material)
    {
        $material->delete();

        return redirect()->route('materials.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }

    public function storeMovement(Request $request, Material $material, StudioPushService $pushService)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(StockMovement::TYPES)],
            'quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => $request->input('type') === 'penyesuaian'
                ? ['required', 'string', 'min:5', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['type'] !== 'penyesuaian' && (int) $validated['quantity'] < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah mutasi masuk atau keluar harus lebih dari nol.',
            ]);
        }

        $stockChange = DB::transaction(function () use ($validated, $material) {
            $lockedMaterial = Material::query()->lockForUpdate()->findOrFail($material->id);
            $stockBefore = $lockedMaterial->stock;
            $quantity = (int) $validated['quantity'];

            if ($validated['type'] === 'masuk') {
                $newStock = $stockBefore + $quantity;

                if ($newStock > 2147483647) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Jumlah melebihi kapasitas stok maksimum.',
                    ]);
                }
                $movementQuantity = $quantity;
            } elseif ($validated['type'] === 'keluar') {
                if ($quantity > $stockBefore) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stok tidak cukup. Stok tersedia: {$stockBefore}.",
                    ]);
                }
                $newStock = $stockBefore - $quantity;
                $movementQuantity = $quantity;
            } else {
                $newStock = $quantity;
                $movementQuantity = $newStock - $stockBefore;
                $validated['notes'] = "Penyesuaian stok fisik: {$stockBefore} menjadi {$newStock}. ".$validated['notes'];
            }

            $lockedMaterial->update(['stock' => $newStock]);
            $lockedMaterial->stockMovements()->create([
                'user_id' => auth()->id(),
                'type' => $validated['type'],
                'quantity' => $movementQuantity,
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            return [
                'before' => $stockBefore,
                'after' => $newStock,
                'minimum' => $lockedMaterial->min_stock_alert,
            ];
        }, 3);

        if ($stockChange['before'] > $stockChange['minimum'] && $stockChange['after'] <= $stockChange['minimum']) {
            $pushService->materialRestockRequired($material->fresh());
        }

        return redirect()->route('materials.show', $material)
            ->with('success', 'Mutasi stok berhasil dicatat.');
    }

    private function validatedMaterial(Request $request, ?Material $material = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:100', Rule::unique('materials', 'code')->ignore($material)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Material::CATEGORIES)],
            'unit' => ['required', 'string', 'max:50'],
            'min_stock_alert' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'unit_cost' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
