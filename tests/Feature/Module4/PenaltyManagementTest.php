<?php

namespace Tests\Feature\Module4;

use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\User;
use App\Support\Workspace\Attention;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenaltyManagementTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function rule(array $overrides = []): PenaltyRule
    {
        return PenaltyRule::query()->create(array_merge([
            'violation_type' => 'late_return',
            'description' => 'Equipment was returned after its due date.',
            'default_penalty_points' => 12,
            'default_fine_amount' => '15.00',
            'suspension_days' => 7,
        ], $overrides));
    }

    private function penalty(User $student, PenaltyRule $rule, array $overrides = []): Penalty
    {
        $this->sequence++;

        return Penalty::query()->create(array_merge([
            'user_id' => $student->user_id,
            'rule_id' => $rule->rule_id,
            'points_assigned' => 5,
            'fine_amount' => '10.00',
            'penalty_status' => 'active',
            'qr_code' => 'PEN-TEST-'.str_pad((string) $this->sequence, 4, '0', STR_PAD_LEFT),
            'payment_due_date' => today()->addDays(7)->toDateString(),
        ], $overrides));
    }

    public function test_penalty_pages_are_restricted_to_the_approved_roles(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create();

        $this->actingAs($staff)->get(route('m4.penalties.index'))->assertOk();
        $this->actingAs($admin)->get(route('m4.penalties.index'))->assertOk();
        $this->actingAs($student)->get(route('m4.penalties.index'))->assertForbidden();

        $this->actingAs($staff)->get(route('m4.admin.rules.index'))->assertOk();
        $this->actingAs($admin)->get(route('m4.admin.rules.index'))->assertOk();
        $this->actingAs($student)->get(route('m4.admin.rules.index'))->assertForbidden();
    }

    public function test_staff_can_issue_a_penalty_using_the_selected_rules_defaults(): void
    {
        $staff = User::factory()->staff()->create();
        $student = User::factory()->create(['full_name' => 'Danial Haikal bin Rosli']);
        $rule = $this->rule();

        $this->actingAs($staff)
            ->get(route('m4.penalties.create'))
            ->assertOk()
            ->assertSee('Danial Haikal bin Rosli');

        $this->post(route('m4.penalties.store'), [
            'user_id' => $student->user_id,
            'rule_id' => $rule->rule_id,
        ])->assertRedirect(route('m4.penalties.index'))
            ->assertSessionHasNoErrors();

        $penalty = Penalty::query()->firstOrFail();

        $this->assertSame($student->user_id, $penalty->user_id);
        $this->assertSame($rule->rule_id, $penalty->rule_id);
        $this->assertSame(12, $penalty->points_assigned);
        $this->assertSame('15.00', $penalty->fine_amount);
        $this->assertSame('active', $penalty->penalty_status);
        $this->assertSame($staff->user_id, $penalty->issued_by);
        $this->assertSame(today()->addDays(7)->toDateString(), $penalty->restriction_until?->toDateString());
        $this->assertSame(today()->addDays(14)->toDateString(), $penalty->payment_due_date?->toDateString());
        $this->assertNotEmpty($penalty->qr_code);
    }

    public function test_only_a_student_account_can_receive_a_penalty(): void
    {
        $admin = User::factory()->administrator()->create();
        $staffTarget = User::factory()->staff()->create();
        $rule = $this->rule();

        $this->actingAs($admin)
            ->post(route('m4.penalties.store'), [
                'user_id' => $staffTarget->user_id,
                'rule_id' => $rule->rule_id,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, Penalty::query()->count());
    }

    public function test_penalty_search_uses_full_name_and_keeps_soft_deleted_students_visible(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create(['full_name' => 'Archived Student Example']);
        $rule = $this->rule();
        $penalty = $this->penalty($student, $rule, ['qr_code' => 'PEN-ARCHIVED-001']);

        $student->delete();

        $this->actingAs($admin)
            ->get(route('m4.penalties.index', ['q' => 'Archived Student']))
            ->assertOk()
            ->assertSee('Archived Student Example')
            ->assertSee('PEN-ARCHIVED-001');

        $this->get(route('m4.penalties.show', $penalty))
            ->assertOk()
            ->assertSee('Archived Student Example');
    }

    public function test_students_can_only_view_their_own_penalties(): void
    {
        $student = User::factory()->create();
        $anotherStudent = User::factory()->create();
        $rule = $this->rule();

        $ownPenalty = $this->penalty($student, $rule, ['qr_code' => 'PEN-OWN-001']);
        $otherPenalty = $this->penalty($anotherStudent, $rule, ['qr_code' => 'PEN-OTHER-001']);

        $this->actingAs($student)
            ->get(route('m4.student.penalties.index'))
            ->assertOk()
            ->assertSee('PEN-OWN-001')
            ->assertDontSee('PEN-OTHER-001');

        $this->get(route('m4.student.penalties.show', $ownPenalty))->assertOk();
        $this->get(route('m4.student.penalties.show', $otherPenalty))->assertForbidden();
    }

    public function test_dashboard_sections_and_attention_alerts_use_real_penalty_records(): void
    {
        $admin = User::factory()->administrator()->create();
        $staff = User::factory()->staff()->create();
        $student = User::factory()->create();
        $rule = $this->rule();

        $this->penalty($student, $rule, [
            'points_assigned' => 10,
            'fine_amount' => '20.00',
            'payment_due_date' => today()->subDay()->toDateString(),
            'issued_by' => $staff->user_id,
        ]);
        $this->penalty($student, $rule, [
            'points_assigned' => 2,
            'fine_amount' => '5.00',
            'payment_due_date' => today()->addDay()->toDateString(),
            'issued_by' => $staff->user_id,
        ]);
        $this->penalty($student, $rule, [
            'points_assigned' => 4,
            'fine_amount' => '10.00',
            'penalty_status' => 'cleared',
            'payment_due_date' => today()->subDay()->toDateString(),
            'issued_by' => $staff->user_id,
        ]);

        $adminResponse = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $adminData = $adminResponse->viewData('sections')[0]['data'];

        $this->assertSame(2, $adminData['activeCount']);
        $this->assertSame(1, $adminData['clearedCount']);
        $this->assertSame(0, $adminData['waivedCount']);
        $this->assertSame(1, $adminData['rulesCount']);
        $this->assertEquals(35.00, $adminData['totalFineAll']);

        $staffResponse = $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
        $staffData = $staffResponse->viewData('sections')[0]['data'];

        $this->assertSame(2, $staffData['activeCount']);
        $this->assertSame(1, $staffData['overdueCount']);
        $this->assertSame(3, $staffData['issuedByMeCount']);
        $this->assertEquals(25.00, $staffData['totalFineActive']);

        $studentResponse = $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
        $studentData = $studentResponse->viewData('sections')[0]['data'];

        $this->assertSame(2, $studentData['activeCount']);
        $this->assertSame(12, $studentData['totalPoints']);
        $this->assertEquals(25.00, $studentData['outstandingFine']);
        $this->assertSame(1, $studentData['resolvedCount']);

        $staffAlerts = app(Attention::class)->for($staff);
        $this->assertCount(1, $staffAlerts);
        $this->assertStringContainsString('1 active penalty', $staffAlerts[0]['title']);
        $this->assertSame(route('m4.penalties.index', ['status' => 'active']), $staffAlerts[0]['url']);

        $studentAlerts = app(Attention::class)->for($student);
        $this->assertCount(1, $studentAlerts);
        $this->assertStringContainsString('2 active penalties', $studentAlerts[0]['title']);
        $this->assertSame(route('m4.student.penalties.index', ['status' => 'active']), $studentAlerts[0]['url']);
    }

    public function test_penalty_rule_validation_matches_the_frozen_schema(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->post(route('m4.admin.rules.store'), [
                'violation_type' => str_repeat('x', 51),
                'default_penalty_points' => 5,
                'default_fine_amount' => '10.00',
                'suspension_days' => 3,
            ])
            ->assertSessionHasErrors('violation_type');

        $this->rule(['violation_type' => 'no_show']);

        $this->post(route('m4.admin.rules.store'), [
            'violation_type' => 'no_show',
            'default_penalty_points' => 5,
            'default_fine_amount' => '0.00',
            'suspension_days' => 3,
        ])->assertSessionHasErrors('violation_type');
    }
}
