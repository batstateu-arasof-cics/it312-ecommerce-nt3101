<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_category_page_shows_only_its_active_products_and_sidebar_has_working_links(): void
    {
        $coffee = $this->createCategory('Test Coffee');
        $snacks = $this->createCategory('Test Snacks');
        $coffeeProduct = $this->createProduct($coffee, 'Arabica Coffee', true);
        $inactiveCoffeeProduct = $this->createProduct($coffee, 'Archived Coffee', false);
        $snackProduct = $this->createProduct($snacks, 'Dried Mangoes', true);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee(route('catalog.category', $coffee->slug), false)
            ->assertSee(route('catalog.category', $snacks->slug), false);

        $this->get(route('catalog.category', $coffee->slug))
            ->assertOk()
            ->assertSee($coffee->name)
            ->assertSee($coffeeProduct->name)
            ->assertDontSee($inactiveCoffeeProduct->name)
            ->assertDontSee($snackProduct->name);
    }

    public function test_category_page_paginates_products(): void
    {
        $category = $this->createCategory('Test Coffee');

        for ($number = 1; $number <= 13; $number++) {
            $this->createProduct($category, 'Coffee Product '.$number, true);
        }

        $pageOne = $this->get(route('catalog.category', $category->slug))
            ->assertOk()
            ->assertSee('?page=2', false);
        $pageTwo = $this->get(route('catalog.category', ['category' => $category->slug, 'page' => 2]))
            ->assertOk();

        $productSlugs = Product::where('category_id', $category->id)->pluck('slug');
        $pageOneProducts = $productSlugs->filter(fn (string $slug) => str_contains($pageOne->getContent(), '/products/'.$slug.'"'));
        $pageTwoProducts = $productSlugs->filter(fn (string $slug) => str_contains($pageTwo->getContent(), '/products/'.$slug.'"'));

        $this->assertCount(12, $pageOneProducts);
        $this->assertCount(1, $pageTwoProducts);
    }

    private function createCategory(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);
    }

    private function createProduct(Category $category, string $name, bool $active): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'price' => 100,
            'stock' => 5,
            'is_active' => $active,
        ]);
    }
}
