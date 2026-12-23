<?php

namespace App\Modules\Cart;

use App\Contracts\CartServiceInterface;
use App\Modules\Cart\Http\Middleware\InjectWishlistButton;
use App\Modules\Cart\Services\CartService;
use App\Providers\ModuleServiceProvider;
use Illuminate\Contracts\Http\Kernel;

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

        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = $this->app->make(Kernel::class);
        $kernel->prependMiddleware(InjectWishlistButton::class);
    }
}
