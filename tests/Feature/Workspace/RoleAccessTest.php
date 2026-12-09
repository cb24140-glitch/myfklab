<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private const DASHBOARDS = [
        User::ROLE_STUDENT => 'student.dashboard',
        User::ROLE_LAB_TECHNICAL_STAFF => 'staff.dashboard',
        User::ROLE_SYSTEM_ADMINISTRATOR => 'admin.dashboard',
    ];

    public static function roles(): array
    {
        return array_map(fn (string $role): array => [$role], array_combine(User::ROLES, User::ROLES));
    }

    #[DataProvider('roles')]
    public function test_home_sends_each_role_to_its_own_dashboard(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get('/home')
            ->assertRedirect(route(self::DASHBOARDS[$role]));
    }

    #[DataProvider('roles')]
    public function test_each_role_opens_only_its_own_dashboard(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        foreach (self::DASHBOARDS as $dashboardRole => $route) {
            $response = $this->get(route($route));

            $dashboardRole === $role ? $response->assertOk() : $response->assertForbidden();
        }
    }

    public function test_guests_are_sent_to_the_login_page_from_every_dashboard(): void
    {
        foreach (self::DASHBOARDS as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_the_administrator_dashboard_lists_accounts_waiting_for_approval(): void
    {
        User::factory()->pending()->create(['full_name' => 'Nur Aisyah Kamal']);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Nur Aisyah Kamal')
            ->assertSee('1 account is waiting for your approval.');
    }

    public function test_dashboards_show_empty_states_when_there_is_nothing_to_do(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('staff.dashboard'))
            ->assertSee('No verifications waiting')
            ->assertSee('No equipment registered');

        $this->actingAs(User::factory()->create())
            ->get(route('student.dashboard'))
            ->assertSee('Submit your documents to start borrowing.');
    }
}
