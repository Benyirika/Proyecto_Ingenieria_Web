<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\HousekeepingReport;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HkMobileAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleaner_login_from_hk_and_general_login_redirects_to_hk_panel_and_blocks_admin_routes(): void
    {
        $branch = $this->createBranch('Centro Histórico', 'CUS-CH');
        $cleaner = $this->createUser($branch, 'limpieza', 'cleaner@luxstay.pe', 'LimpiezaTest2026!');
        $reception = $this->createUser($branch, 'recepcion', 'recep@luxstay.pe', 'RecepcionTest2026!');

        // Unauthenticated visitor on /hk/panel goes to /hk/login
        $this->get(route('hk.panel'))->assertRedirect(route('hk.login'));

        // Reception cannot login through /hk/login
        $this->post(route('hk.login.post'), [
            'email' => $reception->email,
            'password' => 'RecepcionTest2026!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Reception gets 403 on /hk/panel
        $this->actingAs($reception)->get(route('hk.panel'))->assertForbidden();

        // Cleaner logging in from general /login is redirected to /hk/panel
        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'email' => $cleaner->email,
            'password' => 'LimpiezaTest2026!',
        ])->assertRedirect(route('hk.panel'));

        // Cleaner is blocked from reception/admin routes
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('reservations.create'))->assertForbidden();
        $this->get(route('admin.index'))->assertForbidden();

        // Logout via /hk/logout goes to /hk/login, then login via /hk/login goes to /hk/panel
        $this->post(route('hk.logout'))->assertRedirect(route('hk.login'));
        $this->post(route('hk.login.post'), [
            'email' => $cleaner->email,
            'password' => 'LimpiezaTest2026!',
        ])->assertRedirect(route('hk.panel'));
    }

    public function test_hk_panel_isolates_branch_and_orders_queue_by_priority(): void
    {
        $branchA = $this->createBranch('Centro Histórico', 'CUS-CH');
        $branchB = $this->createBranch('Pisac', 'VAL-PIS');
        $category = $this->createCategory();

        $normalRoom = $this->createRoom($branchA, $category, '101', 'sucia', 'normal');
        $highRoom = $this->createRoom($branchA, $category, '102', 'sucia', 'alta');
        $urgentRoom = $this->createRoom($branchA, $category, '103', 'sucia', 'urgente');
        $otherBranchRoom = $this->createRoom($branchB, $category, '301', 'sucia', 'urgente');

        $cleaner = $this->createUser($branchA, 'limpieza', 'hk.a@luxstay.pe', 'LimpiezaTest2026!');

        $response = $this->actingAs($cleaner)->get(route('hk.panel', ['tab' => 'cola']));

        $response->assertOk();
        $response->assertSee('Centro Histórico');
        $response->assertSee($cleaner->name);
        $response->assertSeeInOrder(['#103', '#102', '#101']);
        $response->assertDontSee('#301');
        $response->assertDontSee('Pisac');

        // Cross-branch write attempts are denied with 404
        $this->patch(route('hk.rooms.start', $otherBranchRoom))->assertNotFound();
        $this->post(route('hk.reports.store'), [
            'room_id' => $otherBranchRoom->id,
            'report_type' => 'averia',
            'description' => 'Intento otra sede',
        ])->assertNotFound();

        // Feed endpoint returns branch counts
        $this->getJson(route('hk.panel.feed'))
            ->assertOk()
            ->assertJson([
                'branch_id' => $branchA->id,
                'dirty' => 3,
                'in_progress' => 0,
            ]);
    }

    public function test_cleaner_operational_lifecycle_and_breakage_lock(): void
    {
        $branch = $this->createBranch('Magisterio', 'CUS-MAG');
        $category = $this->createCategory();
        $room = $this->createRoom($branch, $category, '201', 'sucia', 'alta');
        $brokenRoom = $this->createRoom($branch, $category, '202', 'en_limpieza', 'normal');
        $cleaner = $this->createUser($branch, 'limpieza', 'hk.mag@luxstay.pe', 'LimpiezaTest2026!');

        // 1. Iniciar limpieza: sucia -> en_limpieza
        $this->actingAs($cleaner)
            ->patch(route('hk.rooms.start', $room), ['cleaning_notes' => 'Iniciando cambio de sábanas'])
            ->assertRedirect(route('hk.panel', ['tab' => 'cola']));

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'physical_status' => 'en_limpieza',
            'estado_limpieza' => 'en_limpieza',
        ]);

        // 2. Marcar como limpia: en_limpieza -> limpia + disponible + auditoría
        $this->patch(route('hk.rooms.clean', $room), ['cleaning_notes' => 'Lista y desinfectada'])
            ->assertRedirect(route('hk.panel', ['tab' => 'cola']));

        $room->refresh();
        $this->assertSame('limpia', $room->physical_status);
        $this->assertSame('limpia', $room->estado_limpieza);
        $this->assertSame('disponible', $room->estado_operativo);
        $this->assertSame($cleaner->id, $room->last_cleaned_by);
        $this->assertNotNull($room->last_cleaned_at);
        $this->assertTrue(
            AuditLog::query()
                ->where('event', 'housekeeping.room_cleaned')
                ->where('subject_id', $room->id)
                ->exists(),
        );

        // 3. Reportar Avería / Alerta Máxima bloquea la habitación en mantenimiento
        $this->post(route('hk.reports.store'), [
            'room_id' => $brokenRoom->id,
            'report_type' => 'averia',
            'description' => 'Fuga grave de agua en tubería del baño',
        ])->assertRedirect(route('hk.panel', ['tab' => 'averia']));

        $this->assertDatabaseHas('housekeeping_reports', [
            'room_id' => $brokenRoom->id,
            'report_type' => 'averia',
            'status' => 'abierto',
        ]);
        $this->assertDatabaseHas('rooms', [
            'id' => $brokenRoom->id,
            'physical_status' => 'mantenimiento',
            'estado_limpieza' => 'mantenimiento',
            'estado_operativo' => 'mantenimiento',
            'has_maintenance_alert' => true,
        ]);

        // 4. Personal de limpieza no puede marcarla limpia ni resolver la avería
        $this->patch(route('hk.rooms.clean', $brokenRoom))
            ->assertSessionHasErrors('room');

        $report = HousekeepingReport::query()->where('room_id', $brokenRoom->id)->firstOrFail();
        $this->post(route('housekeeping.reports.resolve', $report))->assertForbidden();
    }

    public function test_hk_pwa_manifest_service_worker_and_capacitor_config_are_valid(): void
    {
        $response = $this->get(route('hk.manifest'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');

        $manifest = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('LuxStay Housekeeping', $manifest['name'] ?? null);
        $this->assertSame('/hk/login', $manifest['start_url'] ?? null);
        $this->assertSame('/hk/', $manifest['scope'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);

        $swResponse = $this->get(route('hk.sw'));
        $swResponse->assertOk();
        $swResponse->assertHeader('Service-Worker-Allowed', '/hk/');

        $capacitorPath = base_path('capacitor.config.json');
        $this->assertFileExists($capacitorPath);
        $capacitor = json_decode((string) file_get_contents($capacitorPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('LuxStay Housekeeping', $capacitor['appName'] ?? null);
        $this->assertStringContainsString('/hk/login', $capacitor['server']['url'] ?? '');
    }

    private function createBranch(string $name, string $code): Branch
    {
        return Branch::create([
            'name' => $name,
            'code' => $code,
            'address' => 'Dirección '.$name,
            'phone' => '084-123456',
            'is_active' => true,
        ]);
    }

    private function createCategory(): RoomCategory
    {
        return RoomCategory::create([
            'name' => 'Habitación Doble',
            'max_adults' => 2,
            'base_price' => 200,
            'amenities' => 'Wi-Fi',
        ]);
    }

    private function createRoom(
        Branch $branch,
        RoomCategory $category,
        string $number,
        string $status,
        string $priority = 'normal',
    ): Room {
        return Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => $number,
            'floor' => (int) substr($number, 0, 1),
            'physical_status' => $status,
            'estado_limpieza' => $status,
            'estado_operativo' => $status === 'mantenimiento' ? 'mantenimiento' : 'disponible',
            'prioridad_limpieza' => $priority,
            'priority' => $priority,
        ]);
    }

    private function createUser(Branch $branch, string $role, string $email, string $password): User
    {
        return User::create([
            'branch_id' => $branch->id,
            'name' => ucfirst($role).' '.$branch->name,
            'email' => $email,
            'role' => $role,
            'password' => bcrypt($password),
            'is_active' => true,
        ]);
    }
}
