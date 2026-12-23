@extends('layouts.app')

@section('title', 'Payment failed')

@section('content')
<div class="max-w-lg mx-auto bg-white rounded shadow p-6">
    <h1 class="text-2xl font-bold mb-2">Payment failed</h1>
    <p class="text-gray-600 mb-6">Your payment was not completed. You can try again from your cart.</p>

    <dl class="text-sm space-y-2">
        <div class="flex justify-between border-b pb-2">
            <dt class="text-gray-500">Order number</dt>
            <dd class="font-semibold">{{ $order->number() }}</dd>
        </div>
        <div class="flex justify-between border-b pb-2">
            <dt class="text-gray-500">Order status</dt>
            <dd class="capitalize">{{ $order->status }}</dd>
        </div>
        <div class="flex justify-between border-b pb-2">
            <dt class="text-gray-500">Payment status</dt>
            <dd class="capitalize font-semibold text-red-700">{{ $payment->status }}</dd>
        </div>
        <div class="flex justify-between">
            <dt class="text-gray-500">Amount</dt>
            <dd>&#8369;{{ number_format($payment->amount, 2) }}</dd>
        </div>
    </dl>

    <a href="{{ route('orders.index') }}" class="inline-block mt-6 text-sm underline">Back to my orders</a>
</div>
@endsection
