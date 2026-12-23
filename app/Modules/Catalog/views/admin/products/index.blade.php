@extends('layouts.app')

@section('title', 'Admin products')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Products</h1>
    <a href="{{ route('admin.products.create') }}" class="bg-gray-900 text-white rounded px-4 py-2">Add product</a>
</div>

@if (session('success'))
    <p class="rounded bg-green-100 text-green-800 px-4 py-2 mb-4">{{ session('success') }}</p>
@endif

<div class="overflow-x-auto bg-white rounded shadow">
    <table class="w-full text-sm">
        <thead class="text-left border-b">
            <tr>
                <th class="p-3">Product</th>
                <th class="p-3">Category</th>
                <th class="p-3">Price</th>
                <th class="p-3">Status</th>
                <th class="p-3">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-b">
                    <td class="p-3">
                        <p class="font-medium">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500">{{ $product->slug }}</p>
                    </td>
                    <td class="p-3">{{ $product->category->name }}</td>
                    <td class="p-3">₱{{ number_format($product->price, 2) }}</td>
                    <td class="p-3">{{ $product->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="p-3">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.products.edit', $product) }}" class="underline">Edit</a>
                            @if ($product->is_active)
                                <form method="POST" action="{{ route('admin.products.deactivate', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-red-700 underline">Deactivate</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-4 text-gray-500">No products found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $products->links() }}</div>
@endsection
