@extends('layouts.app')

@section('title', 'Admin · Orders')

@section('content')
<h1 class="text-2xl font-bold mb-6">All Orders</h1>

@if ($orders->isEmpty())
    <p>No orders found.</p>
@else
    <table class="w-full bg-white rounded shadow text-sm">
        <thead class="text-left border-b bg-gray-50">
            <tr>
                <th class="p-3">Order</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Date</th>
                <th class="p-3">Payment</th>
                <th class="p-3 text-right">Total</th>
                <th class="p-3">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orders as $order)
                <tr class="border-b">
                    <td class="p-3 font-medium">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:underline">
                            {{ $order->number() }}
                        </a>
                    </td>
                    <td class="p-3">{{ $order->user?->name ?? 'Guest' }}</td>
                    <td class="p-3">{{ $order->created_at->format('M d, Y') }}</td>
                    <td class="p-3 uppercase">{{ $order->payment_method }}</td>
                    <td class="p-3 text-right">₱{{ number_format($order->total, 2) }}</td>
                    <td class="p-3">
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="border rounded px-2 py-1 text-xs capitalize">
                                @foreach (\App\Modules\Orders\Models\Order::STATUSES as $status)
                                    <option value="{{ $status }}" @selected($order->status === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1 bg-blue-600 text-white text-xs rounded hover:bg-blue-700">
                                Update
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-6">{{ $orders->links() }}</div>
@endif
@endsection
