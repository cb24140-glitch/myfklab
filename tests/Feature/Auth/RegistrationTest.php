<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return [
            'full_name' => 'Nur Aisyah binti Rahman',
            'university_id' => 'CB24011',
            'email' => 'aisyah@adab.umpsa.edu.my',
            'phone_number' => '012-3456789',
            'academic_program' => 'Bachelor of Computer Science (Software Engineering)',
            'study_level' => 'Year 1',
            'password' => 'lab-bench-2026',
            'password_confirmation' => 'lab-bench-2026',
            ...$overrides,
        ];
    }

    public function test_the_registration_page_is_shown_to_guests(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create your')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_a_student_account_is_created_as_pending_without_signing_in(): void
    {
        $this->post('/register', $this->validPayload())
            ->assertRedirect(route('registration.pending'))
            ->assertSessionHas('pendingAccount.university_id', 'CB24011');

        $this->assertGuest();

        $student = User::where('email', 'aisyah@adab.umpsa.edu.my')->firstOrFail();
        $this->assertSame(User::ROLE_STUDENT, $student->role);
        $this->assertSame(User::STATUS_PENDING, $student->account_status);
        $this->assertNotSame('lab-bench-2026', $student->password);
        $this->assertTrue(Hash::check('lab-bench-2026', $student->password));
    }

    public function test_privileged_attributes_in_the_request_are_ignored(): void
    {
        $administrator = User::factory()->administrator()->create();

        $this->post('/register', $this->validPayload([
            'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
            'account_status' => User::STATUS_APPROVED,
            'verified_by' => $administrator->user_id,
            'verified_at' => now()->toDateTimeString(),
        ]))->assertRedirect(route('registration.pending'));

        $student = User::where('university_id', 'CB24011')->firstOrFail();
        $this->assertSame(User::ROLE_STUDENT, $student->role);
        $this->assertSame(User::STATUS_PENDING, $student->account_status);
        $this->assertNull($student->verified_by);
        $this->assertNull($student->verified_at);
    }

    public function test_the_email_and_university_id_are_normalised(): void
    {
        $this->post('/register', $this->validPayload([
            'university_id' => ' cb24011 ',
            'email' => ' Aisyah@ADAB.umpsa.edu.my ',
        ]));

        $this->assertDatabaseHas(User::class, [
            'university_id' => 'CB24011',
            'email' => 'aisyah@adab.umpsa.edu.my',
        ]);
    }

    public function test_an_existing_email_or_university_id_is_rejected(): void
    {
        User::factory()->create(['email' => 'aisyah@adab.umpsa.edu.my', 'university_id' => 'CB24011']);

        $this->from('/register')
            ->post('/register', $this->validPayload())
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'university_id']);

        $this->assertSame(1, User::count());
    }

    public function test_a_deleted_account_still_reserves_its_email_and_university_id(): void
    {
        User::factory()->create(['email' => 'aisyah@adab.umpsa.edu.my', 'university_id' => 'CB24011'])->delete();

        $this->post('/register', $this->validPayload())
            ->assertSessionHasErrors(['email', 'university_id']);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->from('/register')
            ->post('/register', [])
            ->assertSessionHasErrors(['full_name', 'university_id', 'email', 'password']);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->post('/register', $this->validPayload([
            'university_id' => 'CB 24/011',
            'email' => 'not-an-email',
            'phone_number' => 'call me',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))->assertSessionHasErrors(['university_id', 'email', 'phone_number', 'password']);

        $this->assertSame(0, User::count());
    }

    public function test_fields_sent_as_arrays_are_rejected_as_invalid_instead_of_failing(): void
    {
        $this->from('/register')
            ->post('/register', $this->validPayload(['full_name' => ['x'], 'university_id' => ['CB24011'], 'email' => ['a@b.my']]))
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['full_name', 'university_id', 'email']);

        $this->assertSame(0, User::count());
    }

    public function test_a_password_longer_than_bcrypts_72_bytes_is_rejected_even_when_it_has_fewer_characters(): void
    {
        $password = str_repeat('é', 40); // 40 characters, 80 bytes

        $this->post('/register', $this->validPayload(['password' => $password, 'password_confirmation' => $password]))
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_passwords_are_never_flashed_back_to_the_form(): void
    {
        $this->from('/register')
            ->post('/register', $this->validPayload(['email' => 'not-an-email']))
            ->assertSessionHasInput('full_name')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }

    public function test_the_pending_page_without_a_recent_registration_shows_no_account_details(): void
    {
        $this->get('/register/pending')
            ->assertOk()
            ->assertSee('awaiting approval')
            ->assertDontSee('University ID');
    }
}
