<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;

class CustomerController extends Controller
{
    public function index()
    {
        return CustomerResource::collection(Customer::paginate(10));
    }

    public function show(string $id)
    {
        return new CustomerResource(Customer::findOrFail($id));
    }
}
