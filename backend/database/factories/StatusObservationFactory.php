<?php

namespace Database\Factories;

use App\Models\StatusService;
use Illuminate\Database\Eloquent\Factories\Factory;

class StatusObservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'status_service_id' => StatusService::factory(),
            'status' => 'operational',
            'note' => null,
            'checked_at' => now(),
        ];
    }
}
