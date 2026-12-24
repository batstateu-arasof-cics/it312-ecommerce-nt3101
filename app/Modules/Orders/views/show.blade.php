@extends('layouts.app')

@section('title', 'Order ' . $order->number())

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <a href="{{ route('orders.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to my orders</a>
        <h1 class="text-2xl font-bold mt-2">Order {{ $order->number() }}</h1>
        <p class="text-sm text-gray-500">Placed on {{ $order->created_at->format('M d, Y h:i A') }}</p>
    </div>

    <div class="flex items-center gap-3">
        <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize bg-gray-100 text-gray-800">
            {{ $order->status }}
        </span>

        @if ($order->status === \App\Modules\Orders\Models\Order::PENDING)
            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                    Cancel Order
                </button>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white p-4 rounded shadow text-sm">
        <h2 class="font-semibold mb-2">Shipping Address</h2>
        <p class="text-gray-700">{{ $order->shipping_address ?? 'No address provided' }}</p>
    </div>

    <div class="bg-white p-4 rounded shadow text-sm">
        <h2 class="font-semibold mb-2">Payment</h2>
        <p class="uppercase font-medium">{{ $order->payment_method }}</p>
        <p class="text-gray-600 capitalize mt-1">
            Status: {{ in_array($order->status, [\App\Modules\Orders\Models\Order::PAID, \App\Modules\Orders\Models\Order::SHIPPED, \App\Modules\Orders\Models\Order::COMPLETED], true) ? 'Paid' : ucfirst($order->status) }}
        </p>
    </div>

    <div class="bg-white p-4 rounded shadow text-sm">
        <h2 class="font-semibold mb-2">Tracking</h2>
        @if ($shipment)
            <p class="text-gray-700">Tracking #: <span class="font-medium">{{ $shipment->tracking_number ?? 'Pending' }}</span></p>
            <p class="text-gray-600 capitalize mt-1">Status: {{ $shipment->status }}</p>
        @else
            <p class="text-gray-500">Not shipped yet.</p>
        @endif
    </div>
</div>

<div class="bg-white rounded shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="text-left border-b bg-gray-50">
            <tr>
                <th class="p-3">Product</th>
                <th class="p-3 text-right">Unit Price</th>
                <th class="p-3 text-right">Qty</th>
                <th class="p-3 text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr class="border-b">
                    <td class="p-3 font-medium">{{ $item->product_name }}</td>
                    <td class="p-3 text-right">₱{{ number_format($item->unit_price, 2) }}</td>
                    <td class="p-3 text-right">{{ $item->quantity }}</td>
                    <td class="p-3 text-right">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="bg-gray-50">
            <tr>
                <td colspan="3" class="p-3 text-right text-gray-600">Subtotal</td>
                <td class="p-3 text-right">₱{{ number_format($order->subtotal, 2) }}</td>
            </tr>
            @if ($order->discount > 0)
                <tr>
                    <td colspan="3" class="p-3 text-right text-green-600">Discount ({{ $order->voucher_code }})</td>
                    <td class="p-3 text-right text-green-600">-₱{{ number_format($order->discount, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td colspan="3" class="p-3 text-right text-gray-600">Shipping Fee</td>
                <td class="p-3 text-right">₱{{ number_format($order->shipping_fee, 2) }}</td>
            </tr>
            <tr class="font-bold text-base border-t">
                <td colspan="3" class="p-3 text-right">Total</td>
                <td class="p-3 text-right">₱{{ number_format($order->total, 2) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
@endsection
