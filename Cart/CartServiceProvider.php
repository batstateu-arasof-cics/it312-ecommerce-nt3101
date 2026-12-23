<?php

namespace App\Modules\Cart;

use App\Contracts\CartServiceInterface;
use App\Modules\Cart\Services\CartService;
use App\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\View;

/** Cart team - Cart & Wishlist */
class CartServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Cart';

    protected string $viewNamespace = 'cart';

    public $singletons = [
        CartServiceInterface::class => CartService::class,
    ];

    public function boot(): void
    {
        parent::boot();

        View::composer('catalog::show', function ($view): void {
            $product = $view->getData()['product'] ?? null;

            $view->with('cartWishlistProduct', $product);
        });
    }
}
