<?php

namespace Tests\\Feature\\Module4;

use App\\Models\\Penalty;
use App\\Models\\PenaltyRule;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class PenaltyActionsTest extends TestCase
{
    // RefreshDatabase is protected by Tests\\TestCase and can only target myfklab_testing.
    use RefreshDatabase;

    private function createRule(): PenaltyRule
    {
        return PenaltyRule::query()->create([
            'violation_type' => 'late_return',
            'description' => 'Test rule for penalty action coverage.',
            'default_penalty_points' => 10,
            'default_fine_amount' => '15.00',
            'suspension_days' => 5,
        ]);
    }

    private function createPenalty(User $student, PenaltyRule $rule): Penalty
    {
        return Penalty::query()->create([
            'user_id' => $student->user_id,
            'rule_id' => $rule->rule_id,
            'points_assigned' => 5,
            'fine_amount' => '10.00',
            'penalty_status' => 'active',
            'qr_code' => 'PEN-ACTION-TEST',
            'payment_due_date' => today()->addDays(7)->toDateString(),
        ]);
    }

    public function test_admin_can_clear_a_penalty_and_record_its_resolution(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create();
        $rule = $this->createRule();
        $penalty = $this->createPenalty($student, $rule);

        $this->actingAs($admin)
            ->from(route('m4.penalties.show', $penalty))
            ->post(route('m4.admin.penalties.clear', $penalty))
            ->assertRedirect(route('m4.penalties.show', $penalty))
            ->assertSessionHas('status', 'Penalty marked as cleared.');

        $penalty->refresh();

        $this->assertSame('cleared', $penalty->penalty_status);
        $this->assertSame($admin->user_id, $penalty->resolved_by);
        $this->assertNotNull($penalty->resolved_at);
    }

    public function test_admin_can_waive_a_penalty_and_record_its_resolution(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create();
        $rule = $this->createRule();
        $penalty = $this->createPenalty($student, $rule);

        $this->actingAs($admin)
            ->from(route('m4.penalties.show', $penalty))
            ->post(route('m4.admin.penalties.waive', $penalty))
            ->assertRedirect(route('m4.penalties.show', $penalty))
            ->assertSessionHas('status', 'Penalty marked as waived.');

        $penalty->refresh();

        $this->assertSame('waived', $penalty->penalty_status);
        $this->assertSame($admin->user_id, $penalty->resolved_by);
        $this->assertNotNull($penalty->resolved_at);
    }

    public function test_admin_can_update_an_existing_penalty_rule_without_changing_its_id(): void
    {
        $admin = User::factory()->administrator()->create();
        $rule = $this->createRule();

        $this->actingAs($admin)
            ->from(route('m4.admin.rules.index'))
            ->put(route('m4.admin.rules.update', $rule), [
                'violation_type' => 'damaged_equipment',
                'description' => 'Updated test rule description.',
                'default_penalty_points' => 20,
                'default_fine_amount' => '25.50',
                'suspension_days' => 10,
            ])
            ->assertRedirect(route('m4.admin.rules.index'))
            ->assertSessionHas('status', 'Penalty rule updated.')
            ->assertSessionHasNoErrors();

        $rule->refresh();

        $this->assertSame('damaged_equipment', $rule->violation_type);
        $this->assertSame('Updated test rule description.', $rule->description);
        $this->assertSame(20, $rule->default_penalty_points);
        $this->assertSame('25.50', $rule->default_fine_amount);
        $this->assertSame(10, $rule->suspension_days);
        $this->assertDatabaseHas('PenaltyRules', [
            'rule_id' => $rule->rule_id,
            'violation_type' => 'damaged_equipment',
            'default_penalty_points' => 20,
            'default_fine_amount' => '25.50',
            'suspension_days' => 10,
        ]);
    }
}
