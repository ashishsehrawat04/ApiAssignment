<?php

namespace App\Repositories;

use App\Models\Auditlog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderRepository
{
    public function createOrder(int $userId, array $items): Order
    {
        return DB::transaction(function () use ($userId, $items) {
            $subtotal = 0;
            $itemDiscount = 0;
            $lines = [];

            $groupedItems = collect($items)
                ->groupBy('product_id')
                ->map(fn ($items) => $items->sum('quantity'));

            foreach ($groupedItems as $productId => $quantity) {
                $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
                $quantity = (int) $quantity;

                if ($product->stock < $quantity) {
                    throw new \RuntimeException("Insufficient stock for {$product->name}");
                }

                $lineTotal = (float) $product->price * $quantity;
                $lineDiscount = $quantity >= 10 ? $lineTotal * 0.05 : 0;

                $subtotal += $lineTotal;
                $itemDiscount += $lineDiscount;
                $lines[] = [$product, $quantity, $lineDiscount];
            }

            $orderDiscount = $subtotal > 5000 ? $subtotal * 0.10 : 0;
            $discount = $itemDiscount + $orderDiscount;

            $order = Order::create([
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'status' => 'confirmed',
            ]);

            foreach ($lines as [$product, $quantity, $lineDiscount]) {
                $product->decrement('stock', $quantity);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                    'discount' => $lineDiscount,
                ]);
            }

            Auditlog::create([
                'order_id' => $order->id,
                'action' => 'created',
                'description' => 'Order created',
            ]);

            return $order->load('items.product', 'user');
        });
    }

    public function cancelOrder(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::with('items.product')->lockForUpdate()->findOrFail($orderId);

            if (! in_array($order->status, ['pending', 'confirmed'], true)) {
                throw new \RuntimeException('Only pending or confirmed orders can be cancelled');
            }

            foreach ($order->items as $item) {
                Product::whereKey($item->product_id)->lockForUpdate()->increment('stock', $item->quantity);
            }

            $order->update(['status' => 'cancelled']);

            Auditlog::create([
                'order_id' => $order->id,
                'action' => 'cancelled',
                'description' => 'Order cancelled and stock restored',
            ]);

            return $order->fresh('items.product', 'auditLogs');
        });
    }

    public function paginatedOrders(Request $request)
    {
        return $this->filteredOrders($request)
            ->with('items.product', 'user')
            ->latest()
            ->paginate($request->integer('per_page', 10));
    }

    public function filteredOrders(Request $request)
    {
        return Order::query()
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->user_id, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($request->from_date, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($request->to_date, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
    }

    public function mostOrderedProduct(Request $request)
    {
        return OrderItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as ordered_quantity'))
            ->with('product:id,name,price,stock')
            ->whereHas('order', function ($query) use ($request) {
                $query
                    ->when($request->from_date, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($request->to_date, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
            })
            ->groupBy('product_id')
            ->orderByDesc('ordered_quantity')
            ->first();
    }
}
