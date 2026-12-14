<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentServiceInterface;
use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AdminOrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('user')->latest()->paginate(15);

        return view('orders::admin.index', compact('orders'));
    }

    public function show(
        Order $order,
        ShippingServiceInterface $shipping,
        PaymentServiceInterface $payments,
    ) {
        $order->load(['user', 'items']);
        $shipment = $shipping->getByOrder($order->id);
        $payment = $payments->getByOrder($order->id);

        return view('orders::show', compact('order', 'shipment', 'payment'));
    }

    public function updateStatus(Request $request, Order $order, OrderServiceInterface $orders)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        try {
            $orders->updateStatus($order->id, $data['status']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order '.$order->number().' status updated to '.$data['status'].'.');
    }
}
