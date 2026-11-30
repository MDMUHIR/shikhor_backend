<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single-row configuration for the home page "Online batches are ongoing" section.
        Schema::create('batch_sections', function (Blueprint $table) {
            $table->id();
            $table->string('badge')->default('Online Course');
            $table->string('heading')->default('Online Batches are ongoing!');
            $table->string('subheading')->nullable();
            $table->json('items')->nullable(); // [{title, subtitle, icon, link}]
            $table->string('cta_label')->nullable();
            $table->string('cta_link')->nullable();
            $table->foreignId('featured_course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_sections');
    }
};
