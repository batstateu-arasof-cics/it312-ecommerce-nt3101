<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminProductsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_product_management_routes_require_an_admin(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_admin_can_create_products_with_unique_slugs_from_the_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->createCategory('Test Coffee');

        $payload = [
            'name' => 'New Coffee Blend',
            'category_id' => $category->id,
            'description' => 'A locally roasted blend.',
            'price' => '250.00',
            'stock' => 12,
        ];

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $payload)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'New Coffee Blend',
            'slug' => 'new-coffee-blend',
            'category_id' => $category->id,
            'stock' => 12,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), $payload)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'New Coffee Blend',
            'slug' => 'new-coffee-blend-2',
        ]);

        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('New Coffee Blend');
    }

    public function test_admin_can_edit_and_deactivate_a_product_without_changing_inventory_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->createCategory('Test Coffee');
        $product = $this->createProduct($category, 'Old Blend', 8);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit product');

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Updated Blend',
                'category_id' => $category->id,
                'description' => 'Updated description.',
                'price' => '275.50',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('updated-blend', $product->slug);
        $this->assertSame('8', (string) $product->stock);
        $this->assertSame('275.50', $product->price);

        $this->actingAs($admin)
            ->patch(route('admin.products.deactivate', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertFalse($product->fresh()->is_active);
        $this->get(route('catalog.show', $product->fresh()))->assertNotFound();
    }

    public function test_admin_product_validation_rejects_non_positive_prices_and_invalid_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = $this->createCategory('Test Coffee');

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Invalid Blend',
                'category_id' => $category->id,
                'price' => '0',
                'stock' => 1,
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['price']);

        $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Invalid Category Blend',
                'category_id' => 99999,
                'price' => '100',
                'stock' => 1,
            ])
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors(['category_id']);

        $this->assertDatabaseMissing('products', ['name' => 'Invalid Blend']);
        $this->assertDatabaseMissing('products', ['name' => 'Invalid Category Blend']);
    }

    private function createCategory(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);
    }

    private function createProduct(Category $category, string $name, int $stock): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'price' => 150,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
