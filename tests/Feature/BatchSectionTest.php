<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BatchSectionTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $status): Course
    {
        return Course::create([
            'title' => 'Course '.$status, 'slug' => 'course-'.$status, 'status' => $status,
            'price' => 100, 'description' => 'x',
        ]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'badge' => 'Online Course',
            'heading' => 'Batches ongoing',
            'subheading' => 'Book now',
            'items' => [['title' => 'Class 9, 10', 'subtitle' => 'SSC', 'icon' => 'book']],
            'cta_label' => 'See all',
            'cta_link' => '/courses',
            'is_active' => true,
        ];
    }

    public function test_public_gets_default_section_without_auth(): void
    {
        $this->getJson('api/batch-section')->assertOk()->assertJsonPath('data.featured_course', null);
    }

    public function test_admin_updates_and_public_sees_published_featured_course(): void
    {
        $course = $this->course('published');
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));

        $this->postJson('api/admin/batch-section/update', $this->payload(['featured_course_id' => $course->id]))
            ->assertOk()->assertJsonPath('data.heading', 'Batches ongoing');

        $this->getJson('api/batch-section')
            ->assertOk()
            ->assertJsonPath('data.featured_course.id', $course->id)
            ->assertJsonPath('data.items.0.title', 'Class 9, 10');
    }

    public function test_unpublished_featured_course_and_hidden_section_are_not_public(): void
    {
        $draft = $this->course('draft');
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
        $this->postJson('api/admin/batch-section/update', $this->payload(['featured_course_id' => $draft->id]))->assertOk();

        $this->getJson('api/batch-section')->assertJsonPath('data.featured_course', null);
        $this->getJson('api/admin/batch-section')->assertJsonPath('data.featured_course.id', $draft->id);

        $this->postJson('api/admin/batch-section/update', $this->payload(['is_active' => false]))->assertOk();
        $this->getJson('api/batch-section')->assertJsonPath('data', null);
    }

    public function test_customer_cannot_update(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'customer']));
        $this->postJson('api/admin/batch-section/update', $this->payload())->assertStatus(403);
    }
}
