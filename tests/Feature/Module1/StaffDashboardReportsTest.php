<?php

namespace Tests\Feature\Module1;

use App\Models\BorrowingVerification;
use App\Models\Equipment;
use App\Models\LabVenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffDashboardReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_staff_dashboard_reports_equipment_by_lab_registrations_and_verifications(): void
    {
        $staff = User::factory()->staff()->create(['full_name' => 'Faizal Hamdan']);
        $lab = LabVenue::create(['venue_name' => 'Networking Lab', 'venue_type' => 'Laboratory', 'venue_location' => 'Block B', 'venue_capacity' => 25, 'venue_status' => 'Open']);

        foreach (['EQ-AAAA-0001', 'EQ-AAAA-0002', 'EQ-AAAA-0003'] as $code) {
            Equipment::create([
                'equipment_name' => 'Cisco Switch', 'equipment_specifications' => '24-port', 'equipment_owner' => 'Faculty of Computing',
                'venue_id' => $lab->venue_id, 'equipment_availability_status' => 'Available', 'equipment_QrCode' => $code, 'registered_by' => $staff->user_id,
            ]);
        }
        Equipment::where('equipment_QrCode', 'EQ-AAAA-0003')->first()->delete();

        $student = User::factory()->create();
        BorrowingVerification::create(['user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()->subDays(5)]);

        $response = $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();

        $labs = $response->viewData('labs');
        $this->assertSame('Networking Lab', $labs->first()->venue_name);
        $this->assertSame(2, (int) $labs->first()->total, 'Removed equipment is not counted.');
        $this->assertSame(2, (int) $response->viewData('registrations')->first()->total);
        $this->assertSame(1, (int) $response->viewData('verificationSummary')['Pending']);
        $this->assertSame(1, $response->viewData('waitingOverThreeDays'));
        $response->assertSee('Registrations by staff member')->assertSee('Faizal Hamdan');
    }

    public function test_latest_registrations_keep_the_name_of_a_deleted_registrar(): void
    {
        $registrar = User::factory()->staff()->create(['full_name' => 'Former Staff Member']);
        $lab = LabVenue::create(['venue_name' => 'IoT Project Lab', 'venue_type' => 'Laboratory', 'venue_location' => 'Block A', 'venue_capacity' => 30, 'venue_status' => 'Open']);
        Equipment::create([
            'equipment_name' => 'Raspberry Pi 4', 'equipment_specifications' => '4 GB', 'equipment_owner' => 'Faculty of Computing',
            'venue_id' => $lab->venue_id, 'equipment_availability_status' => 'Available', 'equipment_QrCode' => 'EQ-BBBB-0001', 'registered_by' => $registrar->user_id,
        ]);
        $registrar->delete();

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('staff.dashboard'))
            ->assertSee('Former Staff Member');
    }

    public function test_notifications_link_staff_to_the_review_queue(): void
    {
        $student = User::factory()->create();
        BorrowingVerification::create(['user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()]);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('staff.dashboard'))
            ->assertSee('1 verification is waiting for review')
            ->assertSee(route('m1.verifications.index'), false);
    }
}
