<?php

namespace App\Modules\Payments\Services;

use App\Contracts\PaymentServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(private GatewayClient $gateway) {}

    public function createPayment(Order $order, string $method): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $method,
            'status' => Payment::PENDING,
            'amount' => $order->total,
        ]);

        if ($method === 'online') {
            try {
                $checkout = $this->gateway->createCheckout($payment);

                $payment->update([
                    'gateway_reference' => $checkout['id'],
                    'checkout_url' => $checkout['checkout_url'],
                ]);
            } catch (Throwable $e) {
                // Gateway down: the order stays pending and the customer stays on our site.
                Log::warning('Could not create checkout', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        return $payment;
    }

    public function handleWebhook(array $payload): void
    {
        // The controller has already checked the signature (WebhookController).
        $reference = $payload['data']['id'] ?? null;
        $type = $payload['type'] ?? null;

        if (! is_string($reference) || $reference === '') {
            Log::warning('Payment webhook is missing the checkout id', $payload);

            return;
        }

        $payment = Payment::where('gateway_reference', $reference)->first();

        if (! $payment) {
            Log::warning('Payment webhook for an unknown checkout', $payload);

            return;
        }

        // Gateways may send the same webhook twice; only the first one counts.
        if (in_array($payment->status, [Payment::PAID, Payment::FAILED], true)) {
            return;
        }

        if ($type === 'checkout.paid') {
            $payment->update([
                'status' => Payment::PAID,
                'paid_at' => now(),
            ]);

            PaymentConfirmed::dispatch($payment);
        } elseif ($type === 'checkout.failed') {
            $payment->update(['status' => Payment::FAILED]);
        }
    }
}
