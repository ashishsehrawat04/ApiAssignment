<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Repositories\OrderRepository;
use Illuminate\Http\Request;

class OrderService
{
    public function __construct(private OrderRepository $orders)
    {
    }

    public function create(array $data, Request $request): Order
    {
        return $this->orders->createOrder(
            $this->resolveUserId($data, $request),
            $data['items']
        );
    }

    public function cancel(int $orderId): Order
    {
        return $this->orders->cancelOrder($orderId);
    }

    public function list(Request $request)
    {
        return $this->orders->paginatedOrders($request);
    }

    public function totalDiscount(Request $request): float
    {
        return (float) $this->orders->filteredOrders($request)->sum('discount');
    }

    public function report(Request $request): array
    {
        $orders = $this->orders->filteredOrders($request);

        return [
            'total_orders' => (clone $orders)->count(),
            'total_revenue' => (float) (clone $orders)->where('status', '!=', 'cancelled')->sum('total'),
            'total_discount' => (float) (clone $orders)->sum('discount'),
            'most_ordered_product' => $this->orders->mostOrderedProduct($request),
        ];
    }

    private function resolveUserId(array $data, Request $request): int
    {
        if (! empty($data['user_id'])) {
            return (int) $data['user_id'];
        }

        $user = $request->user() ?: User::firstOrCreate(
            ['email' => 'guest@example.com'],
            ['name' => 'Guest User', 'password' => 'password']
        );

        return $user->id;
    }
}
