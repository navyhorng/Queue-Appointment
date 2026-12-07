<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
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
            'description' => 'Full spa pedicure with gel polish.',
            'price' => 18.5,
            'duration_minutes' => 60,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.name', 'Gel Pedicure')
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

    public function test_service_validation_rejects_negative_price_and_invalid_duration(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->postJson('/api/services', [
            'name' => '',
            'price' => -5,
            'duration_minutes' => 0,
        ])->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['errors' => ['name', 'price', 'duration_minutes']]);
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
