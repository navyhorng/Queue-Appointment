<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_only_sees_active_services_even_with_include_inactive_flag(): void
    {
        $active = Service::factory()->create(['name' => 'Active Facial', 'is_active' => true]);
        Service::factory()->inactive()->create(['name' => 'Hidden Service']);

        $response = $this->getJson('/api/services?include_inactive=1');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_owner_can_include_inactive_services_and_view_inactive_detail(): void
    {
        $owner = User::factory()->owner()->create();
        Service::factory()->create(['is_active' => true]);
        $inactive = Service::factory()->inactive()->create(['name' => 'Archived Treatment']);

        Sanctum::actingAs($owner);

        $this->getJson('/api/services?include_inactive=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/services/{$inactive->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Archived Treatment');
    }

    public function test_public_cannot_view_inactive_service_detail(): void
    {
        $inactive = Service::factory()->inactive()->create();

        $this->getJson("/api/services/{$inactive->id}")
            ->assertStatus(404)
            ->assertJsonPath('status', false);
    }

    public function test_owner_can_create_update_and_toggle_service_status(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $create = $this->postJson('/api/services', [
            'name' => 'Gel Pedicure',
            'name_km' => 'លាបជែលក្រចកជើង',
            'description' => 'Full spa pedicure with gel polish.',
            'description_km' => 'ថែទាំក្រចកជើង និងលាបជែល។',
            'price' => 18.5,
            'duration_minutes' => 60,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'Gel Pedicure')
            ->assertJsonPath('data.name_km', 'លាបជែលក្រចកជើង')
            ->assertJsonPath('data.description_km', 'ថែទាំក្រចកជើង និងលាបជែល។')
            ->assertJsonPath('data.price_formatted', '18.50')
            ->assertJsonPath('data.duration_minutes', 60)
            ->assertJsonPath('data.is_active', true);

        $serviceId = $create->json('data.id');

        $this->putJson("/api/services/{$serviceId}", [
            'name' => 'Deluxe Gel Pedicure',
            'description' => 'Updated description',
            'price' => 22,
            'duration_minutes' => 75,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Deluxe Gel Pedicure')
            ->assertJsonPath('data.name_km', 'លាបជែលក្រចកជើង')
            ->assertJsonPath('data.description_km', 'ថែទាំក្រចកជើង និងលាបជែល។')
            ->assertJsonPath('data.price_formatted', '22.00')
            ->assertJsonPath('data.duration_minutes', 75);

        $this->patchJson("/api/services/{$serviceId}/status", [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('services', [
            'id' => $serviceId,
            'is_active' => false,
        ]);
    }

    public function test_owner_can_update_and_clear_khmer_fields_and_public_can_read_them(): void
    {
        $service = Service::factory()->create();
        $payload = $service->only('name', 'description', 'price', 'duration_minutes');
        Sanctum::actingAs(User::factory()->owner()->create());
        $url = "/api/services/{$service->id}";

        $this->putJson($url, $payload + ['name_km' => 'កាត់សក់', 'description_km' => 'កាត់តម្រឹមសក់។'])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.name_km', 'កាត់សក់');
        $this->putJson($url, $payload + ['name_km' => null, 'description_km' => null])
            ->assertOk()->assertJsonPath('data.name_km', null)->assertJsonPath('data.description_km', null);
    }

    public function test_catalog_seed_translates_matching_history_and_preserves_owner_changes(): void
    {
        $service = Service::factory()->inactive()->create([
            'name' => 'Classic Gel Manicure', 'description' => 'Custom treatment', 'price' => 17, 'duration_minutes' => 55,
        ]);
        $booking = Appointment::factory()->forService($service)->create();
        $older = Appointment::factory()->forService($service)->create(['service_name_snapshot' => 'Older name']);
        $this->seed(ServiceSeeder::class);
        $this->assertSame('ថែទាំក្រចកដៃ និងលាបពណ៌ជែល', $booking->refresh()->service_name_km_snapshot);
        $this->assertNull($older->refresh()->service_name_km_snapshot);
        $this->assertNull($service->refresh()->description_km);
        $service->update(['name_km' => 'ធ្វើក្រចកដៃ']);
        $this->seed(ServiceSeeder::class);

        $this->assertDatabaseCount('services', 7);
        $this->assertDatabaseHas('services', [
            'id' => $service->id, 'name_km' => 'ធ្វើក្រចកដៃ', 'price' => 17, 'duration_minutes' => 55, 'is_active' => false,
        ]);
        $this->assertSame('ថែទាំក្រចកដៃ និងលាបពណ៌ជែល', $booking->refresh()->service_name_km_snapshot);
        $this->getJson('/api/services')->assertOk()->assertJsonCount(6, 'data')
            ->assertJsonFragment(['name' => 'Classic Pedicure', 'name_km' => 'ថែទាំក្រចកជើង', 'price' => 12, 'duration_minutes' => 45])
            ->assertJsonFragment(['name' => 'Hair Coloring', 'name_km' => 'លាបពណ៌សក់', 'price' => 35, 'duration_minutes' => 90]);
    }

    public function test_service_validation_rejects_negative_price_and_invalid_duration(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/services', [
            'name' => '',
            'name_km' => str_repeat('ក', 256),
            'description_km' => str_repeat('ក', 2001),
            'price' => -5,
            'duration_minutes' => 0,
        ])->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['errors' => ['name', 'name_km', 'description_km', 'price', 'duration_minutes']]);
    }

    public function test_customer_and_staff_cannot_manage_services(): void
    {
        $service = Service::factory()->create();
        $payload = [
            'name' => 'Unauthorized',
            'price' => 10,
            'duration_minutes' => 30,
        ];

        $this->postJson('/api/services', $payload)->assertStatus(401);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/services', $payload)->assertStatus(403);
        $this->putJson("/api/services/{$service->id}", $payload)->assertStatus(403);
        $this->patchJson("/api/services/{$service->id}/status", ['is_active' => false])->assertStatus(403);

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->postJson('/api/services', $payload)->assertStatus(403);
        $this->putJson("/api/services/{$service->id}", $payload)->assertStatus(403);
        $this->patchJson("/api/services/{$service->id}/status", ['is_active' => false])->assertStatus(403);
    }
}
