<?php

namespace Tests\Feature\Module1;

use App\Models\Equipment;
use App\Models\LabVenue;
use App\Models\User;
use App\Services\Module1\EquipmentQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Printable QR labels: the encoded URL, who may print them, and removed or unknown equipment. */
class EquipmentLabelTest extends TestCase
{
    use RefreshDatabase;

    private function item(array $overrides = []): Equipment
    {
        $venue = LabVenue::create(['venue_name' => 'IoT Project Lab', 'venue_type' => 'Laboratory', 'venue_location' => 'Block A', 'venue_capacity' => 30, 'venue_status' => 'Open']);

        return Equipment::create([
            'equipment_name' => 'Arduino Uno R3', 'equipment_specifications' => 'ATmega328P', 'equipment_owner' => 'Faculty of Computing',
            'venue_id' => $venue->venue_id, 'equipment_availability_status' => 'Available',
            'equipment_QrCode' => app(EquipmentQr::class)->generate(), 'registered_by' => User::factory()->staff()->create()->user_id,
            ...$overrides,
        ]);
    }

    public function test_staff_print_a_label_with_a_qr_code_for_the_configured_application_url(): void
    {
        config(['app.url' => 'https://myfklab.example']);
        $item = $this->item();
        $expected = 'https://myfklab.example/equipment/qr/'.$item->equipment_QrCode;

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('m1.equipment.label', $item))
            ->assertOk()
            ->assertSee('Arduino Uno R3')
            ->assertSee($item->equipment_QrCode)
            ->assertSee('IoT Project Lab')
            ->assertSee($expected)
            ->assertSee('<svg', false)
            ->assertDontSee('will not open MyFKLab when scanned yet');

        $this->get(route('m1.equipment.show', $item))->assertOk()->assertSee($expected)->assertSee(route('m1.equipment.label', $item));
    }

    public function test_the_label_url_never_comes_from_the_request_address(): void
    {
        config(['app.url' => 'https://myfklab.example']);
        $item = $this->item();
        URL::forceRootUrl('http://attacker.example');

        $this->assertSame('https://myfklab.example/equipment/qr/'.$item->equipment_QrCode, app(EquipmentQr::class)->url($item));
    }

    public function test_an_application_url_with_a_subfolder_is_used_once(): void
    {
        config(['app.url' => 'https://lab.example/myfklab']);
        $item = $this->item();
        $expected = 'https://lab.example/myfklab/equipment/qr/'.$item->equipment_QrCode;

        // Outside a request the root is the default; inside a deployed request it already holds the subfolder.
        $this->assertSame($expected, app(EquipmentQr::class)->url($item));
        URL::forceRootUrl('https://lab.example/myfklab');
        $this->assertSame($expected, app(EquipmentQr::class)->url($item));
    }

    public function test_the_qr_code_is_plain_svg_shapes(): void
    {
        $svg = app(EquipmentQr::class)->svg($this->item());

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertDoesNotMatchRegularExpression('/<script|<foreignObject|\son[a-z]+=|href=|<\?xml/i', $svg);
    }

    /** @return array<string, array{string}> */
    public static function localAddresses(): array
    {
        return [
            'localhost' => ['http://localhost'], 'localhost with a trailing dot' => ['http://localhost.'], 'loopback' => ['http://127.0.0.1:8000'],
            'other loopback' => ['http://127.0.1.1'], 'any address' => ['http://0.0.0.0:8000'], 'IPv6 loopback' => ['http://[::1]:8000'],
            'test domain' => ['https://myfklab.test'], 'local domain' => ['http://myfklab.local'], 'not a URL' => ['myfklab'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('localAddresses')]
    public function test_labels_warn_when_the_application_url_only_works_locally(string $appUrl): void
    {
        config(['app.url' => $appUrl]);
        $item = $this->item();

        $this->assertNotNull(app(EquipmentQr::class)->deploymentUrlProblem());
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('m1.equipment.label', $item))
            ->assertOk()
            ->assertSee('This label will not open MyFKLab when scanned yet.');
    }

    public function test_only_lab_staff_print_labels(): void
    {
        $item = $this->item();

        $this->actingAs(User::factory()->create())->get(route('m1.equipment.label', $item))->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get(route('m1.equipment.label', $item))->assertForbidden();
        $this->post(route('logout'));
        $this->get(route('m1.equipment.label', $item))->assertRedirect(route('login'));
    }

    public function test_removed_and_unknown_equipment_have_no_label_but_scans_still_explain(): void
    {
        $item = $this->item();
        $reference = $item->equipment_QrCode;
        $item->delete();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('m1.equipment.label', $item->equipment_id))->assertNotFound();
        $this->get(route('m1.equipment.identify', $reference))->assertOk()->assertSee($reference);
        $this->get(route('m1.equipment.identify', 'EQ-ZZZZ-0000'))->assertNotFound();
        $this->get(route('m1.equipment.identify', 'not-a-reference'))->assertNotFound();
    }
}
