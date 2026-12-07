<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isStaffOrOwner() || $appointment->customer_id === $user->id;
    }

    public function cancelAsCustomer(User $user, Appointment $appointment): bool
    {
        return $user->isCustomer() && $appointment->customer_id === $user->id;
    }

    public function manage(User $user): bool
    {
        return $user->isStaffOrOwner();
    }
}
