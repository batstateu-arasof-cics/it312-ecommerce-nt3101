<?php

namespace Tests\Feature;

use App\Contracts\CartServiceInterface;
use App\Contracts\CatalogServiceInterface;
use App\Contracts\OrderServiceInterface;
use App\Events\OrderCancelled;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_order_detail_page_and_non_owner_gets_403(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $order = Order::create([
            'user_id' => $owner->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
        ]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->number());

        $this->actingAs($other)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }

    public function test_customer_can_cancel_pending_order_and_fires_order_cancelled(): void
    {
        Event::fake([OrderCancelled::class]);

        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
        ]);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        Event::assertDispatched(OrderCancelled::class, fn ($event) => $event->order->id === $order->id);
    }

    public function test_cannot_cancel_shipped_order(): void
    {
        Event::fake([OrderCancelled::class]);

        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'status' => Order::SHIPPED,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 150,
            'payment_method' => 'cod',
        ]);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertSessionHas('error');

        $this->assertSame(Order::SHIPPED, $order->fresh()->status);
        Event::assertNotDispatched(OrderCancelled::class);
    }

    public function test_admin_can_view_orders_and_update_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 200,
            'discount' => 0,
            'shipping_fee' => 50,
            'total' => 250,
            'payment_method' => 'cod',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->number());

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => Order::PAID])
            ->assertSessionHas('success');

        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_create_from_cart_throws_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create();

        $fakeItem = (object) [
            'product_id' => 1,
            'quantity' => 5,
            'product' => (object) ['name' => 'Test Product', 'price' => 100],
        ];

        $this->mock(CartServiceInterface::class, function ($mock) use ($fakeItem) {
            $mock->shouldReceive('getItems')->once()->andReturn(collect([$fakeItem]));
        });

        $this->mock(CatalogServiceInterface::class, function ($mock) {
            $mock->shouldReceive('isAvailable')->once()->with(1, 5)->andReturn(false);
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Insufficient stock for Test Product.');

        app(OrderServiceInterface::class)->createFromCart($user->id, ['payment_method' => 'cod']);
    }
}
