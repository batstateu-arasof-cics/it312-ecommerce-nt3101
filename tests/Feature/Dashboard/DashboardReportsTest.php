<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Dashboard\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function createOrder(User $customer, string $status, string $date, float $total): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => $total,
            'payment_method' => 'cod',
        ]);

        $order->created_at = $date;
        $order->updated_at = $date;
        $order->save();

        return $order;
    }

    private function addOrderItem(Order $order, Product $product, int $quantity): void
    {
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);
    }

    public function test_admin_dashboard_displays_orders_by_status_and_top_five_products(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $products = Product::take(6)->get();

        $pendingOrder = $this->createOrder(
            $customer,
            Order::PENDING,
            '2026-12-20 10:00:00',
            1000
        );

        $paidOrder = $this->createOrder(
            $customer,
            Order::PAID,
            '2026-12-20 11:00:00',
            500
        );

        foreach ($products as $index => $product) {
            $this->addOrderItem(
                $pendingOrder,
                $product,
                10 - $index
            );
        }

        $this->addOrderItem($paidOrder, $products[0], 5);

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Orders by status')
            ->assertSee('Top products');

        foreach ($products->take(5) as $product) {
            $response->assertSee($product->name);
        }

        $summary = app(ReportService::class)->salesSummary();

          $this->assertSame(1, (int) $summary['orders_by_status'][Order::PENDING]);
          $this->assertSame(1, (int) $summary['orders_by_status'][Order::PAID]);

          $this->assertCount(5, $summary['top_products']);
          $this->assertNotContains(
              $products->get(5)->id,
              $summary['top_products']->pluck('id')->all()
        );

        $this->assertDatabaseHas('orders', [
            'id' => $paidOrder->id,
            'status' => Order::PAID,
        ]);
    }

    public function test_sales_report_respects_selected_date_range(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $includedOrder = $this->createOrder(
            $customer,
            Order::PENDING,
            '2026-12-20 10:00:00',
            1000
        );

        $excludedOrder = $this->createOrder(
            $customer,
            Order::PAID,
            '2026-12-10 10:00:00',
            2000
        );

        $this->addOrderItem($includedOrder, $product, 3);
        $this->addOrderItem($excludedOrder, $product, 8);

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.sales', [
                'from' => '2026-12-19',
                'to' => '2026-12-21',
            ]))
            ->assertOk()
            ->assertSee('Sales Report')
            ->assertSee('₱1,000.00')
            ->assertSee('Total orders');

        $this->assertDatabaseHas('orders', [
            'id' => $includedOrder->id,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $excludedOrder->id,
        ]);

        $summary = app(ReportService::class)->salesSummary(
          '2026-12-19',
          '2026-12-21'
        );

        $this->assertSame(1, (int) $summary['orders_by_status'][Order::PENDING]);
        $this->assertArrayNotHasKey(Order::PAID, $summary['orders_by_status']);

        $this->assertCount(1, $summary['top_products']);
        $this->assertSame(3, (int) $summary['top_products']->first()->quantity_sold);
      }

    public function test_sales_report_can_be_exported_as_csv(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', [
                'from' => '2026-12-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=utf-8')
            ->assertDownload('sales-report.csv');
    }

    public function test_customer_cannot_access_admin_dashboard_or_reports(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.reports.sales'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.reports.export'))
            ->assertForbidden();
    }
}
