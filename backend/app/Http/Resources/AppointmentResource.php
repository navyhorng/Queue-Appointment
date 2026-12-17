<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'service_id' => $this->service_id,
            'handled_by' => $this->handled_by,
            'service_name' => $this->service_name_snapshot,
            'service_name_km' => $this->service_name_km_snapshot,
            'service_price' => (float) $this->service_price_snapshot,
            'service_price_formatted' => number_format((float) $this->service_price_snapshot, 2, '.', ''),
            'service_duration_minutes' => $this->service_duration_snapshot,
            'appointment_date' => $this->appointment_date,
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'queue_number' => $this->queue_number,
            'queue_position' => $this->getAttribute('queue_position'),
            'notes' => $this->notes,
            'cancellation_reason' => $this->cancellation_reason,
            'rejection_reason' => $this->rejection_reason,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'called_at' => $this->called_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'email' => $this->customer->email,
                'phone' => $this->customer->phone,
            ]),
            'handler' => $this->whenLoaded('handler', fn () => $this->handler ? [
                'id' => $this->handler->id,
                'name' => $this->handler->name,
                'role' => $this->handler->role->value,
            ] : null),
            'service' => new ServiceResource($this->whenLoaded('service')),
        ];
    }
}
