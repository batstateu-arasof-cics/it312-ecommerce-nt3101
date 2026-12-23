@extends('layouts.app')

@section('title', 'Wishlist')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Your wishlist</h1>
    <a href="{{ route('cart.index') }}" class="underline">Back to cart</a>
</div>

@if ($items->isEmpty())
    <p>Your wishlist is empty. <a href="{{ route('catalog.index') }}" class="underline">Continue shopping</a></p>
@else
    <div class="grid md:grid-cols-3 gap-4">
        @foreach ($items as $item)
            <article class="bg-white rounded shadow p-4">
                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-full h-40 object-cover rounded mb-3">
                <h2 class="font-semibold">{{ $item->product->name }}</h2>
                <p class="text-sm mb-4">₱{{ number_format($item->product->price, 2) }}</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('catalog.show', $item->product) }}" class="underline text-sm">View</a>
                    <form method="POST" action="{{ route('wishlist.move', $item->product) }}">
                        @csrf
                        <button type="submit" class="text-sm underline">Add to cart</button>
                    </form>
                    <form method="POST" action="{{ route('wishlist.remove', $item) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-700 underline">Remove</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
