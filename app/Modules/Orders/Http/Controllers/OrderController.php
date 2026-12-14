<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentServiceInterface;
use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(10);

        return view('orders::index', compact('orders'));
    }

    public function show(
        Request $request,
        Order $order,
        ShippingServiceInterface $shipping,
        PaymentServiceInterface $payments,
    ) {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('items');
        $shipment = $shipping->getByOrder($order->id);
        $payment = $payments->getByOrder($order->id);

        return view('orders::show', compact('order', 'shipment', 'payment'));
    }

    public function cancel(Request $request, Order $order, OrderServiceInterface $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        try {
            $orders->updateStatus($order->id, Order::CANCELLED);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order '.$order->number().' has been cancelled.');
    }
}
