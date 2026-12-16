<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'tanggal' => now()->toDateString(),
            'jam_masuk' => '08:00:00',
            'jam_keluar' => null,
            'status' => 'HADIR',
            'keterangan' => null,
            'dicatat_oleh' => null,
        ];
    }
}
