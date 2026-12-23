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

class WebhookSignatureTest extends TestCase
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

    private function bodyFor(Payment $payment): string
    {
        return json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => $payment->gateway_reference,
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'paid',
            ],
        ]);
    }

    private function postRaw(string $body, ?string $signature): TestResponse
    {
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        if ($signature !== null) {
            $headers['HTTP_X_MOCK_SIGNATURE'] = $signature;
        }

        return $this->call('POST', route('payments.webhook'), [], [], [], $headers, $body);
    }

    public function test_valid_signature_is_accepted(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();
        $body = $this->bodyFor($payment);
        $signature = hash_hmac('sha256', $body, config('services.payment_gateway.webhook_secret'));

        $this->postRaw($body, $signature)
            ->assertOk()
            ->assertJson(['received' => true]);

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        Event::assertDispatched(PaymentConfirmed::class);
    }

    public function test_invalid_signature_is_rejected_with_401(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $this->postRaw($this->bodyFor($payment), str_repeat('a', 64))
            ->assertStatus(401);

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }

    public function test_missing_signature_is_rejected_with_401(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();

        $this->postRaw($this->bodyFor($payment), null)
            ->assertStatus(401);

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }

    public function test_signature_for_a_different_body_is_rejected_with_401(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $payment = $this->makePendingPayment();
        $body = $this->bodyFor($payment);
        $signature = hash_hmac('sha256', $body, config('services.payment_gateway.webhook_secret'));

        $this->postRaw($body.' ', $signature)->assertStatus(401);

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }
}
