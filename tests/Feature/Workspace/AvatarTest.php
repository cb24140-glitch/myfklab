<?php

namespace Tests\Feature\Workspace;

use App\Models\BorrowingVerification;
use App\Models\Equipment;
use App\Models\LabVenue;
use App\Models\User;
use App\Services\Module1\ProfilePhotos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Profile photos in the shared account menu and the role dashboards, with initials as the fallback. */
class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private const PHOTO = 'profile-images/0/random-name.png';

    private function photoUrl(User $user): string
    {
        return e(route('m1.users.photo', $user->user_id));
    }

    public function test_the_account_menu_shows_the_photo_through_the_protected_route_or_initials(): void
    {
        foreach ([User::factory()->create(), User::factory()->staff()->create(), User::factory()->administrator()->create()] as $user) {
            $user->forceFill(['profile_image' => self::PHOTO])->save();

            $this->actingAs($user)->get(route('m1.profile.show'))
                ->assertOk()
                ->assertSee('class="avatar avatar-has-photo"', false)
                ->assertSee($this->photoUrl($user), false)
                ->assertDontSee(self::PHOTO);
        }

        $withoutPhoto = User::factory()->create(['full_name' => 'Nur Aisyah Binti Kamal']);
        $this->actingAs($withoutPhoto)->get(route('m1.profile.show'))
            ->assertSee('<span class="avatar-initials">NA</span>', false)
            ->assertDontSee('avatar-has-photo')
            ->assertDontSee($this->photoUrl($withoutPhoto), false);
    }

    public function test_the_admin_dashboard_shows_photos_of_pending_and_decided_accounts(): void
    {
        $admin = User::factory()->administrator()->create();
        $pending = User::factory()->pending()->create(['profile_image' => self::PHOTO]);
        $pendingWithoutPhoto = User::factory()->pending()->create();
        $decided = User::factory()->create(['profile_image' => self::PHOTO, 'verified_by' => $admin->user_id, 'verified_at' => now()]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($this->photoUrl($pending), false)
            ->assertSee($this->photoUrl($decided), false)
            ->assertDontSee($this->photoUrl($pendingWithoutPhoto), false)
            ->assertSee($pendingWithoutPhoto->full_name)
            ->assertDontSee(self::PHOTO);
    }

    public function test_the_staff_dashboard_shows_photos_without_extra_queries_per_row(): void
    {
        $staff = User::factory()->staff()->create();
        $lab = LabVenue::create(['venue_name' => 'IoT Project Lab', 'venue_type' => 'Laboratory', 'venue_location' => 'Block A', 'venue_capacity' => 30, 'venue_status' => 'Open']);

        $addRows = function (int $count) use ($lab): void {
            foreach (range(1, $count) as $i) {
                $student = User::factory()->create(['profile_image' => self::PHOTO]);
                BorrowingVerification::create(['user_id' => $student->user_id, 'student_id_document' => 'a', 'course_enrollment_document' => 'b', 'verification_status' => 'Pending', 'submitted_at' => now()->subHours($i)]);

                $registrar = User::factory()->staff()->create(['profile_image' => self::PHOTO]);
                Equipment::create([
                    'equipment_name' => 'Raspberry Pi 4', 'equipment_specifications' => '4 GB', 'equipment_owner' => 'Faculty of Computing',
                    'venue_id' => $lab->venue_id, 'equipment_availability_status' => 'Available', 'equipment_QrCode' => 'EQ-'.fake()->unique()->bothify('????-####'), 'registered_by' => $registrar->user_id,
                ]);
            }
        };

        $queries = function () use ($staff): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $addRows(1);
        $withOneRow = $queries();
        $addRows(4);
        $response = $this->actingAs($staff)->get(route('staff.dashboard'));
        $this->assertSame($withOneRow, $queries(), 'The number of queries does not grow with the number of people shown.');

        $student = BorrowingVerification::first()->student;
        $registrar = Equipment::latest('equipment_id')->first()->registrar;
        $response->assertSee($this->photoUrl($student), false)->assertSee($this->photoUrl($registrar), false)->assertDontSee(self::PHOTO);
    }

    public function test_a_deleted_registrar_keeps_their_name_but_no_photo(): void
    {
        $registrar = User::factory()->staff()->create(['full_name' => 'Former Staff Member', 'profile_image' => self::PHOTO]);
        $lab = LabVenue::create(['venue_name' => 'IoT Project Lab', 'venue_type' => 'Laboratory', 'venue_location' => 'Block A', 'venue_capacity' => 30, 'venue_status' => 'Open']);
        Equipment::create([
            'equipment_name' => 'Raspberry Pi 4', 'equipment_specifications' => '4 GB', 'equipment_owner' => 'Faculty of Computing',
            'venue_id' => $lab->venue_id, 'equipment_availability_status' => 'Available', 'equipment_QrCode' => 'EQ-BBBB-0001', 'registered_by' => $registrar->user_id,
        ]);
        $registrar->delete();

        $this->actingAs(User::factory()->staff()->create())->get(route('staff.dashboard'))
            ->assertSee('Former Staff Member')
            ->assertSee('<span class="avatar-initials">FS</span>', false)
            ->assertDontSee($this->photoUrl($registrar), false);
    }

    public function test_the_student_dashboard_shows_the_students_own_photo(): void
    {
        $student = User::factory()->create(['profile_image' => self::PHOTO]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee($this->photoUrl($student), false)
            ->assertSee($student->email);
    }

    public function test_photo_urls_are_only_given_to_people_allowed_to_see_the_photo(): void
    {
        $owner = User::factory()->create(['profile_image' => self::PHOTO]);

        $this->assertNotNull(ProfilePhotos::url($owner, $owner));
        $this->assertNotNull(ProfilePhotos::url($owner, User::factory()->staff()->create()));
        $this->assertNotNull(ProfilePhotos::url($owner, User::factory()->administrator()->create()));
        $this->assertNull(ProfilePhotos::url($owner, User::factory()->create()), 'Another student sees initials.');
        $this->assertNull(ProfilePhotos::url($owner, null));
        $this->assertNull(ProfilePhotos::url(User::factory()->create(), $owner), 'No photo, no URL.');

        // The photo route itself still refuses other students.
        $this->actingAs(User::factory()->create())->get(route('m1.users.photo', $owner))->assertForbidden();
    }
}
