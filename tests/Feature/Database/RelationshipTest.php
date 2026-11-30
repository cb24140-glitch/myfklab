<?php

namespace Tests\Feature\Database;

use App\Models\BorrowingRequest;
use App\Models\BorrowingVerification;
use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\LabSpace;
use App\Models\LabVenue;
use App\Models\Penalty;
use App\Models\PenaltyRule;
use App\Models\SlotBooking;
use App\Models\User;
use Database\Seeders\Module1\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Exercises every ERD relationship through Eloquent on the seeded demo data,
 * plus the model settings that adapt Laravel to the approved schema.
 */
class RelationshipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();      // inside the per-test transaction, rolled back afterwards
    }

    private function user(string $universityId): User
    {
        return User::where('university_id', $universityId)->firstOrFail();
    }

    public function test_seeders_create_demo_rows_in_every_table(): void
    {
        foreach ([User::class => 7, LabVenue::class => 3, LabSpace::class => 9, Equipment::class => 4,
            BorrowingVerification::class => 2, SlotBooking::class => 2, BorrowingRequest::class => 2,
            EquipmentReturn::class => 1, PenaltyRule::class => 4, Penalty::class => 2] as $model => $count) {
            $this->assertSame($count, $model::count(), $model);
        }
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed();
        $this->assertSame(7, User::count());
        $this->assertSame(2, Penalty::count());
    }

    public function test_demo_passwords_are_hashed(): void
    {
        $admin = $this->user('ADM0001');
        $this->assertNotSame(UserSeeder::DEMO_PASSWORD, $admin->password);
        $this->assertTrue(Hash::check(UserSeeder::DEMO_PASSWORD, $admin->password));
        $this->assertArrayNotHasKey('password', $admin->toArray());
    }

    public function test_user_relationships(): void
    {
        $admin = $this->user('ADM0001');
        $staff = $this->user('STF0001');
        $staff2 = $this->user('STF0002');
        $student = $this->user('CB24001');

        $this->assertTrue($staff->verifier->is($admin));                      // User.verified_by
        $this->assertTrue($admin->verifiedUsers->contains($staff));
        $this->assertCount(1, $student->borrowingVerifications);              // Submits
        $this->assertCount(1, $staff->reviewedVerifications);                 // reviewed_by
        $this->assertCount(4, $staff->registeredEquipment);                   // Registers
        $this->assertCount(2, $student->slotBookings);                        // Makes
        $this->assertCount(2, $student->borrowingRequests);                   // Requests
        $this->assertCount(1, $staff->issuedBorrowingRequests);               // issued_by
        $this->assertCount(1, $staff2->processedReturns);                     // Processes (returned_to)
        $this->assertCount(2, $student->penalties);                           // Receives
        $this->assertCount(2, $staff2->issuedPenalties);                      // issued_by
        $this->assertCount(1, $admin->resolvedPenalties);                     // resolved_by
    }

    public function test_module1_relationships(): void
    {
        $verification = BorrowingVerification::where('verification_status', 'Approved')->firstOrFail();
        $this->assertSame('CB24001', $verification->student->university_id);
        $this->assertSame('STF0001', $verification->reviewer->university_id);

        $equipment = Equipment::where('equipment_QrCode', 'EQ-0001')->firstOrFail();
        $this->assertSame('IoT Project Lab', $equipment->venue->venue_name);  // Houses
        $this->assertSame('STF0001', $equipment->registrar->university_id);
        $this->assertCount(1, $equipment->borrowingRequests);                 // Equipment Has BorrowingRequest
    }

    public function test_module2_relationships(): void
    {
        $venue = LabVenue::where('venue_name', 'Networking Lab')->firstOrFail();
        $this->assertCount(3, $venue->spaces);                                // Contains
        $this->assertCount(1, $venue->equipment);                             // Houses

        $space = $venue->spaces->firstWhere('space_number', 'WS-01');
        $this->assertTrue($space->venue->is($venue));
        $this->assertCount(2, $space->slotBookings);                          // LabSpace Has SlotBooking

        $booking = SlotBooking::where('qr_code', 'BKG-DEMO-0002')->firstOrFail();
        $this->assertSame('CB24001', $booking->user->university_id);
        $this->assertTrue($booking->space->is($space));
        $this->assertCount(1, $booking->penalties);                           // SlotBooking Relates to Penalties
    }

    public function test_module3_relationships(): void
    {
        $request = BorrowingRequest::where('qr_code', 'BRW-DEMO-0001')->firstOrFail();
        $this->assertSame('CB24001', $request->borrower->university_id);
        $this->assertSame('STF0001', $request->issuer->university_id);
        $this->assertSame('EQ-0001', $request->equipment->equipment_QrCode);
        $this->assertNotNull($request->equipmentReturn);                       // Has (zero or one)
        $this->assertCount(1, $request->penalties);                           // Relates to

        $return = $request->equipmentReturn;
        $this->assertTrue($return->borrowingRequest->is($request));
        $this->assertSame('STF0002', $return->processedBy->university_id);
        $this->assertTrue($return->violation_flagged);

        $pending = BorrowingRequest::where('qr_code', 'BRW-DEMO-0002')->firstOrFail();
        $this->assertNull($pending->equipmentReturn);
        $this->assertNull($pending->issuer);
        $this->assertSame('Pending', $pending->request_status);
    }

    public function test_module4_relationships(): void
    {
        $rule = PenaltyRule::where('violation_type', 'late_return')->firstOrFail();
        $this->assertCount(1, $rule->penalties);                              // Defines

        $penalty = $rule->penalties->first();
        $this->assertTrue($penalty->rule->is($rule));
        $this->assertSame('CB24001', $penalty->user->university_id);
        $this->assertNotNull($penalty->borrowingRequest);
        $this->assertNull($penalty->slotBooking);
        $this->assertSame('STF0002', $penalty->issuer->university_id);
        $this->assertNull($penalty->resolver);
        $this->assertNotNull($penalty->issued_at);                            // DB default CURRENT_TIMESTAMP

        $waived = Penalty::where('penalty_status', 'waived')->firstOrFail();
        $this->assertSame('ADM0001', $waived->resolver->university_id);
        $this->assertNotNull($waived->slotBooking);
    }

    public function test_soft_deletes_use_deleted_at(): void
    {
        $equipment = Equipment::where('equipment_QrCode', 'EQ-0004')->firstOrFail();
        $equipment->delete();
        $this->assertSame(3, Equipment::count());
        $this->assertNotNull(Equipment::withTrashed()->find($equipment->equipment_id)->deleted_at);

        $student = $this->user('CB24004');
        $student->delete();
        $this->assertNull(User::find($student->user_id));
        $this->assertNotNull(User::withTrashed()->find($student->user_id));
    }

    public function test_user_timestamps_are_filled_and_remember_me_is_disabled(): void
    {
        $user = User::factory()->create();
        $this->assertNotNull($user->created_at);
        $this->assertSame('', $user->getRememberTokenName());
        $user->setRememberToken('ignored');                                   // must not touch a missing column
        $user->save();
        $this->assertTrue($user->fresh()->exists);
    }

    public function test_foreign_keys_are_enforced(): void
    {
        $this->expectException(QueryException::class);
        LabSpace::create(['space_number' => 'X-1', 'space_type' => 'Workstation', 'venue_id' => 999999]);
    }

    public function test_equipment_return_request_id_is_unique(): void
    {
        $request = BorrowingRequest::where('qr_code', 'BRW-DEMO-0001')->firstOrFail();
        $this->expectException(QueryException::class);
        EquipmentReturn::create([
            'returned_at' => now(), 'equipment_condition' => 'Good',
            'request_id' => $request->request_id, 'returned_to' => $this->user('STF0001')->user_id,
        ]);
    }
}
