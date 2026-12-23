@auth
    @php
        $inWishlist = \App\Modules\Cart\Models\WishlistItem::where('user_id', auth()->id())
            ->where('product_id', $product->id)
            ->exists();
    @endphp
    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" class="mt-3">
        @csrf
        <button type="submit" class="border rounded px-4 py-2">
            {{ $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' }}
        </button>
    </form>
@else
    <form method="GET" action="{{ route('login') }}" class="mt-3">
        <button type="submit" class="border rounded px-4 py-2">Add to wishlist</button>
    </form>
@endauth
