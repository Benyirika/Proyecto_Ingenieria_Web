<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchRoomCategoryRate;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\ReservationRoomRequest;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HousekeepingCheckOutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_updates_associated_physical_room_to_estado_limpieza_sucia(): void
    {
        $branch = $this->createBranch();
        $category = $this->createCategory();
        $room = $this->createRoom($branch, $category, '101', 'limpia');
        $reception = $this->createUser($branch, 'recepcion');
        $rate = BranchRoomCategoryRate::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'nightly_rate_pen' => 150,
            'is_active' => true,
        ]);

        $reservation = $this->createReservationWithStay($branch, $category, $room, $reception);

        $this->actingAs($reception)
            ->post(route('reservations.check-out', $reservation))
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'booking_status' => 'check_out',
        ]);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'estado_limpieza' => 'sucia',
            'physical_status' => 'sucia',
            'prioridad_limpieza' => 'alta',
            'priority' => 'alta',
        ]);

        // La habitación no debe quedar apta para usarse inmediatamente
        $aptRooms = Room::query()
            ->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia')
            ->pluck('id');

        $this->assertNotContains($room->id, $aptRooms);
    }

    public function test_checkout_via_checkout_alias_route_also_updates_room_to_sucia(): void
    {
        $branch = $this->createBranch();
        $category = $this->createCategory();
        $room = $this->createRoom($branch, $category, '102', 'limpia');
        $reception = $this->createUser($branch, 'recepcion');
        BranchRoomCategoryRate::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'nightly_rate_pen' => 150,
            'is_active' => true,
        ]);

        $reservation = $this->createReservationWithStay($branch, $category, $room, $reception);

        $this->actingAs($reception)
            ->post(route('reservations.checkout', $reservation))
            ->assertRedirect();

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'estado_limpieza' => 'sucia',
            'prioridad_limpieza' => 'alta',
        ]);
    }

    public function test_room_selector_strictly_filters_estado_operativo_disponible_and_estado_limpieza_limpia(): void
    {
        $branch = $this->createBranch();
        $category = $this->createCategory();

        $roomLimpia = Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => '201',
            'floor' => 2,
            'estado_operativo' => 'disponible',
            'estado_limpieza' => 'limpia',
            'physical_status' => 'limpia',
        ]);

        $roomSucia = Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => '202',
            'floor' => 2,
            'estado_operativo' => 'disponible',
            'estado_limpieza' => 'sucia',
            'physical_status' => 'sucia',
        ]);

        $roomMantenimiento = Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => '203',
            'floor' => 2,
            'estado_operativo' => 'mantenimiento',
            'estado_limpieza' => 'sucia',
            'physical_status' => 'mantenimiento',
        ]);

        $roomOcupada = Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => '204',
            'floor' => 2,
            'estado_operativo' => 'ocupada',
            'estado_limpieza' => 'limpia',
            'physical_status' => 'limpia',
        ]);

        $aptRooms = Room::query()
            ->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia')
            ->pluck('number')
            ->all();

        $this->assertEquals(['201'], $aptRooms);
        $this->assertNotContains('202', $aptRooms);
        $this->assertNotContains('203', $aptRooms);
        $this->assertNotContains('204', $aptRooms);

        $reception = $this->createUser($branch, 'recepcion');
        $response = $this->actingAs($reception)->get(route('reservations.create', ['branch_id' => $branch->id]));
        $response->assertOk();
        $response->assertSee('#201');
        $response->assertDontSee('#202');
    }

    public function test_dirty_room_becomes_available_only_after_housekeeping_marks_it_clean(): void
    {
        $branch = $this->createBranch();
        $category = $this->createCategory();
        $room = $this->createRoom($branch, $category, '301', 'sucia');
        $reception = $this->createUser($branch, 'recepcion');
        $cleaner = $this->createUser($branch, 'limpieza');

        // Inicialmente sucia: no debe aparecer en los cuartos aptos
        $this->assertEmpty(
            Room::query()
                ->where('branch_id', $branch->id)
                ->where('estado_operativo', 'disponible')
                ->where('estado_limpieza', 'limpia')
                ->get()
        );

        // Housekeeping pasa la habitación a en_limpieza
        $this->actingAs($cleaner)->patch(route('housekeeping.update', $room), [
            'physical_status' => 'en_limpieza',
        ])->assertRedirect();

        $room->refresh();
        $this->assertNotEquals('limpia', $room->estado_limpieza);

        // Housekeeping termina la limpieza y la marca limpia
        $this->actingAs($cleaner)->patch(route('housekeeping.update', $room), [
            'physical_status' => 'limpia',
        ])->assertRedirect();

        $room->refresh();
        $this->assertEquals('limpia', $room->estado_limpieza);
        $this->assertEquals('disponible', $room->estado_operativo);

        // Ahora sí aparece como disponible y limpia
        $aptRooms = Room::query()
            ->where('branch_id', $branch->id)
            ->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia')
            ->pluck('number')
            ->all();

        $this->assertContains('301', $aptRooms);
    }

    private function createBranch(string $code = 'BR01'): Branch
    {
        return Branch::create([
            'name' => 'Sucursal '.$code,
            'code' => $code,
            'address' => 'Calle Hotel 123',
            'phone' => '987654321',
            'is_active' => true,
        ]);
    }

    private function createCategory(): RoomCategory
    {
        return RoomCategory::create([
            'name' => 'Habitación Doble',
            'max_adults' => 2,
            'base_price' => 150,
            'amenities' => 'Wi-Fi, TV Cable',
        ]);
    }

    private function createRoom(Branch $branch, RoomCategory $category, string $number, string $status = 'limpia'): Room
    {
        return Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => $number,
            'floor' => 1,
            'physical_status' => $status,
            'estado_limpieza' => $status,
            'estado_operativo' => $status === 'mantenimiento' ? 'mantenimiento' : 'disponible',
            'prioridad_limpieza' => 'normal',
        ]);
    }

    private function createUser(?Branch $branch, string $role): User
    {
        return User::create([
            'branch_id' => $branch?->id,
            'name' => ucfirst($role).' Test',
            'email' => $role.'_'.uniqid().'@luxstay.pe',
            'role' => $role,
            'password' => bcrypt('password12345'),
            'is_active' => true,
        ]);
    }

    private function createReservationWithStay(Branch $branch, RoomCategory $category, Room $room, User $user): Reservation
    {
        $guest = Guest::create([
            'document_type' => 'DNI',
            'document_number' => (string) random_int(10000000, 99999999),
            'first_name' => 'Juan',
            'last_name' => 'Perez',
        ]);

        $reservation = Reservation::create([
            'branch_id' => $branch->id,
            'public_reference' => 'RES-'.uniqid(),
            'check_in' => today()->toDateString(),
            'check_out' => today()->addDay()->toDateString(),
            'booking_status' => 'check_in',
            'total_amount_pen' => 150,
            'checked_in_at' => now(),
        ]);

        $reservation->guests()->attach($guest->id, ['is_primary' => true, 'guest_type' => 'adulto']);

        $request = ReservationRoomRequest::create([
            'reservation_id' => $reservation->id,
            'room_category_id' => $category->id,
            'nightly_rate_pen' => 150,
        ]);

        $reservation->roomStays()->create([
            'reservation_id' => $reservation->id,
            'reservation_room_request_id' => $request->id,
            'room_id' => $room->id,
            'started_at' => now(),
            'reason' => 'Check-in',
            'moved_by_user_id' => $user->id,
        ]);

        $room->update(['estado_operativo' => 'ocupada']);

        return $reservation;
    }
}
