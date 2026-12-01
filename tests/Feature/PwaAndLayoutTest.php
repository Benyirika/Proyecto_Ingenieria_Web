<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_housekeeping_view_renders_sticky_sidebar_and_pwa_install_controls(): void
    {
        $branch = Branch::create([
            'name' => 'Sucursal Centro',
            'code' => 'CTR',
            'address' => 'Av. Principal 100',
            'phone' => '999888777',
            'is_active' => true,
        ]);

        $category = RoomCategory::create([
            'name' => 'Doble',
            'max_adults' => 2,
            'base_price' => 180,
            'amenities' => 'Wi-Fi',
        ]);

        Room::create([
            'branch_id' => $branch->id,
            'room_category_id' => $category->id,
            'number' => '101',
            'floor' => 1,
            'physical_status' => 'sucia',
            'estado_limpieza' => 'sucia',
            'estado_operativo' => 'disponible',
            'prioridad_limpieza' => 'alta',
            'priority' => 'alta',
        ]);

        $cleaner = User::create([
            'branch_id' => $branch->id,
            'name' => 'Personal Limpieza',
            'email' => 'limpieza.layout@luxstay.pe',
            'role' => 'limpieza',
            'password' => bcrypt('password12345'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($cleaner)->get(route('housekeeping.index'));

        $response->assertOk();
        $response->assertSee('lg:sticky lg:top-0', false);
        $response->assertSee('lg:h-screen', false);
        $response->assertSee('overflow-y-auto', false);
        $response->assertSee('flex-col justify-between', false);
        $response->assertSee('apple-mobile-web-app-capable', false);
        $response->assertSee('theme-color', false);
        $response->assertSee('manifest.webmanifest', false);
        $response->assertSee('apple-touch-icon.png', false);
        $response->assertSee('data-pwa-install-trigger', false);
        $response->assertSee('Instalar App');
        $response->assertSee('Agregar a pantalla de inicio');
        $response->assertSee('data-sidebar-open', false);
        $response->assertSee('Habitación #101');
    }

    public function test_pwa_manifest_and_png_icons_exist_and_are_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('#0b192c', $manifest['theme_color'] ?? null);

        $iconSizes = collect($manifest['icons'] ?? [])->pluck('sizes')->all();
        $this->assertContains('192x192', $iconSizes);
        $this->assertContains('512x512', $iconSizes);

        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-512-maskable.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->assertFileExists(public_path('sw.js'));
    }
}
