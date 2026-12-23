<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OnlineCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_online_checkout_creates_a_gateway_checkout_and_redirects_the_customer(): void
    {
        Http::fake([
            '*/v1/checkouts' => Http::response([
                'id' => 'cs_test_abc123',
                'checkout_url' => 'http://localhost:9000/pay/cs_test_abc123',
                'status' => 'open',
            ], 201),
        ]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online'])
            ->assertRedirect('http://localhost:9000/pay/cs_test_abc123');

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $payment = Payment::where('order_id', $order->id)->firstOrFail();

        $this->assertSame('online', $payment->method);
        $this->assertSame(Payment::PENDING, $payment->status);
        $this->assertSame('cs_test_abc123', $payment->gateway_reference);
        $this->assertSame('http://localhost:9000/pay/cs_test_abc123', $payment->checkout_url);
        $this->assertEquals((float) $order->total, (float) $payment->amount);

        Http::assertSent(function ($request) use ($order) {
            return str_ends_with($request->url(), '/v1/checkouts')
                && $request->hasHeader('Authorization', 'Bearer '.config('services.payment_gateway.secret'))
                && (float) $request['amount'] === (float) $order->total
                && $request['reference'] === 'PAY-'.$order->id
                && $request['success_url'] === url('/payments/success')
                && $request['cancel_url'] === url('/payments/failed')
                && $request['webhook_url'] === url('/payments/webhook');
        });
    }
}
