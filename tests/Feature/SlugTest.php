<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SlugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
    }

    public function test_products_with_the_same_name_get_different_slugs(): void
    {
        $this->postJson('/api/admin/products/add', ['name' => 'Study Lamp'])->assertJsonPath('data.slug', 'study-lamp');
        $second = $this->postJson('/api/admin/products/add', ['name' => 'Study Lamp', 'slug' => ''])
            ->assertJsonPath('data.slug', 'study-lamp-2');

        // emptying the slug while editing regenerates it from the new name
        $this->postJson('/api/admin/products/update', ['product_id' => $second->json('data.id'), 'name' => 'Desk Lamp', 'slug' => ''])
            ->assertOk();
        $this->assertDatabaseHas('products', ['id' => $second->json('data.id'), 'slug' => 'desk-lamp']);
    }

    public function test_blog_tags_and_categories_with_the_same_name_do_not_collide(): void
    {
        $this->postJson('/api/admin/blog-tags/add', ['name' => 'Exam Tips'])->assertJsonPath('data.slug', 'exam-tips');
        $this->postJson('/api/admin/blog-tags/add', ['name' => 'Exam Tips'])->assertJsonPath('data.slug', 'exam-tips-2');

        $this->postJson('/api/admin/blog-categories/add', ['name' => 'News'])->assertJsonPath('data.slug', 'news');
        $this->postJson('/api/admin/blog-categories/add', ['name' => 'News'])->assertJsonPath('data.slug', 'news-2');
    }

    public function test_courses_generate_and_regenerate_slugs(): void
    {
        $this->postJson('/api/admin/courses/add', ['title' => 'Physics Basics'])->assertJsonPath('data.slug', 'physics-basics');
        $second = $this->postJson('/api/admin/courses/add', ['title' => 'Physics Basics', 'slug' => ''])
            ->assertJsonPath('data.slug', 'physics-basics-1');

        $this->postJson('/api/admin/courses/update', ['id' => $second->json('data.id'), 'title' => 'Physics Advanced', 'slug' => ''])
            ->assertJsonPath('data.slug', 'physics-advanced');
    }
}
