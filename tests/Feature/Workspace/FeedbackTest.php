<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** Flash toasts, page-level alerts, confirmations and expired forms. */
class FeedbackTest extends TestCase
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

    public function test_the_signed_out_message_is_a_toast_on_the_sign_in_page_shown_only_once(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('data-toasts', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('data-timeout="4500"', false)
            ->assertSee('aria-label="Dismiss notification"', false)
            ->assertSeeText('You have signed out.');

        $this->get('/login')->assertOk()->assertDontSeeText('You have signed out.')->assertDontSee('data-toasts', false);
    }

    public function test_a_workspace_confirmation_is_one_polite_toast(): void
    {
        $response = $this->actingAs(User::factory()->staff()->create())
            ->withSession(['status' => 'Equipment updated.'])
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('data-timeout="4500"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'Equipment updated.'));
    }

    public function test_each_kind_of_message_has_its_own_timing_and_errors_are_announced_assertively(): void
    {
        $html = $this->actingAs(User::factory()->administrator()->create())
            ->withSession([
                'status' => ['Account updated.', 'Account updated.'],
                'info' => 'Exports run overnight.',
                'warning' => 'Check the details.',
                'error' => 'The photo could not be saved.',
            ])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Account updated.'));
        $this->assertMatchesRegularExpression('/aria-live="assertive"[^>]*>\s*<div class="toast toast-bad" data-toast data-timeout="8000">/', $html);
        $this->assertStringContainsString('class="toast toast-warn" data-toast data-timeout="7000"', $html);
        $this->assertStringContainsString('class="toast toast-info" data-toast data-timeout="5000"', $html);
        $this->assertStringContainsString('class="toast toast-ok" data-toast data-timeout="4500"', $html);
    }

    public function test_a_message_that_needs_action_can_stay_until_dismissed(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => ['message' => 'Your documents could not be stored.', 'persistent' => true]])
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('data-timeout="0"', false)
            ->assertSeeText('Your documents could not be stored.');
    }

    public function test_a_problem_that_stopped_an_action_stays_on_the_page_instead_of_a_toast(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['form' => 'This item is on loan and cannot be edited until it is returned.']));

        $this->actingAs(User::factory()->staff()->create())
            ->withSession(['errors' => $errors])
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('data-page-alert', false)
            ->assertSee('role="alert"', false)
            ->assertDontSee('data-toasts', false)
            ->assertSeeText('This item is on loan and cannot be edited until it is returned.');
    }

    public function test_destructive_account_actions_ask_for_confirmation_in_the_page(): void
    {
        $account = User::factory()->create(['full_name' => 'Nur Aisyah Kamal']);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('m1.users.show', $account))
            ->assertOk()
            ->assertSee('data-confirm="Delete this account?"', false)
            ->assertSee('data-confirm="Revoke this approval?"', false)
            ->assertSee('data-confirm-detail="Nur Aisyah Kamal can no longer sign in. Their records are kept."', false)
            ->assertDontSee('onsubmit', false);
    }

    public function test_a_guest_sent_to_sign_in_from_a_signed_in_page_is_told_why(): void
    {
        $this->get(route('staff.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('info', 'Sign in to continue.');
    }

    public function test_a_form_sent_after_the_session_ended_returns_to_sign_in_with_a_reason(): void
    {
        $this->enforceCsrfTokens();
        $account = User::factory()->pending()->create();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('m1.users.approve', $account), ['_token' => 'from-the-old-session'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('info', 'Your session ended, so nothing was saved. Sign in again to continue.');

        $this->assertSame(User::STATUS_PENDING, $account->fresh()->account_status);
    }

    public function test_a_page_left_open_too_long_returns_with_what_was_typed_except_passwords(): void
    {
        $this->enforceCsrfTokens();
        $admin = User::factory()->administrator()->create();
        $account = User::factory()->create(['full_name' => 'Before']);
        $edit = route('m1.users.edit', $account);

        $this->actingAs($admin)
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin', 'Referer' => $edit])
            ->put(route('m1.users.update', $account), ['_token' => 'stale', 'full_name' => 'After', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1'])
            ->assertRedirect($edit)
            ->assertSessionHas('warning', 'This page was open too long, so your changes were not saved. Check them and try again.')
            ->assertSessionHasInput('full_name', 'After')
            ->assertSessionMissing('_old_input.password');

        $this->assertSame('Before', $account->fresh()->full_name);
    }

    public function test_an_expired_form_from_another_site_gets_the_expired_page(): void
    {
        $this->enforceCsrfTokens();
        $account = User::factory()->pending()->create();

        $this->actingAs(User::factory()->administrator()->create())
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post(route('m1.users.approve', $account), ['_token' => 'forged'])
            ->assertStatus(419)
            ->assertSeeText('This page')
            ->assertSeeText('expired.')
            ->assertSee('Go to your dashboard');

        $this->assertSame(User::STATUS_PENDING, $account->fresh()->account_status);
    }
}
