<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentReturnPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /**
     * @return array{0: Order, 1: Payment}
     */
    private function makePayment(User $user, string $status): array
    {
        $order = Order::create([
            'user_id' => $user->id,
            'status' => $status === Payment::PAID ? Order::PAID : Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 250,
            'payment_method' => 'online',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => $status,
            'amount' => $order->total,
            'gateway_reference' => 'cs_test_'.$order->id,
            'paid_at' => $status === Payment::PAID ? now() : null,
        ]);

        return [$order, $payment];
    }

    public function test_success_page_shows_order_number_and_paid_status(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order, $payment] = $this->makePayment($customer, Payment::PAID);

        $this->actingAs($customer)
            ->get(route('payments.success', ['checkout_id' => $payment->gateway_reference]))
            ->assertOk()
            ->assertSee('Payment successful')
            ->assertSee($order->number())
            ->assertSee('paid');
    }

    public function test_failed_page_shows_order_number_and_failed_status(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order, $payment] = $this->makePayment($customer, Payment::FAILED);

        $this->actingAs($customer)
            ->get(route('payments.failed', ['checkout_id' => $payment->gateway_reference]))
            ->assertOk()
            ->assertSee('Payment failed')
            ->assertSee($order->number())
            ->assertSee('failed');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('payments.success'))->assertRedirect(route('login'));
        $this->get(route('payments.failed'))->assertRedirect(route('login'));
    }

    public function test_unknown_checkout_id_redirects_to_orders(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('payments.success', ['checkout_id' => 'cs_does_not_exist']))
            ->assertRedirect(route('orders.index'));
    }

    public function test_customer_cannot_view_another_users_payment(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        [, $payment] = $this->makePayment($customer, Payment::PAID);

        $this->actingAs($admin)
            ->get(route('payments.success', ['checkout_id' => $payment->gateway_reference]))
            ->assertRedirect(route('orders.index'));
    }
}
