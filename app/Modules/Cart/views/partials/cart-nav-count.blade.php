@auth
    @php
        $cartItemCount = \App\Modules\Cart\Models\CartItem::where('user_id', auth()->id())->sum('quantity');
    @endphp
    Cart ({{ $cartItemCount }})
@endauth
