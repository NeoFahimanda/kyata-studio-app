<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'instansi_komunitas' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:customers,email',
            'nomor_telepon' => 'required|string|max:20',
            'alamat' => 'required|string',
            'tier' => 'required|in:reguler,komunitas',
            'status' => 'required|in:aktif,nonaktif',
        ];
    }
}
