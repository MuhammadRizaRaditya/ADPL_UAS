<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\User;

class EmployeeAccess
{
    /** Satu-satunya aturan akses data karyawan: diri sendiri, atasan langsung, atau HRD. */
    public static function can_access_employee(?User $user, int $employeeId): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->role === User::ROLE_HRD) {
            return Employee::whereKey($employeeId)->exists();
        }

        $self = $user->employee;
        if (! $self) {
            return false;
        }

        if ($self->id === $employeeId) {
            return true;
        }

        return Employee::whereKey($employeeId)->where('manager_id', $self->id)->exists();
    }
}
