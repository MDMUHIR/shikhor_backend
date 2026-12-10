<?php

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Migrations\Migration;

/** Lessons saved without a section were invisible in the curriculum; give them one. */
return new class extends Migration
{
    public function up(): void
    {
        Lesson::whereNull('course_section_id')->get()->groupBy('course_id')->each(function ($lessons, $courseId) {
            $course = Course::find($courseId);

            if (! $course) {
                return;
            }

            Lesson::whereIn('id', $lessons->pluck('id'))->update(['course_section_id' => $course->defaultSection()->id]);
            $course->refreshLessonStats();
        });
    }

    public function down(): void
    {
        // nothing to undo: which lessons had no section is not recorded
    }
};
