<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Integration flow: customer checks out online -> pays at the mock gateway ->
 * signed webhook arrives -> payment is paid -> order becomes paid.
 * Modules: Orders (Orders team), Payments (Payments team).
 */
class OnlinePaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function postWebhook(Payment $payment, string $type = 'checkout.paid')
    {
        $body = json_encode([
            'type' => $type,
            'data' => [
                'id' => $payment->gateway_reference,
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => $type === 'checkout.paid' ? 'paid' : 'failed',
            ],
        ]);

        $signature = hash_hmac('sha256', $body, config('services.payment_gateway.webhook_secret'));

        return $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_MOCK_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_online_payment_webhook_marks_the_payment_and_order_paid(): void
    {
        // Arrange: fake the gateway checkout creation so no gateway server is needed.
        Http::fake([
            '*/v1/checkouts' => Http::response([
                'id' => 'cs_test_integration_1',
                'checkout_url' => 'http://localhost:9000/pay/cs_test_integration_1',
                'status' => 'open',
            ], 201),
        ]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $stockBefore = $product->stock;

        // Cart -> checkout with online payment.
        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online'])
            ->assertRedirect('http://localhost:9000/pay/cs_test_integration_1');

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(Order::PENDING, $order->status);           // Orders team
        $this->assertSame(Payment::PENDING, $payment->status);       // Payments team
        $this->assertSame('cs_test_integration_1', $payment->gateway_reference);
        $this->assertSame($stockBefore - 2, $product->fresh()->stock);

        // Act: the gateway sends a signed checkout.paid webhook.
        $this->postWebhook($payment)
            ->assertOk()
            ->assertJson(['received' => true]);

        // Assert: Payments marks the payment paid, Orders marks the order paid.
        $payment->refresh();
        $this->assertSame(Payment::PAID, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(Order::PAID, $order->fresh()->status);

        // Replaying the same webhook must not change the paid timestamp.
        $paidAt = $payment->paid_at;
        $this->postWebhook($payment)->assertOk();
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));
        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_failed_online_payment_leaves_the_order_unpaid(): void
    {
        Http::fake([
            '*/v1/checkouts' => Http::response([
                'id' => 'cs_test_integration_2',
                'checkout_url' => 'http://localhost:9000/pay/cs_test_integration_2',
                'status' => 'open',
            ], 201),
        ]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online']);

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        $this->postWebhook($payment, 'checkout.failed')->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);   // Payments team
        $this->assertSame(Order::PENDING, $order->fresh()->status);      // Orders team
    }
}
