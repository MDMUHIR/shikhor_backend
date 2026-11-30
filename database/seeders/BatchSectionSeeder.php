<?php

namespace Database\Seeders;

use App\Models\BatchSection;
use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Database\Seeder;

class BatchSectionSeeder extends Seeder
{
    public function run(): void
    {
        $ssc = CourseCategory::firstOrCreate(
            ['slug' => 'class-9-10'],
            ['name' => 'Class 9-10 (SSC)', 'description' => 'SSC preparation for Class 9 and 10', 'status' => true, 'sort_order' => 7, 'image' => 'images/category-1.jpg']
        );
        $hsc = CourseCategory::firstOrCreate(
            ['slug' => 'hsc-academic'],
            ['name' => 'HSC Academic', 'description' => 'Class 11-12 (HSC) subject courses', 'status' => true, 'sort_order' => 6, 'image' => 'images/category-1.jpg']
        );

        // A published Class 9-10 course so the category filter has something to show.
        $template = Course::published()->first();
        Course::updateOrCreate(
            ['slug' => 'ssc-science-math-class-9-10'],
            [
                'course_category_id' => $ssc->id,
                'instructor_id' => $template?->instructor_id,
                'title' => 'SSC Science & Math for Class 9-10',
                'subtitle' => 'Chapter-by-chapter SSC preparation with practice tests',
                'short_description' => 'Complete SSC Science and Higher Math preparation for Class 9 and 10.',
                'description' => 'A full SSC preparation batch: concept classes, board-style practice and weekly live doubt-solving for Class 9-10 students.',
                'thumbnail' => $template?->thumbnail,
                'level' => 'intermediate',
                'language' => 'bn',
                'price' => 2000,
                'offer_price' => 1200,
                'access_days' => 365,
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(2),
                'certificate_enabled' => true,
            ]
        );

        BatchSection::query()->delete();

        BatchSection::create([
            'badge' => 'Online Course',
            'heading' => 'Online Batches are ongoing!',
            'subheading' => 'Book your seat now!',
            'items' => [
                ['title' => 'Class 9, 10', 'subtitle' => 'SSC Preparation', 'icon' => 'book', 'link' => '/courses?category='.$ssc->slug],
                ['title' => 'College', 'subtitle' => 'HSC Preparation', 'icon' => 'book-open', 'link' => '/courses?category='.$hsc->slug],
            ],
            'cta_label' => 'See All Courses',
            'cta_link' => '/courses',
            'featured_course_id' => Course::published()->orderByDesc('is_featured')->orderByDesc('total_students')->value('id'),
            'is_active' => true,
        ]);
    }
}
