<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\HomeRoute;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [
            'student' => [User::ROLE_STUDENT],
            'lab technical staff' => [User::ROLE_LAB_TECHNICAL_STAFF],
            'system administrator' => [User::ROLE_SYSTEM_ADMINISTRATOR],
        ];
    }

    public function test_the_login_page_is_shown_to_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('University ID or email')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    #[DataProvider('roles')]
    public function test_an_approved_account_of_any_role_signs_in_with_its_email(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->post('/login', ['identifier' => $user->email, 'password' => 'password'])
            ->assertRedirect(HomeRoute::for($user));

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_approved_account_signs_in_with_its_university_id(): void
    {
        $user = User::factory()->create(['university_id' => 'CB23047']);

        $this->post('/login', ['identifier' => ' cb23047 ', 'password' => 'password'])
            ->assertRedirect(HomeRoute::for($user));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_is_rejected_with_a_generic_message(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['identifier' => $user->email, 'password' => 'not-the-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['form' => 'The University ID, email or password is incorrect.'])
            ->assertSessionHasInput('identifier', $user->email)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
    }

    public function test_an_unknown_account_gets_the_same_message_as_a_wrong_password(): void
    {
        $this->from('/login')
            ->post('/login', ['identifier' => 'nobody@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['form' => 'The University ID, email or password is incorrect.']);

        $this->assertGuest();
    }

    public function test_both_fields_are_required(): void
    {
        $this->from('/login')
            ->post('/login', ['identifier' => '', 'password' => ''])
            ->assertSessionHasErrors(['identifier', 'password']);

        $this->assertGuest();
    }

    public function test_a_pending_account_is_sent_to_the_approval_page_without_a_session(): void
    {
        $user = User::factory()->pending()->create();

        $this->post('/login', ['identifier' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('registration.pending'))
            ->assertSessionHas('pendingAccount.email', $user->email);

        $this->assertGuest();
    }

    public function test_a_rejected_account_cannot_sign_in(): void
    {
        $user = User::factory()->create(['account_status' => User::STATUS_REJECTED]);

        $this->from('/login')
            ->post('/login', ['identifier' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('form');

        $this->assertGuest();
    }

    public function test_a_deleted_account_cannot_sign_in(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $this->from('/login')
            ->post('/login', ['identifier' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['form' => 'The University ID, email or password is incorrect.']);

        $this->assertGuest();
    }

    public function test_a_submitted_role_is_ignored(): void
    {
        $student = User::factory()->create();

        $this->post('/login', [
            'identifier' => $student->email,
            'password' => 'password',
            'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
        ]);

        $this->assertAuthenticatedAs($student);
        $this->assertSame(User::ROLE_STUDENT, auth()->user()->role);
    }

    public function test_sign_in_is_locked_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['identifier' => $user->email, 'password' => 'not-the-password']);
        }

        $this->from('/login')
            ->post('/login', ['identifier' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('form');

        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('form'));
        $this->assertGuest();
    }

    public function test_fields_sent_as_arrays_are_rejected_as_invalid_instead_of_failing(): void
    {
        $this->from('/login')
            ->post('/login', ['identifier' => ['CB24011'], 'password' => ['secret']])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['identifier', 'password']);
    }

    public function test_a_password_cannot_sign_in_by_matching_only_bcrypts_first_72_bytes(): void
    {
        $password = str_repeat('a', 72);
        $user = User::factory()->create(['password' => $password]);

        $this->from('/login')
            ->post('/login', ['identifier' => $user->email, 'password' => $password.'-extra'])
            ->assertSessionHasErrors('form');

        $this->assertGuest();
    }

    public function test_hashing_refuses_values_longer_than_72_bytes_instead_of_truncating_them(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Hash::make(str_repeat('é', 37));
    }

    public function test_signing_in_returns_to_the_requested_page_when_the_role_may_open_it(): void
    {
        $staff = User::factory()->staff()->create();

        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));

        $this->post('/login', ['identifier' => $staff->email, 'password' => 'password'])
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_signing_in_ignores_a_requested_page_that_belongs_to_another_role(): void
    {
        $student = User::factory()->create();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->post('/login', ['identifier' => $student->email, 'password' => 'password'])
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_a_signed_in_user_visiting_the_login_page_goes_to_their_home_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(HomeRoute::for($user));
    }
}
