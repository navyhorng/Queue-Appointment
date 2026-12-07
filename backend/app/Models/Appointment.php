<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Carbon\Carbon;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'service_id',
    'handled_by',
    'service_name_snapshot',
    'service_price_snapshot',
    'service_duration_snapshot',
    'appointment_date',
    'start_time',
    'end_time',
    'status',
    'queue_number',
    'checked_in_at',
    'called_at',
    'started_at',
    'completed_at',
    'cancelled_at',
    'cancellation_reason',
    'rejection_reason',
    'notes',
])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_price_snapshot' => 'decimal:2',
            'service_duration_snapshot' => 'integer',
            'status' => AppointmentStatus::class,
            'queue_number' => 'integer',
            'checked_in_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function startDateTime(): Carbon
    {
        return Carbon::parse(
            sprintf('%s %s', $this->appointment_date, $this->start_time),
            SalonSetting::TIMEZONE,
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
