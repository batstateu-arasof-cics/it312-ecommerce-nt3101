@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
@include('dashboard::partials.admin-menu')
<h1 class="text-2xl font-bold mb-6">Admin dashboard</h1>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Orders</p>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </div>
    
</div>

<div class="grid md:grid-cols-2 gap-6 mb-6">
    <section class="bg-white rounded shadow p-4 mb-6">
        <h2 class="font-semibold mb-3">Orders by status</h2>
        @foreach (\App\Modules\Orders\Models\Order::STATUSES as $status)
            <div class="flex justify-between text-sm py-2 border-b">
                <span class="capitalize">{{ $status }}</span>
                <span class="font-semibold">
                    {{ $summary['orders_by_status'][$status] ?? 0 }}
                </span>
            </div>
        @endforeach
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Low stock</h2>
        @forelse ($lowStock as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->stock }} left</p>
        @empty
            <p class="text-sm text-gray-500">No low-stock products.</p>
        @endforelse
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Top products</h2>
        @forelse ($summary['top_products'] as $product)
            <div class="flex justify-between text-sm py-2 border-b">
                <span>{{ $product->name }}</span>
                <span class="font-semibold">
                    {{ $product->quantity_sold }} sold
                </span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No products sold yet.</p>
        @endforelse
    </section>
</div>

<div class="mt-6">
    <a href="{{ route('admin.reports.sales') }}"
       class="inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
        View Sales Report
    </a>
</div>
{{-- TODO (Dashboard team): links to admin pages of other teams (products, orders, inventory, vouchers, reviews) as they are merged --}}
@endsection
