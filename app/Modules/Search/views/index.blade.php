@extends('layouts.app')

@section('title', 'Search')

@section('content')
<form method="GET" action="{{ route('search.index') }}" class="grid gap-3 md:grid-cols-5 mb-6">
    <div class="md:col-span-2">
        <label for="q" class="block text-sm font-medium mb-1">Keyword</label>
        <input id="q" name="q" value="{{ old('q', $query) }}" placeholder="Search products" class="w-full border rounded px-3 py-2">
        @error('q') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium mb-1">Category</label>
        <select id="category_id" name="category_id" class="w-full border rounded px-3 py-2">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $filters['category_id'] ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="min_price" class="block text-sm font-medium mb-1">Minimum price</label>
        <input id="min_price" name="min_price" type="number" min="0" step="0.01" value="{{ old('min_price', $filters['min_price'] ?? '') }}" class="w-full border rounded px-3 py-2">
        @error('min_price') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="max_price" class="block text-sm font-medium mb-1">Maximum price</label>
        <input id="max_price" name="max_price" type="number" min="0" step="0.01" value="{{ old('max_price', $filters['max_price'] ?? '') }}" class="w-full border rounded px-3 py-2">
        @error('max_price') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div class="md:col-span-5">
        <button class="bg-gray-900 text-white rounded px-4 py-2">Search</button>
        <a href="{{ route('search.index') }}" class="ml-2 underline">Clear filters</a>
    </div>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @forelse ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block p-3">
            <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
            <p class="font-medium">{{ $product->name }}</p>
            <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
        </a>
    @empty
        <p>No products match these filters.</p>
    @endforelse
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection
