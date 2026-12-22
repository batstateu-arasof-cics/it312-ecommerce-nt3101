<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_category_filter_limits_results_and_keeps_the_selection(): void
    {
        $coffee = $this->createCategory('Test Coffee');
        $snacks = $this->createCategory('Test Snacks');
        $coffeeProduct = $this->createProduct($coffee, 'Arabica Coffee', 180);
        $snackProduct = $this->createProduct($snacks, 'Dried Mangoes', 120);

        $this->get(route('search.index', ['category_id' => $coffee->id]))
            ->assertOk()
            ->assertSee($coffeeProduct->name)
            ->assertDontSee($snackProduct->name)
            ->assertSee('value="'.$coffee->id.'" selected', false);
    }

    public function test_price_range_filters_products_inclusively_and_combines_with_category(): void
    {
        $coffee = $this->createCategory('Test Coffee');
        $snacks = $this->createCategory('Test Snacks');
        $lowCoffee = $this->createProduct($coffee, 'Low Coffee', 100);
        $midCoffee = $this->createProduct($coffee, 'Mid Coffee', 200);
        $highCoffee = $this->createProduct($coffee, 'High Coffee', 300);
        $midSnack = $this->createProduct($snacks, 'Mid Snack', 200);

        $this->get(route('search.index', [
            'category_id' => $coffee->id,
            'min_price' => 100,
            'max_price' => 200,
        ]))
            ->assertOk()
            ->assertSee($lowCoffee->name)
            ->assertSee($midCoffee->name)
            ->assertDontSee($highCoffee->name)
            ->assertDontSee($midSnack->name)
            ->assertSee('value="100"', false)
            ->assertSee('value="200"', false);
    }

    public function test_invalid_price_range_returns_a_validation_error_and_preserves_input(): void
    {
        $this->from(route('search.index'))
            ->get(route('search.index', ['min_price' => 300, 'max_price' => 100]))
            ->assertRedirect(route('search.index'))
            ->assertSessionHasErrors('max_price')
            ->assertSessionHas('_old_input.min_price', '300');
    }

    private function createCategory(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);
    }

    private function createProduct(Category $category, string $name, float $price): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'price' => $price,
            'stock' => 10,
            'is_active' => true,
        ]);
    }
}
