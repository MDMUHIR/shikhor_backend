<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MultiInstructorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['type' => 'admin']);
        $this->first = User::factory()->create(['type' => 'instructor', 'name' => 'First']);
        $this->second = User::factory()->create(['type' => 'instructor', 'name' => 'Second']);
    }

    private function createCourse(array $ids): array
    {
        Sanctum::actingAs($this->admin);

        return $this->postJson('/api/admin/courses/add', ['title' => 'Team course', 'status' => 'published', 'instructor_ids' => $ids])
            ->assertJsonPath('status', true)
            ->json('data');
    }

    public function test_admin_can_assign_several_instructors_in_order(): void
    {
        $course = $this->createCourse([$this->second->id, $this->first->id]);

        $this->assertSame([$this->second->id, $this->first->id], $course['instructor_ids']);
        $this->assertSame($this->second->id, $course['instructor_id']);

        $this->getJson("/api/courses/{$course['slug']}")
            ->assertJsonPath('data.instructor.name', 'Second')
            ->assertJsonPath('data.instructors.0.name', 'Second')
            ->assertJsonPath('data.instructors.1.name', 'First');
    }

    public function test_every_instructor_can_manage_the_course_and_has_it_on_their_profile(): void
    {
        $course = $this->createCourse([$this->first->id, $this->second->id]);

        foreach ([$this->first, $this->second] as $instructor) {
            $this->getJson("/api/instructors/{$instructor->id}")
                ->assertJsonPath('data.courses_count', 1)
                ->assertJsonPath('data.courses.0.id', $course['id']);

            Sanctum::actingAs($instructor);
            $this->getJson('/api/admin/courses')->assertJsonPath('data.total', 1);
            $this->getJson("/api/admin/courses/{$course['id']}")->assertOk();
        }
    }

    public function test_removing_an_instructor_takes_away_their_access(): void
    {
        $course = $this->createCourse([$this->first->id, $this->second->id]);

        $this->postJson('/api/admin/courses/update', ['id' => $course['id'], 'title' => 'Team course', 'instructor_ids' => [$this->second->id]])
            ->assertJsonPath('data.instructor_ids', [$this->second->id])
            ->assertJsonPath('data.instructor_id', $this->second->id);

        Sanctum::actingAs($this->first);
        $this->getJson("/api/admin/courses/{$course['id']}")->assertForbidden();

        // an empty value clears the list
        Sanctum::actingAs($this->admin);
        $this->postJson('/api/admin/courses/update', ['id' => $course['id'], 'title' => 'Team course', 'instructor_ids' => ''])
            ->assertJsonPath('data.instructor_ids', [])
            ->assertJsonPath('data.instructor', null);
    }

    public function test_an_instructor_cannot_change_who_teaches(): void
    {
        $course = $this->createCourse([$this->first->id, $this->second->id]);

        Sanctum::actingAs($this->first);
        $this->postJson('/api/admin/courses/update', ['id' => $course['id'], 'title' => 'Team course', 'instructor_ids' => [$this->first->id]])
            ->assertOk();

        $this->assertCount(2, Course::find($course['id'])->instructors);
    }
}
