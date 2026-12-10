<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LessonUploadTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
        $this->course = Course::create(['title' => 'ICT', 'slug' => 'ict', 'status' => 'published']);
    }

    /** The smallest header that is recognised as an MP4 file, padded to some length. */
    private function mp4Bytes(): string
    {
        return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 3000);
    }

    private function sendChunk(string $id, string $bytes, int $offset, int $total)
    {
        return $this->post('/api/admin/lesson-uploads', [
            'upload_id' => $id, 'offset' => $offset, 'total' => $total,
            'chunk' => UploadedFile::fake()->createWithContent('chunk', $bytes),
        ], ['Accept' => 'application/json']);
    }

    public function test_video_sent_in_pieces_is_attached_and_playable(): void
    {
        $bytes = $this->mp4Bytes();
        $id = (string) Str::uuid();
        $total = strlen($bytes);

        $this->sendChunk($id, substr($bytes, 0, 1000), 0, $total)->assertJsonPath('data.received', 1000);
        // a retried piece must not be duplicated
        $this->sendChunk($id, substr($bytes, 0, 1000), 0, $total)->assertJsonPath('data.received', 1000);
        $this->sendChunk($id, substr($bytes, 1000), 1000, $total)->assertJsonPath('data.received', $total);

        $lesson = $this->postJson('/api/admin/lessons/add', [
            'course_id' => $this->course->id, 'title' => 'Intro', 'type' => 'video',
            'video_source' => 'upload', 'video_upload_id' => $id, 'video_upload_name' => 'intro.mp4',
        ])->assertJsonPath('status', true)->json('data');

        $this->assertSame($total, $lesson['video_size']);
        $this->assertSame($bytes, Storage::disk('local')->get($lesson['video_path']));
        // the admin gets a link that really plays
        $this->get($lesson['video']['stream_url'])->assertOk()->assertHeader('content-type', 'video/mp4');
    }

    public function test_a_file_that_is_not_a_video_is_refused_without_creating_a_lesson(): void
    {
        $id = (string) Str::uuid();
        $this->sendChunk($id, 'just some text', 0, 14)->assertOk();

        $this->postJson('/api/admin/lessons/add', [
            'course_id' => $this->course->id, 'title' => 'Bad', 'video_source' => 'upload', 'video_upload_id' => $id,
        ])->assertStatus(422);

        $this->assertSame(0, Lesson::count());
    }

    public function test_a_lesson_always_lands_in_a_section_so_it_shows_in_the_curriculum(): void
    {
        $this->postJson('/api/admin/lessons/add', ['course_id' => $this->course->id, 'title' => 'One', 'type' => 'text'])
            ->assertJsonPath('status', true);

        $this->getJson("/api/admin/courses/{$this->course->id}")
            ->assertJsonPath('data.sections.0.title', 'Course content')
            ->assertJsonPath('data.sections.0.lessons.0.title', 'One');
    }

    public function test_deleting_a_section_keeps_its_lessons_visible(): void
    {
        $first = $this->course->sections()->create(['title' => 'First', 'sort_order' => 0]);
        $this->course->sections()->create(['title' => 'Second', 'sort_order' => 1]);
        $this->course->lessons()->create(['title' => 'Kept', 'slug' => 'kept', 'type' => 'text', 'course_section_id' => $first->id]);

        $this->deleteJson("/api/admin/course-sections/delete/{$first->id}")->assertJsonPath('status', true);

        $this->getJson("/api/admin/courses/{$this->course->id}")
            ->assertJsonPath('data.sections.0.title', 'Second')
            ->assertJsonPath('data.sections.0.lessons.0.title', 'Kept');
    }
}
