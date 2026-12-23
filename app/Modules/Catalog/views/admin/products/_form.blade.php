@csrf

<div class="space-y-4">
    <div>
        <label for="name" class="block text-sm font-medium mb-1">Name</label>
        <input id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required maxlength="255" class="w-full border rounded px-3 py-2">
        @error('name') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium mb-1">Category</label>
        <select id="category_id" name="category_id" required class="w-full border rounded px-3 py-2">
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium mb-1">Description</label>
        <textarea id="description" name="description" rows="4" class="w-full border rounded px-3 py-2">{{ old('description', $product->description ?? '') }}</textarea>
        @error('description') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="price" class="block text-sm font-medium mb-1">Price (₱)</label>
        <input id="price" name="price" type="number" min="0.01" step="0.01" value="{{ old('price', $product->price ?? '') }}" required class="w-full border rounded px-3 py-2">
        @error('price') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
    </div>

    @unless (isset($product))
        <div>
            <label for="stock" class="block text-sm font-medium mb-1">Starting stock</label>
            <input id="stock" name="stock" type="number" min="0" step="1" value="{{ old('stock', 0) }}" required class="w-full border rounded px-3 py-2">
            @error('stock') <p class="text-sm text-red-700 mt-1">{{ $message }}</p> @enderror
        </div>
    @endunless
</div>

<div class="flex gap-3 mt-6">
    <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">{{ isset($product) ? 'Save changes' : 'Create product' }}</button>
    <a href="{{ route('admin.products.index') }}" class="border rounded px-4 py-2">Cancel</a>
</div>
