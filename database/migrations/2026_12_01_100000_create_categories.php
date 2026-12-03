<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Names that describe the kind of pet a product is for, rather than the kind of product. */
    private const PETS = ['dog', 'dogs', 'cat', 'cats', 'bird', 'birds', 'small pet', 'small pets', 'rabbit', 'rabbits', 'fish', 'horse', 'horses'];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->default('category')->index();   // category = kind of product, pet = kind of pet
            $table->string('image')->nullable();
            $table->boolean('is_featured')->default(false);          // categories: show on the home page. pets: unused (all pet types show)
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unique(['category_id', 'product_id']);
        });

        // Turn the old free-text tags (products.categories JSON) into real records.
        $ids = [];
        $sort = 0;
        foreach (DB::table('products')->orderBy('id')->get(['id', 'categories']) as $product) {
            foreach ((array) json_decode((string) $product->categories, true) as $name) {
                $name = trim((string) $name);
                if ($name === '') {
                    continue;
                }
                $key = Str::lower($name);
                $ids[$key] ??= DB::table('categories')->insertGetId([
                    'name' => $name, 'slug' => $this->uniqueSlug($name), 'sort' => $sort++, 'created_at' => now(), 'updated_at' => now(),
                    'type' => in_array($key, self::PETS, true) ? 'pet' : 'category',
                ]);
                DB::table('category_product')->insertOrIgnore(['category_id' => $ids[$key], 'product_id' => $product->id]);
            }
        }

        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('categories'));
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->json('categories')->nullable());
        foreach (DB::table('products')->pluck('id') as $id) {
            $names = DB::table('category_product')->join('categories', 'categories.id', '=', 'category_product.category_id')->where('product_id', $id)->pluck('name');
            DB::table('products')->where('id', $id)->update(['categories' => json_encode($names->values())]);
        }
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('categories');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        for ($n = 2; DB::table('categories')->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
};
