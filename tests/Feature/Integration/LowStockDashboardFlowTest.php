<?php

namespace Tests\Feature\Integration;

use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Integration flow: an order takes a product to the low-stock threshold ->
 * Inventory fires StockLow -> the product shows in the admin dashboard low-stock list.
 * Modules: Orders (Orders team), Inventory (Inventory team), Dashboard (Dashboard team).
 */
class LowStockDashboardFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_order_that_reaches_low_stock_fires_event_and_shows_on_the_admin_dashboard(): void
    {
        $threshold = (int) config('inventory.low_stock_threshold');
        $product = Product::where('stock', '>', $threshold)->firstOrFail();
        $quantity = $product->stock - $threshold; // leaves exactly the threshold in stock

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        // Only fake the StockLow event so all other events (OrderPlaced, deduct stock) still run.
        Event::fake([StockLow::class]);

        // Act: place a COD order that drops the product to the threshold.
        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => $quantity])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();

        // Inventory: stock was deducted and StockLow fired.
        $this->assertSame(Order::PENDING, $order->status);                        // Orders team
        $this->assertSame($threshold, $product->fresh()->stock);                 // Inventory team
        Event::assertDispatched(StockLow::class, fn ($event) => $event->product->id === $product->id);

        // Dashboard: the admin sees the product in the low-stock list.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Low stock')
            ->assertSee($product->name)
            ->assertSee($threshold.' left');
    }
}
