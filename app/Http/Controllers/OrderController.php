<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function OrderStore(OrderRequest $request)
    {
        try {
            $order = $this->orderService->create($request->validated(), $request);

            return response()->json([
                'status' => true,
                'message' => 'Order created successfully',
                'data' => $order,
            ], 201);
        } catch (\RuntimeException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (ModelNotFoundException) {
            return $this->error('Order not found', 404);
        }
    }

    public function OrderCancel($id)
    {
        try {
            $order = $this->orderService->cancel((int) $id);

            return response()->json([
                'status' => true,
                'message' => 'Order cancelled successfully',
                'data' => $order,
            ]);
        } catch (\RuntimeException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (ModelNotFoundException) {
            return $this->error('Order not found', 404);
        }
    }

    public function OrderIndex(Request $request)
    {
        return response()->json([
            'status' => true,
            'message' => 'Orders fetched successfully',
            'total_discount' => $this->orderService->totalDiscount($request),
            'data' => $this->orderService->list($request),
        ]);
    }

    public function OrderReport(Request $request)
    {
        return response()->json([
            'status' => true,
            'message' => 'Report fetched successfully',
            'data' => $this->orderService->report($request),
        ]);
    }

    private function error(string $message, int $statusCode)
    {
        return response()->json([
            'status' => false,
            'message' => $message,
        ], $statusCode);
    }
}
