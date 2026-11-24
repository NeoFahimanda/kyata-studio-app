<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::when($request->search, function ($query, $search) {
            $query->where('nama', 'like', "%{$search}%")
                ->orWhere('instansi_komunitas', 'like', "%{$search}%");
        })->orderBy('nama')->paginate(10);

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request)
    {
        $validated = $request->validated();
        Customer::create($validated);

        return redirect()->route('customers.index')
            ->with('success', "Pelanggan \"{$validated['nama']}\" berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        $customer = Customer::with(['orders.orderItems.product', 'orders.user'])->findOrFail($id);

        return view('customers.show', compact('customer'));
    }

    public function edit(string $id)
    {
        $customer = Customer::findOrFail($id);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, string $id)
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'instansi_komunitas' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:customers,email,'.$customer->id,
            'nomor_telepon' => 'required|string|max:20',
            'alamat' => 'required|string',
            'tier' => 'required|in:reguler,komunitas',
            'status' => 'required|in:aktif,nonaktif',
        ]);
        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', "Data pelanggan \"{$customer->nama}\" berhasil diperbarui.");
    }

    public function destroy(string $id)
    {
        $customer = Customer::findOrFail($id);
        if ($customer->orders()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', 'Pelanggan yang sudah memiliki order tidak dapat dihapus.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
