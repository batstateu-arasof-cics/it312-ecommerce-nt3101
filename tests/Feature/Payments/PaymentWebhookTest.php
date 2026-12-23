<?php

namespace Tests\Feature\Payments;

use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function makePendingPayment(): Payment
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 250,
            'payment_method' => 'online',
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'cs_test_'.$order->id,
        ]);
    }

    private function postWebhook(string $type, Payment $payment): TestResponse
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

    public function test_paid_webhook_marks_the_payment_paid_and_dispatches_payment_confirmed(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $this->postWebhook('checkout.paid', $payment)
            ->assertOk()
            ->assertJson(['received' => true]);

        $payment->refresh();

        $this->assertSame(Payment::PAID, $payment->status);
        $this->assertNotNull($payment->paid_at);
        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
        Event::assertDispatched(PaymentConfirmed::class, fn ($event) => $event->payment->is($payment));
    }

    public function test_paid_webhook_marks_the_order_paid_through_the_order_listener(): void
    {
        $payment = $this->makePendingPayment();

        $this->postWebhook('checkout.paid', $payment)->assertOk();

        $this->assertSame(Order::PAID, $payment->order->fresh()->status);
    }

    public function test_failed_webhook_marks_the_payment_failed_without_confirming(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $this->postWebhook('checkout.failed', $payment)->assertOk();

        $payment->refresh();

        $this->assertSame(Payment::FAILED, $payment->status);
        $this->assertNull($payment->paid_at);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }

    public function test_repeated_webhook_is_ignored(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $this->postWebhook('checkout.paid', $payment)->assertOk();
        $paidAt = $payment->fresh()->paid_at;

        $this->postWebhook('checkout.paid', $payment)->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));
        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
    }

    public function test_webhook_for_an_unknown_checkout_is_ignored(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $body = json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'cs_unknown_checkout',
                'reference' => 'PAY-0',
                'amount' => 250,
                'status' => 'paid',
            ],
        ]);

        $signature = hash_hmac('sha256', $body, config('services.payment_gateway.webhook_secret'));

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_MOCK_SIGNATURE' => $signature,
        ], $body)->assertOk();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }
}
