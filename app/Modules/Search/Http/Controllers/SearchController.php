<?php

namespace App\Modules\Search\Http\Controllers;

use App\Contracts\SearchServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SearchController extends Controller
{
    public function index(Request $request, SearchServiceInterface $search)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (isset($validated['min_price'], $validated['max_price'])
            && (float) $validated['min_price'] > (float) $validated['max_price']) {
            throw ValidationException::withMessages([
                'max_price' => 'The maximum price must be greater than or equal to the minimum price.',
            ]);
        }

        $query = trim($validated['q'] ?? '');
        $filters = [
            'category_id' => $validated['category_id'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
        ];
        $categories = Category::orderBy('name')->get();
        $products = $search->search($query, $filters);

        return view('search::index', compact('products', 'query', 'filters', 'categories'));
    }
}
