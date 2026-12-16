<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'leave_type_id' => LeaveType::factory(),
            'mulai' => now()->addWeek()->toDateString(),
            'selesai' => now()->addWeek()->addDay()->toDateString(),
            'jumlah_hari' => 2,
            'alasan' => fake()->sentence(),
            'status' => LeaveRequest::STATUS_PENDING_ATASAN,
            'lampiran_path' => null,
            'dibatalkan_pada' => null,
        ];
    }
}
