<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A course can have several instructors. courses.instructor_id stays as the lead
 * instructor; this table lists everyone who teaches the course, the lead included.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_instructor', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->primary(['course_id', 'user_id']);
        });

        DB::table('course_instructor')->insertUsing(
            ['course_id', 'user_id', 'sort_order'],
            DB::table('courses')->whereNotNull('instructor_id')->select('id', 'instructor_id', DB::raw('0'))
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('course_instructor');
    }
};
