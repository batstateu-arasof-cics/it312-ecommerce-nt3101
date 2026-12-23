<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\WishlistItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartWishlistTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_cart_module_renders_wishlist_product_partial(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->view('cart::partials.product-wishlist', ['product' => $product])
            ->assertSee('Add to wishlist');

        $this->actingAs($customer)
            ->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Wishlist')
            ->assertSee('Cart (0)')
            ->assertSee('Add to wishlist');

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Add to wishlist');
    }

    public function test_cart_and_wishlist_pages_link_between_each_other(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee(route('wishlist.index'))
            ->assertSee('Wishlist');

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee(route('cart.index'))
            ->assertSee('Back to cart');
    }

    public function test_cart_add_rejects_quantity_above_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => $product->stock + 1])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_cart_total_quantity_cannot_exceed_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $product->stock,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertSessionHasErrors('quantity');
    }

    public function test_cart_owner_can_update_and_remove_but_another_user_cannot(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $other = User::factory()->create();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($owner)
            ->patch(route('cart.update', $item), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);

        $this->actingAs($other)
            ->patch(route('cart.update', $item), ['quantity' => 3])
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('cart.remove', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);

        $this->actingAs($owner)
            ->delete(route('cart.remove', $item))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_wishlist_can_be_toggled_and_viewed(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Add to cart');

        $this->actingAs($customer)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_cart_update_rejects_quantity_above_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => $product->stock + 1])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_another_user_cannot_remove_wishlist_item(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $other = User::factory()->create();
        $product = Product::firstOrFail();
        $item = WishlistItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('wishlist.remove', $item))
            ->assertRedirect(route('wishlist.index'));

        $this->assertDatabaseMissing('wishlist_items', ['id' => $item->id]);

        $item = WishlistItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($other)
            ->delete(route('wishlist.remove', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('wishlist_items', ['id' => $item->id]);
    }

    public function test_wishlist_item_can_move_to_cart_and_nav_shows_quantity(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        WishlistItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        CartItem::where('user_id', $customer->id)
            ->where('product_id', $product->id)
            ->delete();
        WishlistItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->post(route('wishlist.move', $product))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($customer)
            ->view('cart::partials.cart-nav-count')
            ->assertSee('Cart (1)');
    }

    public function test_move_to_cart_rejects_stock_limit_and_keeps_wishlist_item(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        WishlistItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
        CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => $product->stock,
        ]);

        $this->actingAs($customer)
            ->post(route('wishlist.move', $product))
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_another_user_cannot_move_wishlist_item_to_cart(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $other = User::factory()->create();
        $product = Product::firstOrFail();
        WishlistItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($other)
            ->post(route('wishlist.move', $product))
            ->assertForbidden();
    }
}
