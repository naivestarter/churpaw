<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use Concerns;

    private function type(Request $request): string
    {
        return $request->query('type') === Category::PET ? Category::PET : Category::CATEGORY;
    }

    public function index(Request $request)
    {
        $type = $this->type($request);
        $items = Category::ofType($type)->ordered()
            ->withCount(['products as products_count' => fn ($p) => $p->where('products.is_active', true)])->get();

        return view('admin.categories.index', [
            'items' => $items, 'type' => $type,
            'counts' => Category::selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.categories.form', ['category' => new Category(['type' => $this->type($request), 'is_active' => true, 'is_featured' => $this->type($request) === Category::CATEGORY])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->payload($request);
        $data['slug'] = Category::uniqueSlug($data['slug'] ?: $data['name']);
        $data['image'] = $request->file('image') ? ImageStore::store($request->file('image'), 'categories') : null;
        $data['sort'] = (Category::max('sort') ?? -1) + 1;
        $category = Category::create($data);

        return redirect()->route('admin.categories.index', ['type' => $category->type])->with('status', "“{$category->name}” was added.");
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category, 'products' => $category->products()->orderBy('products.name')->get()]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->payload($request, $category);
        $data['slug'] = Category::uniqueSlug($data['slug'] ?: $data['name'], $category->id);
        $data['image'] = ImageStore::sync($request->file('image'), $request->boolean('remove_image'), $category->image, 'categories', null);
        $category->update($data);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        ImageStore::forget($category->image);
        $category->delete();   // products simply lose this tag

        return redirect()->route('admin.categories.index', ['type' => $category->type])->with('status', "“{$category->name}” was deleted.");
    }

    public function toggle(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $field = $request->validate(['field' => ['required', 'in:is_featured,is_active']])['field'];
        $category->update([$field => ! $category->$field]);
        $msg = $field === 'is_featured'
            ? ($category->is_featured ? 'Now shown on the home page.' : 'Removed from the home page.')
            : ($category->is_active ? 'Visible in the shop.' : 'Hidden from the shop.');

        return $request->expectsJson() ? response()->json(['message' => $msg, 'value' => $category->$field]) : back()->with('status', $msg);
    }

    public function move(Request $request, Category $category): RedirectResponse
    {
        $dir = $request->validate(['dir' => ['required', 'in:up,down']])['dir'];
        $ids = Category::ofType($category->type)->ordered()->pluck('id')->all();
        $i = array_search($category->id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }
        foreach ($ids as $pos => $id) {
            Category::whereKey($id)->update(['sort' => $pos]);
        }

        return back();
    }

    private function payload(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->where('type', $request->input('type', $category?->type))->ignore($category?->id)],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'type' => [$category ? 'prohibited' : 'required', 'in:category,pet'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'name.unique' => 'You already have one with this name.',
            'slug.regex' => 'Use lowercase letters, numbers and dashes only.',
        ]);

        return [
            'name' => trim($data['name']),
            'slug' => $data['slug'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ] + ($category ? [] : ['type' => $data['type']]);
    }
}
