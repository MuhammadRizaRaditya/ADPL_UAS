<?php

namespace Database\Factories;

use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveType>
 */
class LeaveTypeFactory extends Factory
{
    protected $model = LeaveType::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->randomElement(['Tahunan', 'Sakit', 'Izin', 'Melahirkan', 'Besar']),
            'kuota' => 12,
            'wajib_lampiran' => false,
            'memotong_saldo' => true,
            'tahunan' => false,
            'aktif' => true,
        ];
    }
}
