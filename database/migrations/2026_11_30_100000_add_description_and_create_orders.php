<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->text('description')->nullable()->after('name'));

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();                 // shown to the customer, e.g. CP-261130-4821
            $table->string('status')->default('pending')->index(); // pending | processing | shipped | completed | cancelled
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('address');
            $table->string('address2')->nullable();
            $table->string('city');
            $table->string('region')->nullable();
            $table->string('postal_code');
            $table->string('country');
            $table->text('notes')->nullable();
            $table->string('payment_method')->default('cod');
            $table->decimal('subtotal', 10, 2);                 // after sale discounts
            $table->decimal('discount_total', 10, 2)->default(0);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');                              // snapshots: later price or name changes never alter an order
            $table->string('image')->nullable();
            $table->decimal('unit_price', 10, 2);                // price paid per item
            $table->decimal('original_price', 10, 2);
            $table->decimal('discount_percent', 5, 2)->nullable();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('description'));
    }
};
