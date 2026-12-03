<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $products = Product::ordered()->search($q)->paginate(12)->withQueryString();

        return view('admin.products.index', ['products' => $products, 'q' => $q]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['is_active' => true]), 'groups' => $this->groups()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request);
        $data['slug'] = $this->uniqueSlug(Product::class, $data['slug'] ?? null, $data['name']);
        $data['image'] = ImageStore::sync($request->file('image'), false, null, 'products', 'img/product-placeholder.jpg');
        $data['sort'] = (Product::max('sort') ?? -1) + 1;
        $terms = $data['_terms'];
        unset($data['_terms']);
        $product = Product::create($data);
        $product->terms()->sync($terms);

        return redirect()->route('admin.products.edit', $product)->with('status', "“{$product->name}” was created.");
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', ['product' => $product, 'groups' => $this->groups()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->payload($request, $product);
        $data['slug'] = $this->uniqueSlug(Product::class, $data['slug'] ?? null, $data['name'], $product->id);
        $data['image'] = ImageStore::sync($request->file('image'), $request->boolean('remove_image'), $product->image, 'products', 'img/product-placeholder.jpg');
        $terms = $data['_terms'];
        unset($data['_terms']);
        $product->update($data);
        $product->terms()->sync($terms);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        ImageStore::forget($product->image);
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "“{$product->name}” was deleted.");
    }

    /** Flip "featured" or "visible" straight from the list (works with or without JavaScript). */
    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $field = $request->validate(['field' => ['required', 'in:featured,is_active']])['field'];
        $product->update([$field => ! $product->$field]);
        $msg = $field === 'featured'
            ? ($product->featured ? 'Added to the home page.' : 'Removed from the home page.')
            : ($product->is_active ? 'Now visible in the shop.' : 'Hidden from the shop.');

        return $request->expectsJson() ? response()->json(['message' => $msg, 'value' => $product->$field]) : back()->with('status', $msg);
    }

    public function move(Request $request, Product $product): RedirectResponse
    {
        $this->reorder($product, $request->validate(['dir' => ['required', 'in:up,down']])['dir']);

        return back();
    }

    private function payload(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'compare_price' => ['nullable', 'numeric', 'gt:price', 'max:99999'],
            'category_ids' => ['array', 'required_without_all:new_categories,new_pets'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'new_categories' => ['nullable', 'string', 'max:300'],
            'new_pets' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:3000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'compare_price.gt' => 'The original price must be higher than the sale price.',
            'slug.regex' => 'Use lowercase letters, numbers and dashes only.',
            'category_ids.required_without_all' => 'Choose at least one category or pet type.',
        ]);

        // ticked boxes plus anything typed into "add new" (reusing an existing name instead of duplicating it)
        $ids = collect($data['category_ids'] ?? []);
        foreach ($this->splitList($data['new_categories'] ?? null, 5) as $name) {
            $ids->push(Category::findOrCreateByName($name, Category::CATEGORY)->id);
        }
        foreach ($this->splitList($data['new_pets'] ?? null, 5) as $name) {
            $ids->push(Category::findOrCreateByName($name, Category::PET)->id);
        }
        $ids = $ids->unique()->values()->all();
        if ($ids === []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['category_ids' => 'Choose at least one category or pet type.']);
        }

        return [
            'name' => $data['name'],
            'slug' => $data['slug'] ?? null,
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'price' => $data['price'],
            'compare_price' => $data['compare_price'] ?? null,
            '_terms' => $ids,
            'featured' => $request->boolean('featured'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /** Every category and pet type, for the checkbox lists on the product form. */
    private function groups(): array
    {
        $all = Category::ordered()->get();

        return ['categories' => $all->where('type', Category::CATEGORY), 'pets' => $all->where('type', Category::PET)];
    }
}
