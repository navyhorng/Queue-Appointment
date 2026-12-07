<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Models\Appointment;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_filament_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_customer_staff_and_inactive_owner_cannot_access_filament_panel(): void
    {
        $customer = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $inactiveOwner = User::factory()->owner()->inactive()->create();

        $this->actingAs($customer)->get('/admin')->assertStatus(403);
        $this->actingAs($staff)->get('/admin')->assertStatus(403);
        $this->actingAs($inactiveOwner)->get('/admin')->assertStatus(403);
    }

    public function test_active_owner_can_access_filament_dashboard_and_all_resources(): void
    {
        $owner = User::factory()->owner()->create();
        SalonSetting::current();
        $service = Service::factory()->create();
        $appointment = Appointment::factory()->forService($service)->create();

        $this->actingAs($owner);

        $this->get('/admin')->assertOk()->assertSee('QueueKH Admin');
        $this->get('/admin/services')->assertOk();
        $this->get('/admin/appointments')->assertOk();
        $this->get("/admin/appointments/{$appointment->id}")->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/salon-settings')->assertOk();
    }

    public function test_owner_can_create_service_via_filament_resource(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Aromatherapy Spa Facial',
                'description' => 'Soothing floral facial session.',
                'price' => 35.00,
                'duration_minutes' => 60,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('services', [
            'name' => 'Aromatherapy Spa Facial',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
    }

    public function test_owner_can_confirm_and_reject_appointments_through_filament_table_actions(): void
    {
        $owner = User::factory()->owner()->create();
        $pendingToConfirm = Appointment::factory()->create(['status' => AppointmentStatus::Pending]);
        $pendingToReject = Appointment::factory()->create(['status' => AppointmentStatus::Pending]);

        $this->actingAs($owner);

        Livewire::test(ListAppointments::class)
            ->callTableAction('confirm', $pendingToConfirm)
            ->assertNotified();

        $this->assertDatabaseHas('appointments', [
            'id' => $pendingToConfirm->id,
            'status' => AppointmentStatus::Confirmed->value,
            'handled_by' => $owner->id,
        ]);

        Livewire::test(ListAppointments::class)
            ->callTableAction('reject', $pendingToReject, data: [
                'reason' => 'Fully booked for this specialist',
            ])
            ->assertNotified();

        $this->assertDatabaseHas('appointments', [
            'id' => $pendingToReject->id,
            'status' => AppointmentStatus::Rejected->value,
            'rejection_reason' => 'Fully booked for this specialist',
            'handled_by' => $owner->id,
        ]);
    }
}
