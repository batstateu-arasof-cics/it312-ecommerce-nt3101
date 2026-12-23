<?php

namespace App\Modules\Cart\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectWishlistButton
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->routeIs('catalog.show')
            || ! $request->isMethod('GET')
            || $response->getStatusCode() !== 200
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $product = $request->route('product');
        if ($product === null) {
            return $response;
        }

        $html = (string) $response->getContent();
        $button = view('cart::partials.product-wishlist', compact('product'))->render();
        $updated = preg_replace(
            '/(<main\b[^>]*>)/i',
            '$1'.'<div class="mb-6 flex justify-end">'.$button.'</div>',
            $html,
            1,
        );

        if ($updated !== null) {
            $response->setContent($updated);
        }

        return $response;
    }
}
