<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(array $raw = []): void
    {
        $social = (new SocialUser)->setRaw($raw + ['email_verified' => true])->map([
            'id' => 'g-123', 'name' => 'Gina Google', 'email' => 'Gina@Example.com', 'avatar' => 'https://example.com/a.png',
        ]);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    private function codeFrom($response): string
    {
        $location = $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query, 'Redirected to: '.$location);

        return $query['code'];
    }

    public function test_new_google_user_is_created_and_exchanges_a_one_time_code_for_a_token(): void
    {
        $this->fakeGoogle();

        $response = $this->get('api/auth/google/callback');
        $response->assertRedirect();
        $this->assertStringContainsString('/auth/google/callback', $response->headers->get('Location'));
        $this->assertStringNotContainsString('token=', $response->headers->get('Location'));
        $code = $this->codeFrom($response);

        $this->assertDatabaseHas('users', ['email' => 'gina@example.com', 'google_id' => 'g-123', 'type' => 'customer']);

        $this->postJson('api/auth/google/exchange', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.email', 'gina@example.com')
            ->assertJsonStructure(['data' => ['accessToken']]);

        // One time only.
        $this->postJson('api/auth/google/exchange', ['code' => $code])->assertStatus(422);
    }

    public function test_google_links_to_an_existing_account_with_the_same_email_and_keeps_its_role(): void
    {
        $admin = User::factory()->create(['email' => 'gina@example.com', 'type' => 'admin']);
        $this->fakeGoogle();

        $code = $this->codeFrom($this->get('api/auth/google/callback'));

        $this->assertSame('g-123', $admin->fresh()->google_id);
        $this->postJson('api/auth/google/exchange', ['code' => $code])->assertOk()->assertJsonPath('data.type', 'admin');
        $this->assertSame(1, User::where('email', 'gina@example.com')->count());
    }

    public function test_unverified_google_email_and_deactivated_users_are_rejected(): void
    {
        $this->fakeGoogle(['email_verified' => false]);
        $this->assertStringContainsString('error=', $this->get('api/auth/google/callback')->headers->get('Location'));
        $this->assertDatabaseMissing('users', ['email' => 'gina@example.com']);
    }

    public function test_deactivated_account_cannot_sign_in_with_google(): void
    {
        User::factory()->create(['email' => 'gina@example.com', 'is_active' => false]);
        $this->fakeGoogle();

        $this->assertStringContainsString('error=', $this->get('api/auth/google/callback')->headers->get('Location'));
    }

    public function test_redirect_explains_when_google_is_not_configured(): void
    {
        config(['services.google.client_id' => null]);

        $response = $this->get('api/auth/google');
        $response->assertRedirect();
        $this->assertStringContainsString('error=', $response->headers->get('Location'));
    }

    public function test_bad_code_is_rejected(): void
    {
        $this->postJson('api/auth/google/exchange', ['code' => 'nope'])->assertStatus(422);
    }
}
