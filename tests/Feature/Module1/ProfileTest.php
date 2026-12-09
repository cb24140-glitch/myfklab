<?php

namespace Tests\Feature\Module1;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /** A real 1×1 PNG, because the test machine has no GD extension for generated images. */
    private function png(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

        return new UploadedFile($path, 'photo.png', 'image/png', null, true);
    }

    public function test_every_role_can_open_their_profile(): void
    {
        foreach ([User::factory()->create(), User::factory()->staff()->create(), User::factory()->administrator()->create()] as $user) {
            $this->actingAs($user)->get(route('m1.profile.show'))->assertOk()->assertSee($user->university_id);
        }
    }

    public function test_personal_details_are_updated_but_identity_fields_are_ignored(): void
    {
        $student = User::factory()->create(['full_name' => 'Original Name']);

        $this->actingAs($student)->patch(route('m1.profile.update'), [
            'phone_number' => '013-9876543',
            'emergency_contact_name' => 'Rosli Ahmad',
            'emergency_contact_phone' => '019-1112233',
            'full_name' => 'Changed Name',
            'role' => User::ROLE_SYSTEM_ADMINISTRATOR,
            'account_status' => User::STATUS_APPROVED,
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('013-9876543', $student->phone_number);
        $this->assertSame('Rosli Ahmad', $student->emergency_contact_name);
        $this->assertSame('Original Name', $student->full_name);
        $this->assertSame(User::ROLE_STUDENT, $student->role);
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'current-pass']);

        $this->actingAs($user)->put(route('m1.profile.password'), [
            'current_password' => 'wrong-pass', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->put(route('m1.profile.password'), [
            'current_password' => 'current-pass', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_profile_photos_are_stored_privately_and_shown_only_to_permitted_people(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('m1.profile.photo.update'), ['photo' => $this->png()])->assertSessionHasNoErrors();

        $path = $student->fresh()->profile_image;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);

        $this->get(route('m1.users.photo', $student))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('m1.users.photo', $student))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('m1.users.photo', $student))->assertForbidden();

        $this->actingAs($student)->delete(route('m1.profile.photo.destroy'))->assertRedirect();
        $this->assertNull($student->fresh()->profile_image);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_the_profile_shows_academic_information_only_to_students(): void
    {
        $student = User::factory()->create(['academic_program' => 'Bachelor of Computer Science', 'study_level' => 'Year 2']);

        $this->actingAs($student)->get(route('m1.profile.show'))
            ->assertOk()
            ->assertSee('Academic information')
            ->assertSee('Borrowing verification')
            ->assertSee('Bachelor of Computer Science')
            ->assertSee('Edit profile')
            ->assertSee('Password &amp; security', false)
            ->assertDontSee('Member since');

        foreach ([User::factory()->staff()->create(), User::factory()->administrator()->create()] as $user) {
            $this->actingAs($user)->get(route('m1.profile.show'))
                ->assertOk()
                ->assertSee($user->role)
                ->assertSee('Emergency contact')
                ->assertDontSee('Academic information')
                ->assertDontSee('Borrowing verification');
        }
    }

    public function test_saving_details_leaves_fields_the_form_does_not_send_unchanged(): void
    {
        // Staff and administrators do not see the academic fields, so their form never sends them.
        $staff = User::factory()->staff()->create(['academic_program' => 'Set by an administrator', 'study_level' => null]);

        $this->actingAs($staff)->patch(route('m1.profile.update'), [
            'phone_number' => '012-3456789',
            'emergency_contact_name' => 'Aminah Yusof',
            'emergency_contact_phone' => '019-8765432',
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('012-3456789', $staff->phone_number);
        $this->assertSame('Set by an administrator', $staff->academic_program);
    }

    // --- Academic information belongs to students only --------------------------------------

    public function test_a_student_updates_their_academic_information(): void
    {
        $student = User::factory()->create(['academic_program' => 'Diploma in Computer Science', 'study_level' => 'Year 1']);

        $this->actingAs($student)->patch(route('m1.profile.update'), [
            'phone_number' => '013-9876543',
            'academic_program' => 'Bachelor of Computer Science (Software Engineering)',
            'study_level' => 'Year 2',
        ])->assertSessionHasNoErrors()->assertRedirect(route('m1.profile.show'));

        $student->refresh();
        $this->assertSame('Bachelor of Computer Science (Software Engineering)', $student->academic_program);
        $this->assertSame('Year 2', $student->study_level);
        $this->assertSame('013-9876543', $student->phone_number);
    }

    /** @return array<string, array{string}> */
    public static function nonStudentRoles(): array
    {
        return [
            'Lab Technical Staff' => [User::ROLE_LAB_TECHNICAL_STAFF],
            'System Administrator' => [User::ROLE_SYSTEM_ADMINISTRATOR],
        ];
    }

    #[DataProvider('nonStudentRoles')]
    public function test_staff_and_administrators_cannot_change_academic_information_with_a_crafted_request(string $role): void
    {
        $user = User::factory()->create([
            'role' => $role, 'academic_program' => 'Set by an administrator', 'study_level' => null, 'phone_number' => '011-1111111',
        ]);

        $this->actingAs($user)->patch(route('m1.profile.update'), [
            'phone_number' => '012-2222222',
            'academic_program' => 'Forged programme',
            'study_level' => 'Year 4',
        ])->assertSessionHasErrorsIn('details', ['academic_program', 'study_level']);

        $user->refresh();
        $this->assertSame('Set by an administrator', $user->academic_program);
        $this->assertNull($user->study_level);
        $this->assertSame('011-1111111', $user->phone_number, 'A rejected request saves nothing, not even the allowed fields.');

        // The same request sent as JSON, and an attempt to clear the field with an empty value, are rejected too.
        $this->patch(route('m1.profile.update'), ['academic_program' => 'Forged programme'], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('academic_program');
        $this->patch(route('m1.profile.update'), ['academic_program' => ''])
            ->assertSessionHasErrorsIn('details', 'academic_program');

        $this->assertSame('Set by an administrator', $user->fresh()->academic_program);
    }

    #[DataProvider('nonStudentRoles')]
    public function test_staff_and_administrators_still_update_personal_and_emergency_details(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->patch(route('m1.profile.update'), [
            'phone_number' => '012-3456789',
            'emergency_contact_name' => 'Aminah Yusof',
            'emergency_contact_phone' => '019-8765432',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('012-3456789', $user->phone_number);
        $this->assertSame('Aminah Yusof', $user->emergency_contact_name);
        $this->assertSame('019-8765432', $user->emergency_contact_phone);
    }

    // --- Details and photo saved together, or not at all --------------------------------------

    /** A student with a saved photo, and the stored path of that photo. */
    private function studentWithPhoto(): array
    {
        Storage::fake('local');
        $student = User::factory()->create(['phone_number' => '011-1111111']);
        $this->actingAs($student)->post(route('m1.profile.photo.update'), ['photo' => $this->png()])->assertSessionHasNoErrors();

        return [$student->fresh(), $student->fresh()->profile_image];
    }

    private function storedPhotos(User $user): array
    {
        return Storage::disk('local')->files('profile-images/'.$user->getKey());
    }

    public function test_details_and_a_new_photo_are_saved_together_and_the_old_photo_is_deleted(): void
    {
        [$student, $previous] = $this->studentWithPhoto();

        $this->patch(route('m1.profile.update'), ['phone_number' => '012-2222222', 'photo' => $this->png()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['redirect' => route('m1.profile.show')]);

        $student->refresh();
        $this->assertSame('012-2222222', $student->phone_number);
        $this->assertNotSame($previous, $student->profile_image);
        $this->assertSame([$student->profile_image], $this->storedPhotos($student), 'Only the new photo is left.');
        $this->assertSame('Your details and photo are saved.', session('status'));
    }

    public function test_invalid_details_with_a_photo_change_nothing(): void
    {
        [$student, $previous] = $this->studentWithPhoto();

        $this->patch(route('m1.profile.update'), ['phone_number' => 'not a phone', 'photo' => $this->png()], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone_number');

        $student->refresh();
        $this->assertSame('011-1111111', $student->phone_number);
        $this->assertSame($previous, $student->profile_image);
        $this->assertSame([$previous], $this->storedPhotos($student), 'The selected photo was not stored.');
    }

    public function test_an_invalid_photo_with_valid_details_changes_nothing(): void
    {
        [$student, $previous] = $this->studentWithPhoto();

        $this->patch(route('m1.profile.update'), [
            'phone_number' => '012-2222222',
            'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrorsIn('details', 'photo');

        $student->refresh();
        $this->assertSame('011-1111111', $student->phone_number);
        $this->assertSame($previous, $student->profile_image);
        $this->assertSame([$previous], $this->storedPhotos($student));
    }

    public function test_a_storage_failure_changes_nothing(): void
    {
        [$student, $previous] = $this->studentWithPhoto();

        // The disk refuses every new file, as a full or read-only disk would.
        $disk = Storage::disk('local');
        Storage::set('local', new class($disk->getDriver(), $disk->getAdapter(), $disk->getConfig()) extends FilesystemAdapter
        {
            public function putFileAs($path, $file, $name = null, $options = [])
            {
                return false;
            }
        });

        $this->patch(route('m1.profile.update'), ['phone_number' => '012-2222222', 'photo' => $this->png()], ['Accept' => 'application/json'])
            ->assertStatus(500)
            ->assertJsonPath('errors.form.0', 'Your changes could not be saved, so nothing was changed. Try again.');

        $student->refresh();
        $this->assertSame('011-1111111', $student->phone_number);
        $this->assertSame($previous, $student->profile_image);
        $this->assertSame([$previous], $this->storedPhotos($student));
    }

    public function test_a_database_failure_removes_the_new_file_and_keeps_the_old_photo(): void
    {
        [$student, $previous] = $this->studentWithPhoto();
        User::saving(fn () => throw new RuntimeException('Database unavailable'));

        $this->patch(route('m1.profile.update'), ['phone_number' => '012-2222222', 'photo' => $this->png()])
            ->assertSessionHasErrorsIn('details', 'form');

        $saved = $student->fresh();
        $this->assertSame('011-1111111', $saved->phone_number);
        $this->assertSame($previous, $saved->profile_image);
        $this->assertSame([$previous], $this->storedPhotos($student), 'The newly stored file was cleaned up.');
    }

    public function test_saving_details_without_a_photo_keeps_the_existing_photo(): void
    {
        // A photo selected and then cancelled in the browser is simply not sent.
        [$student, $previous] = $this->studentWithPhoto();

        $this->patch(route('m1.profile.update'), ['phone_number' => '012-2222222'])
            ->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('012-2222222', $student->phone_number);
        $this->assertSame($previous, $student->profile_image);
        $this->assertSame([$previous], $this->storedPhotos($student));
        $this->assertSame('Your details are saved.', session('status'));
    }

    public function test_changing_only_the_photo_cleans_up_after_a_database_failure(): void
    {
        [$student, $previous] = $this->studentWithPhoto();
        User::saving(fn () => throw new RuntimeException('Database unavailable'));

        $this->post(route('m1.profile.photo.update'), ['photo' => $this->png()])
            ->assertSessionHasErrorsIn('photo', 'photo');

        $this->assertSame([$previous], $this->storedPhotos($student));
        $this->assertSame($previous, $student->fresh()->profile_image);
    }

    public function test_a_photo_is_kept_when_removing_it_fails(): void
    {
        [$student, $previous] = $this->studentWithPhoto();
        User::saving(fn () => throw new RuntimeException('Database unavailable'));

        $this->delete(route('m1.profile.photo.destroy'))->assertSessionHasErrorsIn('photo', 'photo');

        Storage::disk('local')->assertExists($previous);
        $this->assertSame($previous, $student->fresh()->profile_image);
    }

    public function test_non_image_photos_are_rejected(): void
    {
        Storage::fake('local');

        $this->actingAs(User::factory()->create())
            ->post(route('m1.profile.photo.update'), ['photo' => UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrorsIn('photo', 'photo');
    }
}
