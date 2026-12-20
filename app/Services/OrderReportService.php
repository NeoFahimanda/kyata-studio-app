<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderReportService
{
    public function getPaginatedOrders(int $perPage = 10): LengthAwarePaginator
    {
        return Order::with(['customer', 'user', 'orderItems.product'])
            ->latest()
            ->paginate($perPage);
    }
}
