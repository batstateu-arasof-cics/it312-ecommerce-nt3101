<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Events\StockLow;
use Illuminate\Support\Facades\Event;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_restore_stock_returns_ordered_quantity_and_only_restores_once(): void
    {
        // Arrange: get the seeded customer and product.
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $stockBeforeOrder = $product->stock;
        $orderedQuantity = 2;

        // Simulate the stock deduction from a completed checkout.
        $product->decrement('stock', $orderedQuantity);

        // Create an order.
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::CANCELLED,
            'subtotal' => 200,
            'total' => 200,
        ]);

        // Create an item belonging to that order.
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $orderedQuantity,
            'unit_price' => 100,
        ]);

        $inventory = app(InventoryServiceInterface::class);

        // Act: restore the stock.
        $inventory->restoreStock($order);

        // Assert: stock returns to its original quantity.
        $this->assertSame(
            $stockBeforeOrder,
            $product->fresh()->stock
        );

        // Assert: a cancellation movement was recorded.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'order_id' => $order->id,
            'change' => $orderedQuantity,
            'reason' => 'cancel',
        ]);

        // Act: attempt to restore the same order again.
        $inventory->restoreStock($order);

        // Assert: stock was not increased again.
        $this->assertSame(
            $stockBeforeOrder,
            $product->fresh()->stock
        );

        // Assert: only one cancellation movement exists.
        $this->assertSame(
            1,
            StockMovement::where('order_id', $order->id)
                ->where('reason', 'cancel')
                ->count()
        );
    }

    public function test_stock_low_event_is_dispatched_when_sale_reaches_threshold(): void
    {
        // Arrange: get the seeded customer and product.
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $threshold = config('inventory.low_stock_threshold');
        $orderedQuantity = 2;

        // Set stock above the threshold.
        $product->update([
            'stock' => $threshold + $orderedQuantity,
        ]);

        // Create an order.
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => 'pending',
            'subtotal' => 200,
            'total' => 200,
        ]);

        // Create an order item.
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $orderedQuantity,
            'unit_price' => 100,
        ]);

        // Fake only the StockLow event.
        Event::fake([StockLow::class]);

        // Act: deduct the stock.
        app(InventoryServiceInterface::class)->deductStock($order);

        // Assert: stock reached the threshold.
        $this->assertEquals(
            $threshold,
            $product->fresh()->stock
        );

        // Assert: StockLow was dispatched for this product.
        Event::assertDispatched(StockLow::class, function ($event) use ($product) {
            return $event->product->id === $product->id;
        });
    }

}
