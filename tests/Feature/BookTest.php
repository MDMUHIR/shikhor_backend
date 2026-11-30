<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return $extra + [
            'name' => 'Test Book',
            'author' => 'Jane Author',
            'publisher' => 'Pub House',
            'price' => 500,
            'offer_price' => 400,
            'stock' => 10,
            'pages' => 200,
            'language' => 'en',
            'status' => 'active',
        ];
    }

    public function test_admin_manages_books_and_public_sees_only_active_books(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));

        $id = $this->postJson('api/admin/books/add', $this->payload())
            ->assertOk()->assertJsonPath('data.type', 'book')->assertJsonPath('data.slug', 'test-book')->json('data.id');
        $this->postJson('api/admin/books/add', $this->payload(['name' => 'Hidden Draft', 'status' => 'draft']))->assertOk();

        $this->getJson('api/books')->assertOk()->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.author', 'Jane Author');
        $this->getJson('api/books/test-book')->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson('api/books/hidden-draft')->assertStatus(404);
        $this->getJson('api/admin/books')->assertJsonCount(2, 'data.data');

        $this->postJson('api/admin/books/update', $this->payload(['book_id' => $id, 'name' => 'Renamed', 'price' => 600, 'offer_price' => 450]))
            ->assertOk()->assertJsonPath('data.name', 'Renamed')->assertJsonPath('data.slug', 'test-book');

        $this->deleteJson("api/admin/books/delete/$id")->assertOk();
        $this->getJson('api/books/test-book')->assertStatus(404);
    }

    public function test_books_search_filters_and_are_kept_out_of_the_store(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
        $this->postJson('api/admin/books/add', $this->payload(['name' => 'Alpha', 'author' => 'Ann']))->assertOk();
        $this->postJson('api/admin/books/add', $this->payload(['name' => 'Beta', 'author' => 'Bob', 'price' => 100, 'offer_price' => null]))->assertOk();
        Product::create(['name' => 'Notebook', 'slug' => 'notebook', 'price' => 50, 'stock' => 5, 'status' => 'active', 'description' => '', 'short_description' => '']);

        $this->getJson('api/books?search=Bob')->assertJsonCount(1, 'data.data')->assertJsonPath('data.data.0.name', 'Beta');
        $this->getJson('api/books?author=Ann')->assertJsonCount(1, 'data.data');
        $this->getJson('api/books?sort=price_asc')->assertJsonPath('data.data.0.name', 'Beta');
        $this->getJson('api/books/authors')->assertJsonPath('data', ['Ann', 'Bob']);

        $store = collect($this->getJson('api/products')->json('data'))->pluck('name')->all();
        $this->assertSame(['Notebook'], $store);
        $this->assertCount(1, $this->getJson('api/products/search?q=Notebook')->json('data.data') ?? $this->getJson('api/products/search?q=Notebook')->json('data'));
    }

    public function test_offer_price_must_not_exceed_price_and_customers_cannot_write(): void
    {
        Sanctum::actingAs(User::factory()->create(['type' => 'admin']));
        $this->postJson('api/admin/books/add', $this->payload(['offer_price' => 900]))->assertStatus(422);

        Sanctum::actingAs(User::factory()->create(['type' => 'customer']));
        $this->postJson('api/admin/books/add', $this->payload())->assertStatus(403);
    }

    public function test_a_book_can_be_added_to_the_cart(): void
    {
        $book = Product::create(['type' => 'book', 'name' => 'Cart Book', 'slug' => 'cart-book', 'author' => 'X', 'price' => 300, 'stock' => 5, 'status' => 'active', 'description' => '', 'short_description' => '']);
        Sanctum::actingAs(User::factory()->create(['type' => 'customer']));

        $this->postJson('api/cart/add', ['items' => [['product_id' => $book->id, 'quantity' => 2]]])->assertOk();
        $this->assertDatabaseHas('carts', ['product_id' => $book->id, 'quantity' => 2]);
    }
}
