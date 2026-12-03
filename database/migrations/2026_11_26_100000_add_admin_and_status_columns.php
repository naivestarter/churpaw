<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('is_admin')->default(false)->after('password'));
        Schema::table('products', fn (Blueprint $t) => $t->boolean('is_active')->default(true)->after('featured'));
        Schema::table('posts', fn (Blueprint $t) => $t->boolean('is_published')->default(true)->after('published_at'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('is_active'));
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('is_published'));
    }
};
