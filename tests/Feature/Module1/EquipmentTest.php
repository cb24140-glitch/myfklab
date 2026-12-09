<?php

namespace Tests\Feature\Module1;

use App\Models\Equipment;
use App\Models\LabVenue;
use App\Models\User;
use App\Services\Module1\EquipmentAvailability;
use App\Services\Module1\EquipmentQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EquipmentTest extends TestCase
{
    use RefreshDatabase;

    private function venue(string $name = 'IoT Project Lab'): LabVenue
    {
        return LabVenue::create([
            'venue_name' => $name, 'venue_type' => 'Laboratory', 'venue_location' => 'Block A',
            'venue_capacity' => 30, 'venue_status' => 'Open',
        ]);
    }

    private function item(User $staff, LabVenue $venue, array $overrides = []): Equipment
    {
        return Equipment::create([
            'equipment_name' => 'Arduino Uno R3', 'equipment_specifications' => 'ATmega328P', 'equipment_owner' => 'Faculty of Computing',
            'venue_id' => $venue->venue_id, 'equipment_availability_status' => EquipmentAvailability::AVAILABLE,
            'equipment_QrCode' => app(EquipmentQr::class)->generate(), 'registered_by' => $staff->user_id,
            ...$overrides,
        ]);
    }

    private function payload(LabVenue $venue, array $overrides = []): array
    {
        return [
            'equipment_name' => 'Arduino Uno R3', 'equipment_specifications' => 'ATmega328P, 14 digital I/O',
            'equipment_owner' => 'Faculty of Computing', 'venue_id' => $venue->venue_id,
            'equipment_availability_status' => EquipmentAvailability::AVAILABLE, 'units' => 1, ...$overrides,
        ];
    }

    public function test_identical_units_are_registered_as_separate_records_with_unique_qr_references(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('m1.equipment.store'), $this->payload($this->venue(), ['units' => 3]))->assertRedirect();

        $units = Equipment::all();
        $this->assertCount(3, $units);
        $this->assertCount(3, $units->pluck('equipment_QrCode')->unique());
        $units->each(function (Equipment $unit) use ($staff) {
            $this->assertMatchesRegularExpression('/^EQ-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/', $unit->equipment_QrCode);
            $this->assertSame($staff->user_id, $unit->registered_by);
        });
    }

    public function test_registration_validates_the_lab_and_refuses_module3_statuses(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('m1.equipment.store'), $this->payload($this->venue(), ['venue_id' => 9999, 'equipment_availability_status' => EquipmentAvailability::ON_LOAN]))
            ->assertSessionHasErrors(['venue_id', 'equipment_availability_status']);

        $this->assertSame(0, Equipment::count());
    }

    public function test_equipment_is_searched_by_id_reference_name_and_specifications(): void
    {
        $staff = User::factory()->staff()->create();
        $venue = $this->venue();
        $pi = $this->item($staff, $venue, ['equipment_name' => 'Raspberry Pi 4', 'equipment_specifications' => '4 GB RAM']);
        $this->item($staff, $venue, ['equipment_name' => 'Cisco Switch']);

        $this->actingAs($staff);
        foreach ([$pi->equipment_QrCode, 'Raspberry', '4 GB RAM', (string) $pi->equipment_id] as $query) {
            $this->get(route('m1.equipment.index', ['q' => $query]))->assertSee('Raspberry Pi 4')->assertDontSee('Cisco Switch');
        }
    }

    public function test_staff_edit_equipment_and_the_qr_reference_stays_the_same(): void
    {
        $staff = User::factory()->staff()->create();
        $item = $this->item($staff, $this->venue());
        $reference = $item->equipment_QrCode;

        $this->actingAs($staff)->put(route('m1.equipment.update', $item), $this->payload($this->venue('Networking Lab'), [
            'equipment_name' => 'Arduino Mega', 'equipment_availability_status' => EquipmentAvailability::UNDER_MAINTENANCE, 'units' => null,
        ]))->assertRedirect(route('m1.equipment.show', $item));

        $item->refresh();
        $this->assertSame('Arduino Mega', $item->equipment_name);
        $this->assertSame(EquipmentAvailability::UNDER_MAINTENANCE, $item->equipment_availability_status);
        $this->assertSame($reference, $item->equipment_QrCode);
    }

    public function test_an_item_on_loan_cannot_be_edited_or_removed(): void
    {
        $staff = User::factory()->staff()->create();
        $item = $this->item($staff, $this->venue(), ['equipment_availability_status' => EquipmentAvailability::ON_LOAN]);

        $this->actingAs($staff)->delete(route('m1.equipment.destroy', $item))->assertSessionHasErrors('form');
        $this->assertNotSoftDeleted($item);
    }

    public function test_saving_an_edit_after_the_item_went_on_loan_explains_why_it_was_refused(): void
    {
        $staff = User::factory()->staff()->create();
        $venue = $this->venue();
        $item = $this->item($staff, $venue, ['equipment_availability_status' => EquipmentAvailability::ON_LOAN]);

        $this->actingAs($staff)
            ->put(route('m1.equipment.update', $item), $this->payload($venue, ['units' => null]))
            ->assertSessionHasErrors(['equipment_availability_status' => 'This item went on loan while you were editing it. Its availability changes when it is returned.']);

        $this->get(route('m1.equipment.edit', $item))->assertRedirect(route('m1.equipment.show', $item));
    }

    public function test_removing_equipment_is_a_logical_delete(): void
    {
        $staff = User::factory()->staff()->create();
        $item = $this->item($staff, $this->venue());

        $this->actingAs($staff)->delete(route('m1.equipment.destroy', $item))->assertRedirect(route('m1.equipment.index'));

        $this->assertSoftDeleted($item);
    }

    public function test_only_lab_staff_manage_equipment(): void
    {
        $this->actingAs(User::factory()->create())->get(route('m1.equipment.index'))->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get(route('m1.equipment.create'))->assertForbidden();
    }

    public function test_availability_transitions_for_module3_are_guarded(): void
    {
        $availability = app(EquipmentAvailability::class);
        $item = $this->item(User::factory()->staff()->create(), $this->venue());

        $availability->markOnLoan($item);
        $this->assertSame(EquipmentAvailability::ON_LOAN, $item->fresh()->equipment_availability_status);

        $this->expectException(ValidationException::class);
        $availability->markOnLoan($item);
    }

    public function test_scanning_a_label_identifies_the_item_for_every_role(): void
    {
        $item = $this->item(User::factory()->staff()->create(), $this->venue());

        foreach ([User::factory()->create(), User::factory()->staff()->create(), User::factory()->administrator()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('m1.equipment.identify', strtolower($item->equipment_QrCode)))
                ->assertOk()
                ->assertSee($item->equipment_name)
                ->assertSee('IoT Project Lab');
        }
    }

    public function test_unknown_and_removed_references_are_handled(): void
    {
        $item = $this->item(User::factory()->staff()->create(), $this->venue());
        $item->delete();
        $this->actingAs(User::factory()->create());

        $this->get(route('m1.equipment.identify', 'EQ-NOPE-0000'))->assertNotFound()->assertSee('No equipment uses this reference');
        $this->get(route('m1.equipment.identify', 'BK-1234'))->assertNotFound();
        $this->get(route('m1.equipment.identify', $item->equipment_QrCode))->assertOk()->assertSee('removed from the register');
    }

    public function test_the_lookup_page_opens_the_item_or_explains_a_miss(): void
    {
        $staff = User::factory()->staff()->create();
        $item = $this->item($staff, $this->venue());

        $this->actingAs($staff)->get(route('m1.qr.lookup', ['code' => ' '.strtolower($item->equipment_QrCode).' ']))
            ->assertRedirect(route('m1.equipment.identify', $item->equipment_QrCode));
        $this->get(route('m1.qr.lookup', ['code' => 'EQ-0000-0000']))->assertOk()->assertSee('No equipment is registered');
    }
}
