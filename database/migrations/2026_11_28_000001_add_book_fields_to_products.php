<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Books live in the products table so cart, checkout, orders and delivery work unchanged.
        Schema::table('products', function (Blueprint $table) {
            $table->string('type', 20)->default('product')->index();
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('isbn', 40)->nullable();
            $table->string('language', 40)->nullable();
            $table->string('edition', 60)->nullable();
            $table->unsignedInteger('pages')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'author', 'publisher', 'isbn', 'language', 'edition', 'pages']);
        });
    }
};
