<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** Laravel skips CSRF checks in tests; these tests need the real check to produce a 419. */
    private function enforceCsrfTokens(): void
    {
        $this->app->singleton(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    public function test_signing_out_with_an_expired_token_still_ends_the_session(): void
    {
        $this->enforceCsrfTokens();
        $this->actingAs(User::factory()->create());

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/logout', ['_token' => 'expired-token'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'You have signed out.');

        $this->assertGuest();
    }

    public function test_another_site_cannot_sign_someone_out_without_a_valid_token(): void
    {
        $this->enforceCsrfTokens();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post('/logout', ['_token' => 'forged-token'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_are_redirected_from_signed_in_pages_to_the_login_page(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_signed_in_pages_are_not_stored_by_the_browser(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_sign_out_only_accepts_post_requests(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/logout')
            ->assertMethodNotAllowed();

        $this->assertAuthenticated();
    }

    public function test_signing_out_ends_access_to_signed_in_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'You have signed out.');

        $this->assertGuest();

        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_an_account_rejected_after_signing_in_is_signed_out_on_its_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['account_status' => User::STATUS_REJECTED]);

        $this->get('/home')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('form');

        $this->assertGuest();
    }

    public function test_the_workspace_shows_the_signed_in_account(): void
    {
        $user = User::factory()->staff()->create(['full_name' => 'Hafiz Zulkifli']);

        $this->actingAs($user)
            ->get(route('staff.dashboard'))
            ->assertSee('Hafiz Zulkifli')
            ->assertSee(User::ROLE_LAB_TECHNICAL_STAFF);
    }
}
