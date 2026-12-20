<?php

namespace App\Modules\Inventory\Services;


use App\Contracts\InventoryServiceInterface;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Events\StockLow;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

 

class InventoryService implements InventoryServiceInterface
{
    public function deductStock(Order $order): void
    {
        $lowStockProducts = [];
        DB::transaction(function () use ($order,&$lowStockProducts) {
            $threshold = config('inventory.low_stock_threshold');
            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $product->decrement('stock', min($item->quantity, $product->stock));

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'change' => -$item->quantity,
                    'reason' => 'sale',
                ]);

                $product->refresh();

                if ($product->stock <= $threshold){
                    $lowStockProducts[] = $product;
                }
            }
        });
        foreach ($lowStockProducts as $product) {
            StockLow::dispatch($product);
        }
    }

    public function restoreStock(Order $order): void
    {
        DB::transaction(function () use ($order) {

        // Lock the order to prevent simultaneous restoration.
        $lockedOrder = Order::whereKey($order->id)
            ->lockForUpdate()
            ->first();

        if (! $lockedOrder) {
            return;
        }

        // Check whether this order has already been restored.
        $alreadyRestored = StockMovement::where('order_id', $lockedOrder->id)
            ->where('reason', 'cancel')
            ->exists();

        if ($alreadyRestored) {
            return;
        }

        // Load the items belonging to this order.
        $lockedOrder->load('items');

        foreach ($lockedOrder->items as $item) {

            // Lock the product before changing its stock.
            $product = Product::lockForUpdate()
                ->find($item->product_id);

            if (! $product) {
                continue;
            }

            // Return the purchased quantity to stock.
            $product->increment('stock', $item->quantity);

            // Record the stock restoration.
            StockMovement::create([
                'product_id' => $product->id,
                'order_id' => $lockedOrder->id,
                'change' => $item->quantity,
                'reason' => 'cancel',
            ]);
        }
    });
    }

    public function lowStock(): Collection
    {
        return Product::active()
            ->where('stock', '<=', config('inventory.low_stock_threshold'))
            ->orderBy('stock')
            ->get();
    }
}
