<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    private function cat(string $name): Category
    {
        return Category::where('name', $name)->firstOrFail();
    }

    /* ------------------------------------------------------------------ data */

    public function test_starter_data_has_categories_and_pet_types(): void
    {
        $this->assertSame(Category::PET, $this->cat('Dogs')->type);
        $this->assertSame(Category::CATEGORY, $this->cat('Pet Beds')->type);
        $bed = Product::where('slug', 'plush-calming')->first();
        $this->assertSame(['Pet Beds'], $bed->categories);
        $this->assertEqualsCanonicalizing(['Dogs', 'Cats'], $bed->pets);
        $this->assertSame(['Pet Beds', 'Dogs', 'Cats'], collect($bed->labels)->sortBy(fn ($n) => $n === 'Pet Beds' ? 0 : 1)->values()->all());
    }

    /* ------------------------------------------------------------------ home: featured categories */

    public function test_featured_category_cards_link_to_the_filtered_shop(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        foreach (['Leashes & Collars' => 'leashes-collars', 'Pet Beds' => 'pet-beds', 'Tug Toys' => 'tug-toys'] as $name => $slug) {
            $this->assertStringContainsString('<a class="cat" href="'.route('shop', ['cat' => $slug]).'">', $html, $name);
        }
        $this->assertStringContainsString(e('Leashes & Collars'), $html);
    }

    public function test_only_featured_active_categories_with_products_appear_on_the_home_page(): void
    {
        $this->cat('Pet Beds')->update(['is_featured' => false]);
        $empty = Category::create(['name' => 'Empty Shelf', 'slug' => 'empty-shelf', 'type' => 'category', 'is_featured' => true]);
        $off = $this->cat('Tug Toys');
        $off->update(['is_active' => false]);

        $html = $this->get(route('home'))->getContent();
        $this->assertStringNotContainsString('?cat=pet-beds"', $html);      // not featured
        $this->assertStringNotContainsString('empty-shelf', $html);          // nothing to buy in it yet
        $this->assertStringNotContainsString('?cat=tug-toys"', $html);      // switched off
        $this->assertStringContainsString('?cat=leashes-collars"', $html);

        $product = Product::first();
        $product->terms()->attach($empty->id);
        $this->get(route('home'))->assertSee('?cat=empty-shelf"', false);
    }

    public function test_the_category_block_disappears_when_nothing_is_featured(): void
    {
        Category::ofType('category')->update(['is_featured' => false]);
        $this->get(route('home'))->assertOk()->assertDontSee('Tailor Your Pet Experience');
        $this->admin()->get(route('admin.pages.edit', 'home'))->assertSee('Tailor Your Pet Experience')->assertSee('No featured categories yet');
    }

    /* ------------------------------------------------------------------ home: shop by pets */

    public function test_shop_by_pets_links_to_pet_filters_and_skips_pets_without_products(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('shop', ['pet' => 'dogs']).'"', $html);
        $this->assertStringContainsString('href="'.route('shop', ['pet' => 'cats']).'"', $html);
        $this->assertStringNotContainsString('pet=birds', $html);            // Birds exists but has no product yet

        Product::first()->terms()->attach($this->cat('Birds')->id);
        $this->get(route('home'))->assertSee('pet=birds', false);
    }

    /* ------------------------------------------------------------------ shop filtering */

    public function test_shop_filters_by_category_pet_or_both(): void
    {
        $beds = $this->get(route('shop', ['cat' => 'pet-beds']))->assertOk()->getContent();
        $this->assertSame(2, substr_count($beds, 'class="pcard"'));

        $cats = $this->get(route('shop', ['pet' => 'cats']))->getContent();
        $this->assertSame(3, substr_count($cats, 'class="pcard"'));

        $expect = fn ($cat, $pet) => Product::active()->inGroup($this->cat($cat))->inGroup($this->cat($pet))->count();
        foreach ([['Pet Beds', 'Dogs'], ['Pet Beds', 'Cats'], ['Tug Toys', 'Cats'], ['Leashes & Collars', 'Dogs']] as [$c, $p]) {
            $html = $this->get(route('shop', ['cat' => $this->cat($c)->slug, 'pet' => $this->cat($p)->slug]))->getContent();
            $this->assertSame($expect($c, $p), substr_count($html, 'class="pcard"'), "$c + $p");
        }
        $this->assertSame(0, $expect('Tug Toys', 'Cats'));                   // proves the combined filter can narrow to nothing
    }

    public function test_old_name_based_links_still_work(): void
    {
        $this->assertSame(2, substr_count($this->get(route('shop', ['cat' => 'Pet Beds']))->getContent(), 'class="pcard"'));
        $dogs = $this->get(route('shop', ['cat' => 'Dogs']))->getContent();   // Dogs is now a pet type
        $this->assertSame(9, substr_count($dogs, 'class="pcard"'));
    }

    public function test_unknown_and_switched_off_groups_have_no_products(): void
    {
        $this->assertSame(0, substr_count($this->get(route('shop', ['cat' => 'nope']))->getContent(), 'class="pcard"'));
        $this->assertSame(0, substr_count($this->get(route('shop', ['pet' => 'nope']))->getContent(), 'class="pcard"'));
        $this->cat('Pet Beds')->update(['is_active' => false]);
        $this->assertSame(0, substr_count($this->get(route('shop', ['cat' => 'pet-beds']))->getContent(), 'class="pcard"'));
        $this->get(route('shop'))->assertDontSee('?cat=pet-beds', false);
    }

    public function test_the_sidebar_lists_categories_and_pets_with_counts_and_keeps_filters(): void
    {
        $res = $this->get(route('shop', ['cat' => 'pet-beds', 'q' => 'plush']))->assertOk();
        $res->assertSee('Shop by Pet')->assertSee('id="pet-list"', false)->assertDontSee('Birds');
        $html = $res->getContent();
        $this->assertStringContainsString(e(route('shop', ['cat' => 'pet-beds', 'pet' => 'dogs', 'q' => 'plush'])), $html);   // choosing a pet keeps category + search
        $this->assertMatchesRegularExpression('~pet=dogs[^>]*>Dogs <em>9</em>~', $html);
    }

    public function test_search_also_matches_category_names(): void
    {
        $this->assertGreaterThan(0, substr_count($this->get(route('shop', ['q' => 'Tug Toys']))->getContent(), 'class="pcard"'));
    }

    public function test_product_cards_and_pages_show_their_labels(): void
    {
        $this->get(route('product.show', Product::where('slug', 'plush-calming')->first()))->assertSee('Pet Beds · Dogs');
    }

    /* ------------------------------------------------------------------ admin: categories screen */

    public function test_category_screens_require_an_admin(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.categories.index'))->assertForbidden();
    }

    public function test_admin_lists_categories_and_pet_types(): void
    {
        $this->admin()->get(route('admin.categories.index'))->assertOk()->assertSee('Pet Beds')->assertSee('/shop?cat=pet-beds')->assertDontSee('Birds');
        $this->get(route('admin.categories.index', ['type' => 'pet']))->assertOk()->assertSee('Dogs')->assertSee('Birds')->assertSee('not shown to visitors until a product uses it');
    }

    public function test_admin_can_create_edit_toggle_and_delete_a_category(): void
    {
        Storage::fake('public');
        $this->admin();
        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['type' => 'category', 'name' => 'Chew Toys', 'is_active' => 1, 'is_featured' => 1, 'image' => UploadedFile::fake()->image('c.jpg', 800, 600)])
            ->assertRedirect(route('admin.categories.index', ['type' => 'category']));
        $c = $this->cat('Chew Toys');
        $this->assertSame('chew-toys', $c->slug);
        $this->assertTrue($c->is_featured);
        $this->assertStringStartsWith('storage/uploads/categories/', $c->image);
        Storage::disk('public')->assertExists(substr($c->image, strlen('storage/')));

        $this->put(route('admin.categories.update', $c), ['name' => 'Chewy Things', 'slug' => 'chewy', 'is_active' => 1])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('chewy', $c->slug);
        $this->assertFalse($c->is_featured);                                   // switch left off on the form
        $this->assertSame(Category::CATEGORY, $c->type);                       // type cannot be changed after creation
        $this->patchJson(route('admin.categories.toggle', $c), ['field' => 'is_active'])->assertOk()->assertJsonPath('value', false);
        $this->patchJson(route('admin.categories.toggle', $c), ['field' => 'bogus'])->assertStatus(422);

        $product = Product::first();
        $product->terms()->attach($c->id);
        $img = $c->image;
        $this->delete(route('admin.categories.destroy', $c))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $c->id]);
        $this->assertDatabaseMissing('category_product', ['category_id' => $c->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);           // the product stays
        Storage::disk('public')->assertMissing(substr($img, strlen('storage/')));
    }

    public function test_names_are_unique_per_type_and_slugs_are_made_unique(): void
    {
        $this->admin();
        $this->post(route('admin.categories.store'), ['type' => 'category', 'name' => 'Pet Beds', 'is_active' => 1])->assertSessionHasErrors('name');
        $this->post(route('admin.categories.store'), ['type' => 'pet', 'name' => 'Pet Beds', 'is_active' => 1])->assertSessionHasNoErrors();   // a pet type may share a name; slug gets a suffix
        $this->assertSame('pet-beds-2', Category::where('type', 'pet')->where('name', 'Pet Beds')->value('slug'));
        $this->post(route('admin.categories.store'), ['type' => 'category', 'name' => '', 'is_active' => 1])->assertSessionHasErrors('name');
        $this->post(route('admin.categories.store'), ['type' => 'nonsense', 'name' => 'X'])->assertSessionHasErrors('type');
    }

    public function test_categories_can_be_reordered_within_their_own_tab(): void
    {
        $this->admin();
        $order = fn () => Category::ofType('category')->ordered()->pluck('name')->all();
        $before = $order();
        $second = Category::ofType('category')->ordered()->get()[1];
        $this->post(route('admin.categories.move', $second), ['dir' => 'up'])->assertRedirect();
        $after = $order();
        $this->assertSame($before[1], $after[0]);
        $this->assertSame($before[0], $after[1]);
    }

    /* ------------------------------------------------------------------ admin: product form */

    public function test_product_form_lists_categories_and_pet_types_to_tick(): void
    {
        $product = Product::where('slug', 'plush-calming')->first();
        $res = $this->admin()->get(route('admin.products.edit', $product))->assertOk()->assertSee('name="category_ids[]"', false)->assertSee('Shop by Pets')->assertSee('Birds')->assertSee('Pet Beds');
        $this->assertMatchesRegularExpression('~value="'.Category::where('name', 'Pet Beds')->value('id').'" checked~', $res->getContent());
    }

    public function test_ticking_boxes_and_adding_new_names_assigns_them_without_duplicates(): void
    {
        $this->admin();
        $product = Product::where('slug', 'plush-calming')->first();
        $beds = $this->cat('Pet Beds');
        $cats = Category::where('name', 'Cats')->where('type', 'pet')->first();
        $before = Category::count();

        $this->put(route('admin.products.update', $product), [
            'name' => $product->name, 'slug' => $product->slug, 'price' => 40, 'is_active' => 1,
            'category_ids' => [$beds->id, $cats->id], 'new_categories' => 'pet beds, Cozy Corner', 'new_pets' => 'Rabbits',
        ])->assertSessionHasNoErrors();

        $product = $product->fresh();
        $this->assertEqualsCanonicalizing(['Pet Beds', 'Cozy Corner'], $product->categories);   // "pet beds" reused the existing one
        $this->assertEqualsCanonicalizing(['Cats', 'Rabbits'], $product->pets);
        $this->assertSame($before + 2, Category::count());                                     // only Cozy Corner and Rabbits were new
        $this->assertSame('pet', Category::where('name', 'Rabbits')->value('type'));
    }

    public function test_a_product_needs_at_least_one_category_or_pet_type(): void
    {
        $this->admin()->post(route('admin.products.store'), ['name' => 'Bare', 'price' => 5, 'is_active' => 1])->assertSessionHasErrors('category_ids');
        $this->post(route('admin.products.store'), ['name' => 'Pet only', 'price' => 5, 'is_active' => 1, 'category_ids' => [Category::where('name', 'Cats')->value('id')]])->assertSessionHasNoErrors();
        $this->assertSame(['Cats'], Product::where('name', 'Pet only')->first()->pets);
    }

    public function test_deleting_a_product_does_not_delete_its_categories(): void
    {
        $product = Product::where('slug', 'plush-calming')->first();
        $product->delete();
        $this->assertNotNull($this->cat('Pet Beds'));
        $this->assertDatabaseMissing('category_product', ['product_id' => $product->id]);
    }
}
