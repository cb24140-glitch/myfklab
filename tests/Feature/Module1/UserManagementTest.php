<?php

namespace Tests\Feature\Module1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->administrator()->create();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'full_name' => 'Hajar Sulaiman',
            'university_id' => 'stf0042',
            'email' => 'Hajar.Staff@UMPSA.edu.my',
            'role' => User::ROLE_LAB_TECHNICAL_STAFF,
            'phone_number' => '012-3456789',
            'password' => 'bench-lab-2026',
            'password_confirmation' => 'bench-lab-2026',
            ...$overrides,
        ];
    }

    public function test_only_system_administrators_can_open_user_management(): void
    {
        $this->actingAs($this->admin())->get(route('m1.users.index'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('m1.users.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('m1.users.index'))->assertForbidden();
    }

    public function test_users_can_be_searched_and_filtered(): void
    {
        User::factory()->create(['full_name' => 'Nur Aisyah Kamal', 'university_id' => 'CB24011']);
        User::factory()->pending()->create(['full_name' => 'Lim Wei Jie']);

        $this->actingAs($this->admin())
            ->get(route('m1.users.index', ['q' => 'CB24011']))
            ->assertSee('Nur Aisyah Kamal')
            ->assertDontSee('Lim Wei Jie');

        $this->get(route('m1.users.index', ['status' => User::STATUS_PENDING]))
            ->assertSee('Lim Wei Jie')
            ->assertDontSee('Nur Aisyah Kamal');
    }

    public function test_an_administrator_creates_an_approved_account_with_the_decision_recorded(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('m1.users.store'), $this->payload())->assertRedirect();

        $user = User::where('university_id', 'STF0042')->firstOrFail();
        $this->assertSame('hajar.staff@umpsa.edu.my', $user->email);
        $this->assertSame(User::ROLE_LAB_TECHNICAL_STAFF, $user->role);
        $this->assertSame(User::STATUS_APPROVED, $user->account_status);
        $this->assertSame($admin->user_id, $user->verified_by);
        $this->assertNotNull($user->verified_at);
        $this->assertTrue(Hash::check('bench-lab-2026', $user->password));
    }

    public function test_duplicate_identity_and_unknown_roles_are_rejected(): void
    {
        User::factory()->create(['university_id' => 'STF0042']);

        $this->actingAs($this->admin())
            ->post(route('m1.users.store'), $this->payload(['role' => 'Lab Administrator']))
            ->assertSessionHasErrors(['university_id', 'role']);
    }

    public function test_an_administrator_updates_details_without_changing_the_password_when_left_blank(): void
    {
        $user = User::factory()->create(['password' => 'original-pass']);

        $this->actingAs($this->admin())
            ->put(route('m1.users.update', $user), $this->payload([
                'university_id' => $user->university_id,
                'email' => $user->email,
                'role' => User::ROLE_STUDENT,
                'study_level' => 'Year 3',
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertRedirect(route('m1.users.show', $user));

        $user->refresh();
        $this->assertSame('Year 3', $user->study_level);
        $this->assertTrue(Hash::check('original-pass', $user->password));
    }

    public function test_pending_accounts_are_approved_or_rejected_with_the_decider_recorded(): void
    {
        $admin = $this->admin();
        $first = User::factory()->pending()->create();
        $second = User::factory()->pending()->create();

        $this->actingAs($admin)->post(route('m1.users.approve', $first))->assertRedirect();
        $this->post(route('m1.users.reject', $second))->assertRedirect();

        $this->assertSame(User::STATUS_APPROVED, $first->fresh()->account_status);
        $this->assertSame(User::STATUS_REJECTED, $second->fresh()->account_status);
        $this->assertSame($admin->user_id, $second->fresh()->verified_by);
    }

    public function test_administrators_cannot_lock_themselves_or_the_system_out(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('m1.users.reject', $admin))->assertSessionHasErrors('account');
        $this->delete(route('m1.users.destroy', $admin))->assertSessionHasErrors('account');
        $this->put(route('m1.users.update', $admin), $this->payload([
            'university_id' => $admin->university_id, 'email' => $admin->email, 'role' => User::ROLE_STUDENT, 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors('role');

        $this->assertSame(User::STATUS_APPROVED, $admin->fresh()->account_status);
        $this->assertSame(User::ROLE_SYSTEM_ADMINISTRATOR, $admin->fresh()->role);
    }

    public function test_another_administrator_can_be_rejected_while_an_approved_one_remains(): void
    {
        $actingAdmin = $this->admin();

        // The acting admin stays approved, so rejecting the other one keeps an approved administrator.
        $other = $this->admin();
        $this->actingAs($actingAdmin)->post(route('m1.users.reject', $other))->assertSessionDoesntHaveErrors();
        $this->assertSame(User::STATUS_REJECTED, $other->fresh()->account_status);
    }

    public function test_an_administrator_who_changes_their_own_password_here_stays_signed_in(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('m1.users.index'))->assertOk();

        $this->put(route('m1.users.update', $admin), $this->payload([
            'university_id' => $admin->university_id, 'email' => $admin->email, 'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
            'password' => 'new-admin-pass', 'password_confirmation' => 'new-admin-pass',
        ]))->assertRedirect(route('m1.users.show', $admin));

        // AuthenticateSession stores the signed-in user's hash after the response; it must be the new one,
        // or the next request (which reloads the account) would see a mismatch and sign the admin out.
        $this->assertTrue(Hash::check('new-admin-pass', auth()->user()->getAuthPassword()));
        $this->get(route('m1.users.index'))->assertOk();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_password_change_ends_the_accounts_other_sessions(): void
    {
        $student = User::factory()->create();

        // A session that recorded the old password hash, as an earlier browser would have.
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $student->forceFill(['password' => 'reset-by-admin'])->save();

        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deleting_a_user_is_a_soft_delete_that_keeps_the_row(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())->delete(route('m1.users.destroy', $user))->assertRedirect(route('m1.users.index'));

        $this->assertSoftDeleted($user);
    }

    public function test_a_rejected_account_is_signed_out_on_its_next_request(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student);

        $student->forceFill(['account_status' => User::STATUS_REJECTED])->save();

        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
