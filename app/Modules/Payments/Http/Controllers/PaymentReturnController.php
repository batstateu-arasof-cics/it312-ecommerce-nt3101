<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentReturnController extends Controller
{
    /** The gateway redirects here after a successful payment. */
    public function success(Request $request): View|RedirectResponse
    {
        return $this->show($request, 'payments::success');
    }

    /** The gateway redirects here after a failed or cancelled payment. */
    public function failed(Request $request): View|RedirectResponse
    {
        return $this->show($request, 'payments::failed');
    }

    private function show(Request $request, string $view): View|RedirectResponse
    {
        $checkoutId = (string) $request->query('checkout_id', '');

        $payment = Payment::query()
            ->where('gateway_reference', $checkoutId)
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->first();

        if (! $payment || ! $payment->order) {
            return redirect()->route('orders.index')->with('error', 'Payment not found.');
        }

        return view($view, [
            'payment' => $payment,
            'order' => $payment->order,
        ]);
    }
}
