<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Contracts\CatalogServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function __construct(private CatalogServiceInterface $catalog) {}

    public function index(Request $request)
    {
        $items = WishlistItem::with('product')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('cart::wishlist', compact('items'));
    }

    public function toggle(Request $request, Product $product)
    {
        $item = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();

            return back()->with('success', $product->name.' removed from wishlist.');
        }

        WishlistItem::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', $product->name.' added to wishlist.');
    }

    public function remove(Request $request, WishlistItem $item)
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return redirect()->route('wishlist.index')->with('success', 'Item removed from wishlist.');
    }

    public function moveToCart(Request $request, Product $product)
    {
        $wishlistItem = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        abort_unless($wishlistItem !== null, 403);

        $cartItem = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);
        $newQuantity = ($cartItem->quantity ?? 0) + 1;

        if (! $this->catalog->isAvailable($product->id, $newQuantity)) {
            return redirect()->route('wishlist.index')
                ->withErrors(['quantity' => 'Not enough stock available.']);
        }

        $cartItem->quantity = $newQuantity;
        $cartItem->save();
        $wishlistItem->delete();

        return redirect()->route('cart.index')->with('success', $product->name.' moved to cart.');
    }
}
